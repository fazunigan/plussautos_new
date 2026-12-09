<?php

namespace Tests\Feature;

use App\Enums\LeadStatus;
use App\Enums\LeadType;
use App\Models\Lead;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class InspectionServiceTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, mixed> */
    private function solicitudValida(array $overrides = []): array
    {
        return [
            'name' => 'Rodrigo Mellado',
            'phone' => '+56 9 8765 4321',
            'auto' => 'Mazda CX-5 2019',
            't_comuna' => 'Ñuñoa',
            ...$overrides,
        ];
    }

    public function test_la_pagina_del_servicio_se_muestra(): void
    {
        $this->get(route('inspection.create'))
            ->assertOk()
            ->assertSee('Revisión precompra')
            ->assertSee('Qué revisamos')
            ->assertSee('Enviar por WhatsApp');
    }

    public function test_la_solicitud_crea_un_lead_de_revision(): void
    {
        $respuesta = $this->post(route('inspection.store'), $this->solicitudValida());

        $lead = Lead::sole();

        // Se manda a WhatsApp con la solicitud ya escrita, pero recién después
        // de guardarla: si la persona no envía el mensaje, el lead igual quedó.
        $respuesta->assertRedirectContains('wa.me');
        $this->assertStringContainsString(
            rawurlencode('Hola, quiero pedir una revisión precompra.'),
            $respuesta->headers->get('Location'),
        );

        $this->assertSame(LeadType::Revision, $lead->type);
        $this->assertSame(LeadStatus::Nuevo, $lead->status);
        $this->assertSame('revision-precompra', $lead->source);
        $this->assertSame('Mazda', $lead->t_brand);
        $this->assertSame('CX-5', $lead->t_model);
        $this->assertSame(2019, $lead->t_year);
        $this->assertSame('Ñuñoa', $lead->t_comuna);
    }

    public function test_exige_saber_cual_es_el_auto_y_donde_esta(): void
    {
        $this->post(route('inspection.store'), ['name' => 'Rodrigo', 'phone' => '+56987654321'])
            ->assertSessionHasErrors(['auto', 't_comuna']);

        $this->assertSame(0, Lead::count());
    }

    /** @return array<string, array{string, ?string, ?string, ?int}> */
    public static function autosEscritosAMano(): array
    {
        return [
            'completo' => ['Mazda CX-5 2019', 'Mazda', 'CX-5', 2019],
            'año primero' => ['2018 Toyota Hilux SRV', 'Toyota', 'Hilux SRV', 2018],
            'sin año' => ['Suzuki Swift', 'Suzuki', 'Swift', null],
            'marca compuesta' => ['Land Rover Defender 2021', 'Land Rover', 'Defender', 2021],
            'solo marca' => ['Kia', 'Kia', null, null],
        ];
    }

    #[DataProvider('autosEscritosAMano')]
    public function test_el_auto_se_escribe_en_un_campo_y_se_guarda_separado(string $auto, ?string $marca, ?string $modelo, ?int $anio): void
    {
        $this->post(route('inspection.store'), $this->solicitudValida(['auto' => $auto]))->assertSessionHasNoErrors();

        $lead = Lead::sole();
        $this->assertSame($marca, $lead->t_brand);
        $this->assertSame($modelo, $lead->t_model);
        $this->assertSame($anio, $lead->t_year);
    }

    public function test_el_campo_trampa_bloquea_el_envio_automatizado(): void
    {
        $this->post(route('inspection.store'), $this->solicitudValida(['website' => 'https://spam.example']))
            ->assertSessionHasErrors('website');

        $this->assertSame(0, Lead::count());
    }

    /** El servicio tiene que estar visible desde la navegación, no solo por URL directa. */
    public function test_el_servicio_se_ofrece_desde_la_portada_y_desde_nosotros(): void
    {
        foreach ([route('home'), route('about')] as $url) {
            $this->get($url)
                ->assertOk()
                ->assertSee(route('inspection.create'), escape: false);
        }
    }

    public function test_el_mensaje_de_whatsapp_lleva_los_datos_del_auto(): void
    {
        $this->post(route('inspection.store'), $this->solicitudValida());

        $mensaje = Lead::sole()->whatsappMessage();

        $this->assertStringContainsString('revisión precompra', $mensaje);
        $this->assertStringContainsString('Mazda CX-5 2019', $mensaje);
        $this->assertStringContainsString('Ñuñoa', $mensaje);
        $this->assertStringContainsString('Rodrigo Mellado', $mensaje);
    }
}

<?php

namespace Tests\Feature;

use App\Enums\CheckResult;
use App\Enums\LeadType;
use App\Enums\RevisionStatus;
use App\Enums\RevisionVerdict;
use App\Filament\Resources\Revisions\Pages\TakeRevision;
use App\Models\Lead;
use App\Models\Revision;
use App\Models\User;
use App\Models\Vehicle;
use App\Support\RevisionChecklist;
use App\Support\RevisionSummary;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class RevisionTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['is_admin' => true]);
    }

    public function test_una_revision_nueva_trae_la_pauta_completa_pendiente(): void
    {
        $revision = Revision::factory()->create();

        $this->assertSame(RevisionChecklist::totalPoints(), $revision->checks()->count());
        $this->assertSame(0, $revision->checks()->where('result', '!=', CheckResult::Pendiente->value)->count());
        $this->assertSame(RevisionStatus::EnCurso, $revision->status);
        $this->assertSame(32, strlen($revision->token));
    }

    public function test_la_pauta_es_la_del_informe_de_referencia(): void
    {
        $revision = Revision::factory()->create();

        // 152 puntos en 7 secciones, 11 críticos de garantía.
        $this->assertSame(152, $revision->checks()->count());
        $this->assertSame(11, $revision->checks()->where('critical', true)->count());
        $this->assertSame(
            ['electrico' => 6, 'motor' => 48, 'suspension' => 26, 'exterior' => 13, 'general' => 1, 'interior' => 37, 'ruta' => 21],
            $revision->checks()->get()->countBy('section')->all(),
        );
        $this->assertTrue($revision->checks()->where('label', 'Ruido rodamiento de empuje')->value('critical'));
        $this->assertFalse($revision->checks()->where('label', 'Nivel de coolant')->value('critical'));
    }

    public function test_un_punto_critico_se_destaca_en_el_informe(): void
    {
        $revision = Revision::factory()->completed()->create(['road_test_max_gear' => 'Cuarta', 'road_test_surface' => 'Asfalto']);
        $revision->checks()->where('label', 'Ruido rodamiento de empuje')
            ->update(['result' => CheckResult::Incorrecto->value, 'note' => 'Suena al pisar el embrague.']);

        $this->get($revision->publicUrl())
            ->assertOk()
            ->assertSee('Punto crítico')
            ->assertSee('Suena al pisar el embrague.')
            ->assertSee('Cuarta')
            ->assertSee('Asfalto');
    }

    public function test_el_informe_en_curso_no_es_publico(): void
    {
        $revision = Revision::factory()->create();

        $this->get($revision->publicUrl())->assertNotFound();
        $this->get($revision->pdfUrl())->assertNotFound();

        // El equipo sí lo ve, como borrador.
        $this->actingAs($this->admin())->get($revision->publicUrl())
            ->assertOk()
            ->assertSee('Borrador');
    }

    public function test_el_informe_cerrado_se_ve_por_su_enlace_y_no_se_indexa(): void
    {
        $revision = Revision::factory()->completed()->create();

        $this->get($revision->publicUrl())
            ->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertSee('Recomendable con reparaciones')
            ->assertSee('Pastillas al 15 %.')
            ->assertSee($revision->client_name)
            ->assertSee('$85.000');
    }

    public function test_el_pdf_se_genera(): void
    {
        $revision = Revision::factory()->completed()->create();

        $respuesta = $this->get($revision->pdfUrl())->assertOk();

        $this->assertSame('application/pdf', $respuesta->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF', $respuesta->getContent());
    }

    public function test_el_informe_de_ejemplo_oculta_los_datos_del_cliente(): void
    {
        $this->get(route('revisions.sample'))->assertNotFound();

        $revision = Revision::factory()->completed()->create(['is_sample' => true, 'plate' => 'ZZXX99']);

        $this->get(route('revisions.sample'))
            ->assertOk()
            ->assertSee('informe real de un cliente')
            ->assertDontSee($revision->client_name)
            ->assertDontSee('ZZXX99');

        $this->get(route('inspection.create'))->assertSee('Ver un informe real');
    }

    public function test_la_landing_muestra_las_secciones_sin_puntos_ni_cantidades(): void
    {
        $this->get(route('inspection.create'))
            ->assertOk()
            ->assertSee('Suspensión, tren delantero y frenos')
            ->assertDontSee('48 puntos')
            ->assertDontSee('152')
            ->assertDontSee('Ruido rodamiento de empuje')
            ->assertDontSee('Tapa de aceite libre de agua');
    }

    public function test_marcar_un_punto_lo_guarda_y_tocarlo_de_nuevo_lo_desmarca(): void
    {
        $revision = Revision::factory()->create();
        $check = $revision->checks()->first();

        $pagina = Livewire::actingAs($this->admin())
            ->test(TakeRevision::class, ['record' => $revision->getKey()]);

        $pagina->call('marcar', $check->id, 'incorrecto');
        $this->assertSame(CheckResult::Incorrecto, $check->fresh()->result);

        $pagina->call('marcar', $check->id, 'incorrecto');
        $this->assertSame(CheckResult::Pendiente, $check->fresh()->result);
    }

    public function test_cada_cambio_se_guarda_al_instante(): void
    {
        $revision = Revision::factory()->create();
        $check = $revision->checks()->first();

        Livewire::actingAs($this->admin())
            ->test(TakeRevision::class, ['record' => $revision->getKey()])
            ->set('datos.plate', 'kx-tr 42')
            ->set('datos.mileage_km', '91000')
            ->set("notas.{$check->id}", 'Vence en enero.')
            ->set('pintura.capo', '320')
            ->set('neumaticos.di.depth', '4,5')
            ->set('neumaticos.di.dot', '23/21');

        $revision->refresh();

        $this->assertSame('KXTR42', $revision->plate);
        $this->assertSame(91000, $revision->mileage_km);
        $this->assertSame('Vence en enero.', $check->fresh()->note);
        $this->assertSame(320, $revision->paint['capo']);
        $this->assertSame('masilla', Revision::paintLevel($revision->paint['capo']));
        $this->assertEquals(4.5, $revision->tires['di']['depth']);
        $this->assertSame('2321', $revision->tires['di']['dot']);
        $this->assertSame(RevisionStatus::EnCurso, $revision->status);
    }

    public function test_un_dato_invalido_no_se_guarda(): void
    {
        $revision = Revision::factory()->create(['year' => 2019]);

        Livewire::actingAs($this->admin())
            ->test(TakeRevision::class, ['record' => $revision->getKey()])
            ->set('datos.year', '1700')
            ->assertHasErrors('datos.year');

        $this->assertSame(2019, $revision->fresh()->year);
    }

    public function test_se_retoma_en_el_paso_donde_quedo(): void
    {
        $revision = Revision::factory()->create();
        $admin = $this->admin();

        Livewire::actingAs($admin)
            ->test(TakeRevision::class, ['record' => $revision->getKey()])
            ->call('irA', 'motor');

        $this->assertSame('motor', $revision->fresh()->current_step);

        Livewire::actingAs($admin)
            ->test(TakeRevision::class, ['record' => $revision->getKey()])
            ->assertSet('paso', 'motor');
    }

    public function test_marcar_los_pendientes_de_una_seccion_como_correctos(): void
    {
        $revision = Revision::factory()->create();
        $falla = $revision->checks()->where('section', 'suspension')->first();
        $falla->update(['result' => CheckResult::Incorrecto]);

        Livewire::actingAs($this->admin())
            ->test(TakeRevision::class, ['record' => $revision->getKey()])
            ->call('marcarPendientesComoCorrectos', 'suspension');

        $frenos = $revision->checks()->where('section', 'suspension')->get();

        $this->assertSame(CheckResult::Incorrecto, $falla->fresh()->result);
        $this->assertSame($frenos->count() - 1, $frenos->where('result', CheckResult::Correcto)->count());
        $this->assertSame(0, $revision->checks()->where('section', 'motor')->where('result', 'correcto')->count());
    }

    public function test_una_foto_se_adjunta_al_punto(): void
    {
        Storage::fake(config('media-library.disk_name'));

        $revision = Revision::factory()->create();
        $check = $revision->checks()->first();

        Livewire::actingAs($this->admin())
            ->test(TakeRevision::class, ['record' => $revision->getKey()])
            ->set('foto', UploadedFile::fake()->image('raya.jpg', 1600, 1200))
            ->call('adjuntarFoto', $check->id)
            ->assertHasNoErrors();

        $media = $check->fresh()->getFirstMedia('fotos');

        $this->assertNotNull($media);
        $this->assertStringStartsWith("revisiones/{$revision->id}/puntos/", $media->getPathRelativeToRoot());
        $this->assertTrue($media->hasGeneratedConversion('pdf'));
    }

    public function test_una_foto_rechazada_se_informa_en_vez_de_perderse(): void
    {
        Storage::fake(config('media-library.disk_name'));

        $revision = Revision::factory()->create();

        Livewire::actingAs($this->admin())
            ->test(TakeRevision::class, ['record' => $revision->getKey()])
            ->set('foto', UploadedFile::fake()->create('nota.pdf', 100, 'application/pdf'))
            ->call('adjuntarFoto', null)
            ->assertReturned('Ese archivo no es una foto.')
            ->assertSet('foto', null);

        $this->assertCount(0, $revision->fresh()->getMedia('fotos'));
    }

    public function test_no_se_puede_borrar_una_foto_de_otra_revision(): void
    {
        Storage::fake(config('media-library.disk_name'));

        $ajena = Revision::factory()->create();
        $media = $ajena->addMedia(UploadedFile::fake()->image('a.jpg'))->toMediaCollection('fotos');

        Livewire::actingAs($this->admin())
            ->test(TakeRevision::class, ['record' => Revision::factory()->create()->getKey()])
            ->call('borrarFoto', $media->id)
            ->assertForbidden();

        $this->assertNotNull($media->fresh());
    }

    public function test_cerrar_exige_una_recomendacion(): void
    {
        $revision = Revision::factory()->create();

        $pagina = Livewire::actingAs($this->admin())
            ->test(TakeRevision::class, ['record' => $revision->getKey()])
            ->call('finalizar')
            ->assertHasErrors('cierre.verdict');

        $this->assertSame(RevisionStatus::EnCurso, $revision->fresh()->status);

        $pagina->set('cierre.verdict', RevisionVerdict::Recomendable->value)->call('finalizar');

        $revision->refresh();
        $this->assertSame(RevisionStatus::Completada, $revision->status);
        $this->assertNotNull($revision->completed_at);
    }

    public function test_el_borrador_de_conclusion_nombra_las_fallas(): void
    {
        $revision = Revision::factory()->completed()->create();

        $texto = RevisionSummary::draft($revision->fresh(['checks']));

        $this->assertStringContainsString('Requiere atención', $texto);
        $this->assertStringContainsString('pastillas al 15 %', $texto);
        $this->assertStringContainsString('Observaciones', $texto);
    }

    public function test_un_lead_de_revision_se_convierte_en_revision_con_sus_datos(): void
    {
        $lead = Lead::factory()->create([
            'type' => LeadType::Revision,
            't_brand' => 'Subaru',
            't_model' => 'Forester',
            't_year' => 2018,
        ]);

        $this->actingAs($this->admin())
            ->get('/admin/revisions/nueva?lead='.$lead->id)
            ->assertOk()
            ->assertSee('Subaru');
    }

    public function test_las_paginas_del_panel_cargan(): void
    {
        $revision = Revision::factory()->create();
        $admin = $this->admin();

        $this->actingAs($admin)->get('/admin/revisions')->assertOk();

        foreach (['datos', 'electrico', 'escaner', 'motor', 'suspension', 'exterior', 'ruta', 'fotos', 'cierre'] as $paso) {
            $this->actingAs($admin)->get("/admin/revisions/{$revision->id}/tomar?paso={$paso}")->assertOk();
        }
    }

    public function test_la_ficha_del_auto_enlaza_su_revision_cerrada(): void
    {
        $vehicle = Vehicle::factory()->create();
        $revision = Revision::factory()->completed()->create(['vehicle_id' => $vehicle->id]);

        $this->get(route('vehicles.show', $vehicle))
            ->assertOk()
            ->assertSee('Revisión precompra completa')
            ->assertSee($revision->publicUrl());
    }
}

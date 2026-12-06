<?php

namespace Tests\Feature;

use App\Models\InspectionItem;
use App\Models\Vehicle;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MediaHealthTest extends TestCase
{
    use RefreshDatabase;

    public function test_detecta_y_limpia_fotos_cuyo_archivo_ya_no_existe(): void
    {
        $disco = config('media-library.disk_name');
        Storage::fake($disco);

        $vehicle = Vehicle::factory()->create();
        $sana = $vehicle->addMedia(UploadedFile::fake()->image('a.jpg'))->toMediaCollection('gallery');
        $rota = $vehicle->addMedia(UploadedFile::fake()->image('b.jpg'))->toMediaCollection('gallery');

        // Como pasó en producción: el registro queda, el archivo desaparece.
        Storage::disk($disco)->delete($rota->getPathRelativeToRoot());

        $this->artisan('medios:verificar')
            ->expectsOutputToContain('sin original: 1')
            ->assertFailed();

        $this->assertNotNull($rota->fresh());

        $this->artisan('medios:verificar --limpiar')->assertSuccessful();

        $this->assertNull($rota->fresh());
        $this->assertNotNull($sana->fresh());
    }

    public function test_el_subidor_del_panel_guarda_en_el_disco_de_medios_y_no_en_filesystem_disk(): void
    {
        // En producción FILESYSTEM_DISK es "local" (privado). El subidor de
        // Filament lo usaría si la colección no declara su disco.
        config(['filesystems.default' => 'local', 'filament.default_filesystem_disk' => 'local', 'media-library.disk_name' => 's3']);

        $subidor = SpatieMediaLibraryFileUpload::make('gallery')->collection('gallery');
        $subidor->model(new Vehicle);

        $this->assertSame('s3', $subidor->getDiskName());

        $evidencia = SpatieMediaLibraryFileUpload::make('evidence')->collection('evidence');
        $evidencia->model(new InspectionItem);

        $this->assertSame('s3', $evidencia->getDiskName());
    }

    public function test_el_marcador_de_la_card_queda_detras_de_la_foto(): void
    {
        // Con "relative" y "absolute" a la vez gana "relative": el marcador
        // ocupaba la card entera y la foto quedaba fuera de la vista.
        $raiz = fn (string $blade) => preg_match('/<div class="([^"]*)"/', Blade::render($blade), $m) ? explode(' ', $m[1]) : [];

        $card = $raiz('<x-photo-placeholder label="Fotos en camino" class="absolute inset-0 size-full" />');
        $this->assertContains('absolute', $card);
        $this->assertNotContains('relative', $card);

        // Sin posición propia sigue siendo relative, para su malla de fondo.
        $this->assertContains('relative', $raiz('<x-photo-placeholder class="size-full" />'));
    }
}

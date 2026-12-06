<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\Conversions\FileManipulator;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Encuentra las fotos que el sitio enlaza pero cuyo archivo ya no existe.
 *
 * Un registro de media sin archivo es un enlace roto en la ficha y en el
 * catálogo. Pasa cuando una foto se subió al disco local de un release y el
 * despliegue siguiente la dejó atrás.
 *
 * Sin opciones solo informa. Con --reparar regenera las conversiones que
 * falten cuando el original sigue disponible. Con --limpiar elimina los
 * registros cuyo original desapareció: el auto pasa a mostrar el marcador
 * "Fotos en camino" en vez de una imagen rota, y queda listo para volver a
 * cargarle las fotos.
 */
class VerificarMedios extends Command
{
    protected $signature = 'medios:verificar
                            {--reparar : Regenera las conversiones faltantes si el original existe}
                            {--limpiar : Elimina los registros cuyo archivo original ya no existe}';

    protected $description = 'Detecta fotos con archivos faltantes (enlaces rotos)';

    public function handle(FileManipulator $manipulador): int
    {
        $sinOriginal = collect();
        $sinConversiones = collect();
        $sanas = 0;

        foreach (Media::query()->orderBy('id')->cursor() as $media) {
            $disco = Storage::disk($media->disk);

            if (! $disco->exists($media->getPathRelativeToRoot())) {
                $sinOriginal->push($media);
                $this->warn("  media {$media->id} ({$this->duenio($media)}): falta el original en «{$media->disk}»");

                continue;
            }

            $faltantes = collect(array_keys(array_filter($media->generated_conversions ?? [])))
                ->reject(fn (string $conversion) => Storage::disk($media->conversions_disk ?: $media->disk)
                    ->exists($media->getPathRelativeToRoot($conversion)))
                ->values();

            if ($faltantes->isNotEmpty()) {
                $sinConversiones->push($media);
                $this->warn("  media {$media->id} ({$this->duenio($media)}): faltan {$faltantes->implode(', ')}");

                continue;
            }

            $sanas++;
        }

        $this->newLine();
        $this->info("Sanas: {$sanas} · sin original: {$sinOriginal->count()} · con conversiones faltantes: {$sinConversiones->count()}");

        if ($this->option('reparar') && $sinConversiones->isNotEmpty()) {
            foreach ($sinConversiones as $media) {
                $manipulador->createDerivedFiles($media, withResponsiveImages: false);
            }

            $this->info("Conversiones regeneradas: {$sinConversiones->count()}");
        }

        if ($this->option('limpiar') && $sinOriginal->isNotEmpty()) {
            foreach ($sinOriginal as $media) {
                // delete() intenta borrar archivos que ya no están; no falla por eso.
                $media->delete();
            }

            $this->info("Registros sin archivo eliminados: {$sinOriginal->count()}. Vuelve a cargar esas fotos desde el panel.");
        }

        if (! $this->option('reparar') && ! $this->option('limpiar') && ($sinOriginal->isNotEmpty() || $sinConversiones->isNotEmpty())) {
            $this->comment('Nada se modificó. Usa --reparar y/o --limpiar.');
        }

        return $sinOriginal->isEmpty() || $this->option('limpiar') ? self::SUCCESS : self::FAILURE;
    }

    private function duenio(Media $media): string
    {
        return class_basename($media->model_type).' #'.$media->model_id;
    }
}

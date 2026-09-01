<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\MediaLibrary\Support\PathGenerator\PathGeneratorFactory;

/**
 * Traslada los archivos ya subidos a la estructura de carpetas vigente.
 *
 * Es de un solo uso, pero queda como comando y no como script suelto porque
 * cambiar el generador de rutas obliga a correrlo: el generador decide tanto
 * dónde se escribe como dónde se lee, así que un archivo que quede en la ruta
 * vieja deja de encontrarse.
 *
 * Trabaja en dos fases a propósito. Sin --borrar solo copia y verifica, de modo
 * que si algo sale mal los archivos originales siguen en su lugar y el sitio
 * nunca queda sin fotos.
 */
class ReubicarMedios extends Command
{
    protected $signature = 'medios:reubicar
                            {--borrar : Elimina la ubicación anterior, solo después de verificar la copia}';

    protected $description = 'Mueve los archivos de medios a la estructura de carpetas actual';

    public function handle(): int
    {
        $copiados = 0;
        $yaEstaban = 0;
        $fallos = 0;
        $porBorrar = [];

        foreach (Media::query()->orderBy('id')->get() as $media) {
            // La fábrica es la que sabe qué generador corresponde a cada
            // modelo; la interfaz no está ligada en el contenedor.
            $destino = rtrim(PathGeneratorFactory::create($media)->getPath($media), '/');
            $origen = (string) $media->getKey();

            if ($origen === $destino) {
                $yaEstaban++;

                continue;
            }

            $disco = Storage::disk($media->disk);
            $archivos = $disco->allFiles($origen);

            if ($archivos === []) {
                $this->warn("  media {$media->id}: no hay archivos en «{$origen}»");
                $fallos++;

                continue;
            }

            $okDeEste = true;

            foreach ($archivos as $archivo) {
                $relativo = ltrim(Str::after($archivo, $origen), '/');
                $nuevo = "{$destino}/{$relativo}";

                if ($disco->exists($nuevo)) {
                    continue;
                }

                $disco->put($nuevo, $disco->get($archivo));

                if (! $disco->exists($nuevo)) {
                    $this->error("  media {$media->id}: no se pudo copiar «{$archivo}»");
                    $okDeEste = false;
                    $fallos++;
                }
            }

            if ($okDeEste) {
                $copiados++;
                $porBorrar[] = [$media->disk, $origen];
                $this->line("  media {$media->id}: {$origen} → {$destino}");
            }
        }

        $this->newLine();
        $this->info("Copiados: {$copiados} · ya estaban: {$yaEstaban} · fallos: {$fallos}");

        if (! $this->option('borrar')) {
            $this->comment('Nada se borró. Verifica el sitio y vuelve a correr con --borrar.');

            return $fallos === 0 ? self::SUCCESS : self::FAILURE;
        }

        if ($fallos > 0) {
            $this->error('Hubo fallos: no se borra nada.');

            return self::FAILURE;
        }

        foreach ($porBorrar as [$disco, $carpeta]) {
            Storage::disk($disco)->deleteDirectory($carpeta);
        }

        $this->info('Ubicaciones anteriores eliminadas: '.count($porBorrar));

        return self::SUCCESS;
    }
}

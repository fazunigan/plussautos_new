<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\MediaLibrary\Support\PathGenerator\PathGeneratorFactory;

/**
 * Deja todos los medios en el disco y la estructura de carpetas vigentes.
 *
 * Hace falta cada vez que cambia el generador de rutas o el disco de medios:
 * el generador decide tanto dónde se escribe como dónde se lee, así que un
 * archivo que quede en la ruta o el disco anterior deja de encontrarse.
 *
 * Trabaja en dos fases a propósito. Sin --borrar solo copia, verifica y
 * actualiza la base; si algo sale mal, los archivos anteriores siguen en su
 * lugar y el sitio nunca queda sin fotos.
 */
class ReubicarMedios extends Command
{
    protected $signature = 'medios:reubicar
                            {--disco= : Disco de destino. Por defecto, el configurado en media-library}
                            {--borrar : Elimina la ubicación anterior, solo después de verificar la copia}';

    protected $description = 'Mueve los medios al disco y las carpetas actuales';

    public function handle(): int
    {
        $destinoDisco = $this->option('disco') ?: config('media-library.disk_name');

        if (! config("filesystems.disks.{$destinoDisco}")) {
            $this->error("El disco «{$destinoDisco}» no existe.");

            return self::FAILURE;
        }

        $this->info("Destino: disco «{$destinoDisco}»");

        $movidos = 0;
        $yaEstaban = 0;
        $fallos = 0;
        $porBorrar = [];

        foreach (Media::query()->orderBy('id')->get() as $media) {
            // La fábrica es la que sabe qué generador corresponde a cada modelo;
            // la interfaz no está ligada en el contenedor.
            $destinoRuta = rtrim(PathGeneratorFactory::create($media)->getPath($media), '/');
            $origenRuta = (string) $media->getKey();
            $origenDisco = $media->disk;

            $origen = Storage::disk($origenDisco);
            $destino = Storage::disk($destinoDisco);

            // El archivo puede estar en la ruta antigua o en la nueva, según si
            // ya pasó por una corrida anterior.
            $base = collect([$origenRuta, $destinoRuta])
                ->first(fn (string $ruta) => $origen->files($ruta) !== []);

            if ($base === null) {
                $this->warn("  media {$media->id}: sin archivos en «{$origenRuta}» ni «{$destinoRuta}»");
                $fallos++;

                continue;
            }

            if ($origenDisco === $destinoDisco && $base === $destinoRuta) {
                $yaEstaban++;

                continue;
            }

            $okDeEste = true;

            foreach ($origen->allFiles($base) as $archivo) {
                $relativo = ltrim(Str::after($archivo, $base), '/');
                $nuevo = "{$destinoRuta}/{$relativo}";

                if ($destino->exists($nuevo)) {
                    continue;
                }

                $destino->put($nuevo, $origen->get($archivo));

                if (! $destino->exists($nuevo)) {
                    $this->error("  media {$media->id}: no se pudo copiar «{$archivo}»");
                    $okDeEste = false;
                    $fallos++;
                }
            }

            if (! $okDeEste) {
                continue;
            }

            $media->disk = $destinoDisco;
            $media->conversions_disk = $destinoDisco;
            $media->saveQuietly();

            $porBorrar[] = [$origenDisco, $base, $destinoDisco, $destinoRuta];
            $movidos++;
            $this->line("  media {$media->id}: {$origenDisco}:{$base} → {$destinoDisco}:{$destinoRuta}");
        }

        $this->newLine();
        $this->info("Movidos: {$movidos} · ya estaban: {$yaEstaban} · fallos: {$fallos}");

        if (! $this->option('borrar')) {
            $this->comment('Nada se borró. Verifica el sitio y vuelve a correr con --borrar.');

            return $fallos === 0 ? self::SUCCESS : self::FAILURE;
        }

        if ($fallos > 0) {
            $this->error('Hubo fallos: no se borra nada.');

            return self::FAILURE;
        }

        foreach ($porBorrar as [$disco, $ruta, $discoDestino, $rutaDestino]) {
            // Nunca borrar lo que se acaba de escribir.
            if ($disco === $discoDestino && $ruta === $rutaDestino) {
                continue;
            }

            Storage::disk($disco)->deleteDirectory($ruta);
        }

        $this->info('Ubicaciones anteriores eliminadas: '.count($porBorrar));

        return self::SUCCESS;
    }
}

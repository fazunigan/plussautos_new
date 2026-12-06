<?php

namespace App\Support\Media;

use App\Models\InspectionItem;
use App\Models\Revision;
use App\Models\RevisionCheck;
use App\Models\Vehicle;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\MediaLibrary\Support\PathGenerator\PathGenerator;

/**
 * Agrupa los archivos por vehículo en vez de por foto.
 *
 * El generador que trae medialibrary usa el id del media como carpeta, así que
 * el bucket termina con una carpeta suelta por cada foto: con catorce autos de
 * veinte fotos son casi trescientas carpetas en la raíz. Acá la raíz tiene una
 * carpeta por auto y adentro va todo lo suyo:
 *
 *   vehiculos/15/01KZ....jpeg
 *   vehiculos/15/conversions/01KZ...-card.webp
 *   vehiculos/15/inspeccion/01M1....jpeg
 *
 * Los nombres de archivo son ULID generados en la subida, así que son únicos y
 * pueden convivir en la misma carpeta sin pisarse.
 */
class RutaPorVehiculo implements PathGenerator
{
    public function getPath(Media $media): string
    {
        return $this->carpetaBase($media).'/';
    }

    public function getPathForConversions(Media $media): string
    {
        return $this->carpetaBase($media).'/conversions/';
    }

    public function getPathForResponsiveImages(Media $media): string
    {
        return $this->carpetaBase($media).'/responsive-images/';
    }

    private function carpetaBase(Media $media): string
    {
        return match ($media->model_type) {
            Vehicle::class => "vehiculos/{$media->model_id}",

            // Las fotos de la hoja de inspección cuelgan del mismo auto: todo
            // lo de un vehículo queda junto y se borra junto.
            InspectionItem::class => 'vehiculos/'
                .($this->vehiculoDe($media) ?? 'sin-vehiculo')
                .'/inspeccion',

            // Las revisiones precompra son autos ajenos: van aparte, cada una
            // con sus fotos generales y, en una subcarpeta, las de cada punto.
            Revision::class => "revisiones/{$media->model_id}",

            RevisionCheck::class => 'revisiones/'
                .(RevisionCheck::query()->whereKey($media->model_id)->value('revision_id') ?? 'sin-revision')
                .'/puntos',

            default => "otros/{$media->getKey()}",
        };
    }

    private function vehiculoDe(Media $media): ?int
    {
        return InspectionItem::query()
            ->whereKey($media->model_id)
            ->value('vehicle_id');
    }
}

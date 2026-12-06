<?php

namespace App\Support;

use App\Enums\CheckResult;
use App\Models\Revision;
use App\Models\RevisionCheck;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Throwable;

/**
 * Lo que muestra el informe, armado una sola vez para la vista web y el PDF.
 *
 * Las dos salidas leen exactamente lo mismo: si el cliente compara el PDF con
 * el enlace, no puede encontrar diferencias.
 */
final class RevisionReport
{
    public function __construct(
        public readonly Revision $revision,
        /** Para el informe de ejemplo del sitio: oculta cliente, patente y VIN. */
        public readonly bool $anonymous = false,
    ) {
        $revision->loadMissing(['checks.media', 'media']);
    }

    public function tally(): array
    {
        return $this->revision->tally();
    }

    /** Puntos revisados de verdad (sin pendientes ni "no aplica"). */
    public function inspectedCount(): int
    {
        $t = $this->tally();

        return $t['correcto'] + $t['observacion'] + $t['incorrecto'];
    }

    /**
     * @return list<array{key: string, label: string, checks: Collection<int, RevisionCheck>, correcto: int, observacion: int, incorrecto: int, otros: int, total: int}>
     */
    public function sections(): array
    {
        return $this->revision->checksBySection()
            ->map(function (Collection $checks, string $key) {
                $count = fn (CheckResult $r) => $checks->where('result', $r)->count();

                return [
                    'key' => $key,
                    'label' => RevisionChecklist::label($key),
                    'checks' => $checks->values(),
                    'correcto' => $count(CheckResult::Correcto),
                    'observacion' => $count(CheckResult::Observacion),
                    'incorrecto' => $count(CheckResult::Incorrecto),
                    'otros' => $count(CheckResult::NoAplica) + $count(CheckResult::Pendiente),
                    'total' => $checks->count(),
                ];
            })
            ->values()
            ->all();
    }

    /** @return Collection<int, RevisionCheck> */
    public function findings(): Collection
    {
        return $this->revision->findings();
    }

    /** @return list<array{label: string, value: string}> */
    public function vehicleFacts(): array
    {
        $r = $this->revision;

        return array_values(array_filter([
            ['label' => 'Año', 'value' => $r->year ? (string) $r->year : null],
            ['label' => 'Kilometraje', 'value' => $r->mileage_km ? number_format($r->mileage_km, 0, ',', '.').' km' : null],
            ['label' => 'Combustible', 'value' => $r->fuel?->label()],
            ['label' => 'Transmisión', 'value' => $r->transmission?->label()],
            ['label' => 'Motor', 'value' => $r->engine],
            ['label' => 'Color', 'value' => $r->color],
            ['label' => 'Patente', 'value' => $this->anonymous ? null : $r->plate],
            ['label' => 'VIN', 'value' => $this->anonymous ? null : $r->vin],
            ['label' => 'Llaves', 'value' => $r->keys_count !== null ? (string) $r->keys_count : null],
        ], fn (array $fact) => filled($fact['value'])));
    }

    /** @return list<array{label: string, value: string}> */
    public function visitFacts(): array
    {
        $r = $this->revision;

        return array_values(array_filter([
            ['label' => 'Fecha', 'value' => $r->inspected_at?->translatedFormat('j \d\e F \d\e Y, H:i')],
            ['label' => 'Lugar', 'value' => $r->location],
            ['label' => 'Inspector', 'value' => $r->inspector_name],
            ['label' => 'Cliente', 'value' => $this->anonymous ? null : $r->client_name],
            ['label' => 'Folio', 'value' => $r->folio()],
        ], fn (array $fact) => filled($fact['value'])));
    }

    /** @return array<string, array{label: string, microns: ?int, level: ?string}> */
    public function paint(): array
    {
        $readings = $this->revision->paintReadings();

        return collect(RevisionChecklist::paintPanels())
            ->map(fn (string $label, string $panel) => [
                'label' => $label,
                'microns' => $readings[$panel] ?? null,
                'level' => Revision::paintLevel($readings[$panel] ?? null),
            ])
            ->all();
    }

    /** @return list<array{label: string, depth: ?float, dot: ?string, brand: ?string, level: ?string, age: ?int}> */
    public function tires(): array
    {
        $tires = $this->revision->tires ?? [];

        return collect(RevisionChecklist::tirePositions())
            ->map(function (string $label, string $pos) use ($tires) {
                $t = $tires[$pos] ?? [];
                $depth = is_numeric($t['depth'] ?? null) ? (float) $t['depth'] : null;

                return [
                    'label' => $label,
                    'depth' => $depth,
                    'dot' => $t['dot'] ?? null,
                    'brand' => $t['brand'] ?? null,
                    'level' => Revision::tireLevel($depth),
                    'age' => Revision::tireAgeYears($t['dot'] ?? null),
                ];
            })
            ->filter(fn (array $t) => $t['depth'] !== null || filled($t['dot']) || filled($t['brand']))
            ->values()
            ->all();
    }

    public static function levelHex(?string $level): string
    {
        return match ($level) {
            'original', 'bien' => '#1F8A4C',
            'repintado', 'desgastado' => '#E88B23',
            'masilla', 'bajo-minimo' => '#B91C1E',
            default => '#9AA3AF',
        };
    }

    public static function levelLabel(?string $level): string
    {
        return match ($level) {
            'original' => 'Original',
            'repintado' => 'Repintado',
            'masilla' => 'Masilla',
            'bien' => 'Buen dibujo',
            'desgastado' => 'Desgastado',
            'bajo-minimo' => 'Bajo el mínimo',
            default => 'Sin medir',
        };
    }

    public function batteryOk(): ?bool
    {
        $v = $this->revision->battery_voltage;

        return $v === null ? null : (float) $v >= 12.4;
    }

    public function chargingOk(): ?bool
    {
        $v = $this->revision->charging_voltage;

        return $v === null ? null : (float) $v >= 13.5 && (float) $v <= 14.8;
    }

    /** @return Collection<int, Media> */
    public function generalPhotos(): Collection
    {
        return $this->revision->getMedia('fotos');
    }

    public function cover(): ?Media
    {
        return $this->generalPhotos()->first();
    }

    public function hasMeasurements(): bool
    {
        $r = $this->revision;

        return $r->hasPaintReadings() || $r->hasTireReadings()
            || $r->battery_voltage !== null || $r->charging_voltage !== null
            || $r->obd_scanned || $this->hasRoadTest();
    }

    public function hasRoadTest(): bool
    {
        $r = $this->revision;

        return $r->road_test_km !== null || $r->road_test_max_speed !== null
            || filled($r->road_test_max_gear) || filled($r->road_test_route) || filled($r->road_test_surface);
    }

    // Imágenes

    public static function url(Media $media, string $conversion): string
    {
        return $media->hasGeneratedConversion($conversion) ? $media->getUrl($conversion) : $media->getUrl();
    }

    /**
     * La foto embebida en el PDF, leída directo del disco (local o S3).
     * dompdf no tiene que salir a buscarla por HTTP y el PDF no depende de que
     * el bucket sea público. Si el archivo falta, la foto se omite en vez de
     * romper el informe completo.
     */
    public static function dataUri(Media $media): ?string
    {
        $conversion = $media->hasGeneratedConversion('pdf') ? 'pdf' : '';

        try {
            $disk = Storage::disk($conversion ? ($media->conversions_disk ?: $media->disk) : $media->disk);
            $bytes = $disk->get($media->getPathRelativeToRoot($conversion));
        } catch (Throwable) {
            return null;
        }

        if (! $bytes) {
            return null;
        }

        $mime = $conversion ? 'image/jpeg' : ($media->mime_type ?: 'image/jpeg');

        // dompdf no siempre trae WebP; un original en WebP se pasa a JPEG.
        if ($mime === 'image/webp' && function_exists('imagecreatefromstring')) {
            $img = @imagecreatefromstring($bytes);

            if ($img === false) {
                return null;
            }

            ob_start();
            imagejpeg($img, null, 75);
            $bytes = (string) ob_get_clean();
            $mime = 'image/jpeg';
        }

        return 'data:'.$mime.';base64,'.base64_encode($bytes);
    }

    public static function fileUri(string $path): string
    {
        return 'data:image/png;base64,'.base64_encode((string) file_get_contents($path));
    }
}

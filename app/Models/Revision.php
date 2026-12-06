<?php

namespace App\Models;

use App\Enums\CheckResult;
use App\Enums\Fuel;
use App\Enums\RevisionStatus;
use App\Enums\RevisionVerdict;
use App\Enums\Transmission;
use App\Support\RevisionChecklist;
use Database\Factories\RevisionFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Revisión precompra: un auto ajeno que el cliente nos pidió revisar antes de
 * comprarlo. Se toma en el celular con el asistente del panel y se entrega
 * como informe web y PDF por un enlace privado.
 */
class Revision extends Model implements HasMedia
{
    /** @use HasFactory<RevisionFactory> */
    use HasFactory;

    use InteractsWithMedia;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'status' => RevisionStatus::class,
            'verdict' => RevisionVerdict::class,
            'fuel' => Fuel::class,
            'transmission' => Transmission::class,
            'inspected_at' => 'datetime',
            'completed_at' => 'datetime',
            'year' => 'integer',
            'mileage_km' => 'integer',
            'keys_count' => 'integer',
            'paint' => 'array',
            'tires' => 'array',
            'obd_codes' => 'array',
            'repairs' => 'array',
            'obd_scanned' => 'boolean',
            'is_sample' => 'boolean',
            'battery_voltage' => 'decimal:2',
            'charging_voltage' => 'decimal:2',
            'road_test_km' => 'integer',
            'road_test_max_speed' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $revision): void {
            $revision->token ??= Str::lower(Str::random(32));
            $revision->status ??= RevisionStatus::EnCurso;
        });

        // Toda revisión nace con la pauta completa en "pendiente": el
        // inspector solo marca, nunca escribe los puntos.
        static::created(function (self $revision): void {
            $now = now();

            $revision->checks()->insert(array_map(fn (array $item) => [
                ...$item,
                'revision_id' => $revision->id,
                'result' => CheckResult::Pendiente->value,
                'created_at' => $now,
                'updated_at' => $now,
            ], RevisionChecklist::template()));
        });
    }

    // Relaciones

    /** @return HasMany<RevisionCheck, $this> */
    public function checks(): HasMany
    {
        return $this->hasMany(RevisionCheck::class)->orderBy('sort_order');
    }

    /** @return BelongsTo<Lead, $this> */
    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    /** @return BelongsTo<Vehicle, $this> */
    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeCompleted(Builder $query): Builder
    {
        return $query->where('status', RevisionStatus::Completada->value);
    }

    // Identidad

    /** Folio legible para el cliente y para buscar en el panel. */
    public function folio(): string
    {
        return 'PA-'.str_pad((string) $this->id, 5, '0', STR_PAD_LEFT);
    }

    public function vehicleTitle(): string
    {
        return collect([$this->brand, $this->model, $this->version, $this->year])
            ->filter()
            ->implode(' ') ?: 'Vehículo sin identificar';
    }

    public function isCompleted(): bool
    {
        return $this->status === RevisionStatus::Completada;
    }

    public function publicUrl(): string
    {
        return route('revisions.show', $this->token);
    }

    public function pdfUrl(): string
    {
        return route('revisions.pdf', $this->token);
    }

    public function pdfFilename(): string
    {
        return Str::slug('revision precompra '.$this->vehicleTitle().' '.$this->plate.' '.$this->folio()).'.pdf';
    }

    // Avance y resultados

    /** @return array{total: int, evaluated: int, correcto: int, observacion: int, incorrecto: int, na: int, pendiente: int} */
    public function tally(?Collection $checks = null): array
    {
        $checks ??= $this->checks;

        $counts = $checks->countBy(fn (RevisionCheck $check) => $check->result->value);

        return [
            'total' => $checks->count(),
            'evaluated' => $checks->filter(fn (RevisionCheck $check) => $check->result->isEvaluated())->count(),
            'correcto' => $counts[CheckResult::Correcto->value] ?? 0,
            'observacion' => $counts[CheckResult::Observacion->value] ?? 0,
            'incorrecto' => $counts[CheckResult::Incorrecto->value] ?? 0,
            'na' => $counts[CheckResult::NoAplica->value] ?? 0,
            'pendiente' => $counts[CheckResult::Pendiente->value] ?? 0,
        ];
    }

    public function progressPercent(): int
    {
        $tally = $this->tally();

        return $tally['total'] === 0 ? 0 : (int) floor($tally['evaluated'] * 100 / $tally['total']);
    }

    /** @return Collection<string, Collection<int, RevisionCheck>> por sección, en el orden de la pauta */
    public function checksBySection(): Collection
    {
        return $this->checks
            ->sortBy(fn (RevisionCheck $check) => [RevisionChecklist::order($check->section), $check->sort_order])
            ->groupBy('section');
    }

    /** Observaciones y fallas, las fallas primero. @return Collection<int, RevisionCheck> */
    public function findings(): Collection
    {
        return $this->checks
            ->filter(fn (RevisionCheck $check) => $check->result->isFinding())
            ->sortBy(fn (RevisionCheck $check) => [
                $check->result === CheckResult::Incorrecto ? 0 : 1,
                $check->critical ? 0 : 1,
                RevisionChecklist::order($check->section),
                $check->sort_order,
            ])
            ->values();
    }

    /** @return list<array{description: string, priority: ?string, cost: ?int}> */
    public function repairList(): array
    {
        return collect($this->repairs ?? [])
            ->filter(fn ($repair) => filled($repair['description'] ?? null))
            ->map(fn (array $repair) => [
                'description' => (string) $repair['description'],
                'priority' => $repair['priority'] ?? null,
                'cost' => isset($repair['cost']) && $repair['cost'] !== '' ? (int) $repair['cost'] : null,
            ])
            ->values()
            ->all();
    }

    public function repairsTotal(): int
    {
        return (int) collect($this->repairList())->sum('cost');
    }

    /**
     * Clasificación de una lectura de espesor de pintura, en micrones.
     * Una pintura de fábrica anda entre 80 y 160 µm; sobre 300 casi siempre
     * hay masilla debajo.
     */
    public static function paintLevel(?int $microns): ?string
    {
        return match (true) {
            $microns === null => null,
            $microns <= 160 => 'original',
            $microns <= 300 => 'repintado',
            default => 'masilla',
        };
    }

    /** Profundidad de dibujo en mm. El mínimo legal en Chile es 1,6 mm. */
    public static function tireLevel(?float $mm): ?string
    {
        return match (true) {
            $mm === null => null,
            $mm >= 4 => 'bien',
            $mm >= 1.6 => 'desgastado',
            default => 'bajo-minimo',
        };
    }

    /** Antigüedad del neumático a partir del DOT (semana y año, "2321"). */
    public static function tireAgeYears(?string $dot): ?int
    {
        $dot = preg_replace('/\D/', '', (string) $dot);

        if (strlen($dot) !== 4) {
            return null;
        }

        $year = 2000 + (int) substr($dot, 2, 2);
        $week = max(1, min(53, (int) substr($dot, 0, 2)));

        return (int) now()->setISODate($year, $week)->diffInYears(now());
    }

    /** @return array<string, int> lecturas de pintura válidas, por panel */
    public function paintReadings(): array
    {
        return collect($this->paint ?? [])
            ->filter(fn ($value) => is_numeric($value))
            ->map(fn ($value) => (int) $value)
            ->all();
    }

    public function hasPaintReadings(): bool
    {
        return $this->paintReadings() !== [];
    }

    public function hasTireReadings(): bool
    {
        return collect($this->tires ?? [])
            ->contains(fn ($tire) => filled($tire['depth'] ?? null) || filled($tire['dot'] ?? null));
    }

    /** @return list<array{code: string, description: ?string}> */
    public function obdCodeList(): array
    {
        return collect($this->obd_codes ?? [])
            ->filter(fn ($row) => filled($row['code'] ?? null))
            ->map(fn (array $row) => [
                'code' => Str::upper(trim((string) $row['code'])),
                'description' => $row['description'] ?? null,
            ])
            ->values()
            ->all();
    }

    // Contacto

    public function whatsappMessage(): string
    {
        $saludo = $this->client_name ? 'Hola '.Str::of($this->client_name)->before(' ').',' : 'Hola,';

        return $saludo.' aquí está el informe de la revisión precompra del '
            .$this->vehicleTitle().($this->plate ? ' (patente '.$this->plate.')' : '')
            .': '.$this->publicUrl();
    }

    public function whatsappUrl(): ?string
    {
        $digits = preg_replace('/\D/', '', (string) $this->client_phone);

        if ($digits === '') {
            return null;
        }

        // Números chilenos escritos sin código de país.
        if (strlen($digits) === 9 && str_starts_with($digits, '9')) {
            $digits = '56'.$digits;
        }

        return 'https://wa.me/'.$digits.'?text='.rawurlencode($this->whatsappMessage());
    }

    // Medios

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('fotos')
            ->useDisk(config('media-library.disk_name'))
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp']);
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        static::registerRevisionConversions($this);
    }

    /**
     * Las mismas conversiones para las fotos generales y las de cada punto.
     * "pdf" va en JPEG: dompdf no siempre trae soporte WebP y el informe
     * impreso no necesita más de 1000 px.
     */
    public static function registerRevisionConversions(HasMedia $model): void
    {
        $model->addMediaConversion('thumb')
            ->fit(Fit::Crop, 400, 300)
            ->format('webp')
            ->nonQueued()
            ->performOnCollections('fotos');

        $model->addMediaConversion('large')
            ->fit(Fit::Contain, 1600, 1600)
            ->format('webp')
            ->nonQueued()
            ->performOnCollections('fotos');

        $model->addMediaConversion('pdf')
            ->fit(Fit::Crop, 960, 720)
            ->format('jpg')
            ->quality(72)
            ->nonQueued()
            ->performOnCollections('fotos');
    }

    public function coverMedia(): ?Media
    {
        return $this->getFirstMedia('fotos');
    }
}

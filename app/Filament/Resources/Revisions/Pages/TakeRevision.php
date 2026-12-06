<?php

namespace App\Filament\Resources\Revisions\Pages;

use App\Enums\CheckResult;
use App\Enums\Fuel;
use App\Enums\RepairPriority;
use App\Enums\RevisionStatus;
use App\Enums\RevisionVerdict;
use App\Enums\Transmission;
use App\Filament\Resources\Revisions\RevisionResource;
use App\Models\Revision;
use App\Models\RevisionCheck;
use App\Models\Vehicle;
use App\Support\RevisionChecklist;
use App\Support\RevisionSummary;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Livewire\Attributes\Url;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Asistente de toma de la revisión precompra.
 *
 * Pensado para el celular, de pie al lado del auto: un paso por sección, cuatro
 * botones grandes por punto y todo se guarda al instante. Si se corta la señal
 * o se cierra la pestaña, no se pierde nada: se retoma en el mismo paso.
 */
class TakeRevision extends Page
{
    use InteractsWithRecord;
    use WithFileUploads;

    protected static string $resource = RevisionResource::class;

    protected string $view = 'filament.revisions.take';

    #[Url(as: 'paso')]
    public string $paso = 'datos';

    /** @var array<string, mixed> */
    public array $datos = [];

    /** @var array<string, mixed> */
    public array $pintura = [];

    /** @var array<string, array<string, mixed>> */
    public array $neumaticos = [];

    /** @var array<string, mixed> */
    public array $medidas = [];

    /** @var list<array{code: ?string, description: ?string}> */
    public array $codigos = [];

    /** @var array<string, mixed> */
    public array $cierre = [];

    /** @var list<array{description: ?string, priority: ?string, cost: mixed}> */
    public array $reparaciones = [];

    /** @var array<int, ?string> nota de cada punto, por id */
    public array $notas = [];

    /** Foto recién subida por el navegador, ya reducida. */
    public ?TemporaryUploadedFile $foto = null;

    private const DATOS = [
        'client_name', 'client_rut', 'client_phone', 'client_email',
        'brand', 'model', 'version', 'year', 'plate', 'vin', 'color', 'mileage_km',
        'fuel', 'transmission', 'engine', 'keys_count', 'location', 'inspected_at', 'inspector_name',
    ];

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);

        $revision = $this->getRevision();

        $this->datos = collect(self::DATOS)
            ->mapWithKeys(fn (string $campo) => [$campo => match ($campo) {
                'fuel', 'transmission' => $revision->{$campo}?->value,
                'inspected_at' => $revision->inspected_at?->format('Y-m-d\TH:i'),
                default => $revision->{$campo},
            }])
            ->all();

        $this->pintura = collect(RevisionChecklist::paintPanels())
            ->mapWithKeys(fn ($label, $panel) => [$panel => $revision->paint[$panel] ?? null])
            ->all();

        $this->neumaticos = collect(RevisionChecklist::tirePositions())
            ->mapWithKeys(fn ($label, $pos) => [$pos => [
                'depth' => $revision->tires[$pos]['depth'] ?? null,
                'dot' => $revision->tires[$pos]['dot'] ?? null,
                'brand' => $revision->tires[$pos]['brand'] ?? null,
            ]])
            ->all();

        $this->medidas = [
            'battery_voltage' => $revision->battery_voltage,
            'charging_voltage' => $revision->charging_voltage,
            'obd_scanned' => $revision->obd_scanned,
            'road_test_km' => $revision->road_test_km,
            'road_test_max_speed' => $revision->road_test_max_speed,
            'road_test_max_gear' => $revision->road_test_max_gear,
            'road_test_route' => $revision->road_test_route,
            'road_test_surface' => $revision->road_test_surface,
        ];

        $this->codigos = array_values($revision->obd_codes ?? []);

        $this->cierre = [
            'verdict' => $revision->verdict?->value,
            'summary' => $revision->summary,
            'vehicle_id' => $revision->vehicle_id,
            'is_sample' => $revision->is_sample,
        ];

        $this->reparaciones = array_values($revision->repairs ?? []);

        $this->notas = $revision->checks()->pluck('note', 'id')->all();

        // Sin ?paso en la URL se retoma donde quedó la última vez.
        if (! request()->has('paso') && filled($revision->current_step)) {
            $this->paso = $revision->current_step;
        }

        if (! array_key_exists($this->paso, $this->pasos())) {
            $this->paso = 'datos';
        }
    }

    public function getRevision(): Revision
    {
        /** @var Revision */
        return $this->getRecord();
    }

    public function getTitle(): string|Htmlable
    {
        return $this->getRevision()->vehicleTitle();
    }

    public function getSubheading(): ?string
    {
        $revision = $this->getRevision();

        return collect([$revision->folio(), $revision->plate, $revision->client_name])->filter()->implode(' · ');
    }

    public function getBreadcrumbs(): array
    {
        return [
            RevisionResource::getUrl() => 'Revisiones precompra',
            $this->getRevision()->folio(),
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('informe')
                ->label('Ver informe')
                ->icon('heroicon-o-document-text')
                ->color('gray')
                ->url(fn () => $this->getRevision()->publicUrl(), shouldOpenInNewTab: true),

            Action::make('pdf')
                ->label('PDF')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('gray')
                ->url(fn () => $this->getRevision()->pdfUrl(), shouldOpenInNewTab: true),
        ];
    }

    // Pasos

    /** @return array<string, string> */
    public function pasos(): array
    {
        $secciones = RevisionChecklist::sections();

        // El escáner va justo después del sistema eléctrico, donde está el punto
        // "Scanner" de la pauta: es la misma pasada con el equipo conectado.
        $pasos = ['datos' => 'Vehículo'];

        foreach ($secciones as $clave => $label) {
            $pasos[$clave] = $label;

            if ($clave === 'electrico') {
                $pasos['escaner'] = 'Escáner';
            }
        }

        return $pasos + ['fotos' => 'Fotos', 'cierre' => 'Conclusión'];
    }

    public function irA(string $paso): void
    {
        if (array_key_exists($paso, $this->pasos())) {
            $this->paso = $paso;
            $this->guardar(['current_step' => $paso]);
            $this->dispatch('paso-cambiado');
        }
    }

    public function siguiente(): void
    {
        $claves = array_keys($this->pasos());
        $i = array_search($this->paso, $claves, true);

        $this->irA($claves[min($i + 1, count($claves) - 1)]);
    }

    public function anterior(): void
    {
        $claves = array_keys($this->pasos());
        $i = array_search($this->paso, $claves, true);

        $this->irA($claves[max($i - 1, 0)]);
    }

    public function esSeccion(string $paso): bool
    {
        return array_key_exists($paso, RevisionChecklist::sections());
    }

    // Datos para la vista

    /** @return Collection<int, RevisionCheck> */
    public function checksDelPaso(): Collection
    {
        if (! $this->esSeccion($this->paso)) {
            return collect();
        }

        return $this->getRevision()->checks()
            ->where('section', $this->paso)
            ->with('media')
            ->get();
    }

    /** @return array<string, array{pendiente: int, hallazgos: int, fallas: int, total: int}> */
    public function resumenPorSeccion(): array
    {
        return $this->getRevision()->checks()
            ->get(['section', 'result'])
            ->groupBy('section')
            ->map(fn (Collection $checks) => [
                'total' => $checks->count(),
                'pendiente' => $checks->where('result', CheckResult::Pendiente)->count(),
                'hallazgos' => $checks->filter(fn ($c) => $c->result->isFinding())->count(),
                'fallas' => $checks->where('result', CheckResult::Incorrecto)->count(),
            ])
            ->all();
    }

    /** @return Collection<int, Media> */
    public function fotosGenerales(): Collection
    {
        return $this->getRevision()->getMedia('fotos');
    }

    /** @return array<int, string> */
    public function vehiculosDelStock(): array
    {
        return Vehicle::query()
            ->with(['brand', 'vehicleModel'])
            ->latest('id')
            ->limit(200)
            ->get()
            ->mapWithKeys(fn (Vehicle $v) => [$v->id => $v->fullTitle().($v->plate ? ' · '.$v->plate : '')])
            ->all();
    }

    public function opciones(): array
    {
        return [
            'fuel' => collect(Fuel::cases())->mapWithKeys(fn ($c) => [$c->value => $c->label()])->all(),
            'transmission' => collect(Transmission::cases())->mapWithKeys(fn ($c) => [$c->value => $c->label()])->all(),
            'verdict' => RevisionVerdict::cases(),
            'priority' => RepairPriority::cases(),
            'results' => [CheckResult::Correcto, CheckResult::Observacion, CheckResult::Incorrecto, CheckResult::NoAplica],
        ];
    }

    // Puntos de la pauta

    public function marcar(int $checkId, string $resultado): void
    {
        $resultado = CheckResult::tryFrom($resultado);

        if ($resultado === null) {
            return;
        }

        $check = $this->check($checkId);

        // Tocar el mismo botón de nuevo lo desmarca: corrige un toque errado
        // sin tener que buscar otra opción.
        $check->update(['result' => $check->result === $resultado ? CheckResult::Pendiente : $resultado]);
    }

    public function marcarPendientesComoCorrectos(string $seccion): void
    {
        $n = $this->getRevision()->checks()
            ->where('section', $seccion)
            ->where('result', CheckResult::Pendiente->value)
            ->update(['result' => CheckResult::Correcto->value, 'updated_at' => now()]);

        $this->getRevision()->touch();

        Notification::make()
            ->title($n === 1 ? '1 punto marcado como correcto' : "{$n} puntos marcados como correctos")
            ->success()
            ->send();
    }

    private function check(int $id): RevisionCheck
    {
        return $this->getRevision()->checks()->whereKey($id)->firstOrFail();
    }

    // Fotos

    /**
     * Guarda la foto que el navegador acaba de subir.
     *
     * Devuelve null si quedó guardada o el motivo del rechazo. La cola del
     * navegador necesita distinguir las dos cosas: un corte de señal se
     * reintenta, una foto rechazada no, y hay que avisarle al inspector en vez
     * de que la foto desaparezca sin explicación.
     */
    public function adjuntarFoto(?int $checkId = null): ?string
    {
        $validador = Validator::make(
            ['foto' => $this->foto],
            ['foto' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:15360']],
            [
                'foto.required' => 'La foto no alcanzó a llegar. Tómala de nuevo.',
                'foto.image' => 'Ese archivo no es una foto.',
                'foto.mimes' => 'Formato no soportado. Usa JPG o PNG.',
                'foto.max' => 'La foto pesa más de 15 MB.',
            ],
        );

        if ($validador->fails()) {
            $this->foto = null;

            return $validador->errors()->first('foto');
        }

        $destino = $checkId ? $this->check($checkId) : $this->getRevision();

        $destino->addMedia($this->foto->getRealPath())
            ->usingFileName(strtolower((string) str()->ulid()).'.'.($this->foto->guessExtension() ?: 'jpg'))
            ->toMediaCollection('fotos');

        $this->foto = null;
        $this->getRevision()->touch();

        return null;
    }

    public function borrarFoto(int $mediaId): void
    {
        $revision = $this->getRevision();

        $media = Media::query()->whereKey($mediaId)->firstOrFail();

        $esDeEstaRevision = match ($media->model_type) {
            Revision::class => (int) $media->model_id === $revision->id,
            RevisionCheck::class => $revision->checks()->whereKey($media->model_id)->exists(),
            default => false,
        };

        abort_unless($esDeEstaRevision, 403);

        $media->delete();
        $revision->touch();
    }

    /** Lleva una foto general al primer lugar: es la portada del informe. */
    public function usarComoPortada(int $mediaId): void
    {
        $ids = $this->fotosGenerales()->pluck('id')->all();

        if (! in_array($mediaId, $ids, true)) {
            return;
        }

        Media::setNewOrder([$mediaId, ...array_values(array_diff($ids, [$mediaId]))]);
    }

    // Autoguardado

    public function updated(string $propiedad, mixed $valor): void
    {
        $raiz = Str::before($propiedad, '.');

        match ($raiz) {
            'datos' => $this->guardarDato(Str::after($propiedad, 'datos.')),
            'notas' => $this->guardarNota((int) Str::after($propiedad, 'notas.')),
            'pintura' => $this->guardar(['paint' => $this->limpiarNumeros($this->pintura)]),
            'neumaticos' => $this->guardar(['tires' => $this->neumaticosLimpios()]),
            'medidas' => $this->guardarMedidas(),
            'codigos' => $this->guardar(['obd_codes' => array_values($this->codigos)]),
            'cierre' => $this->guardarCierre(),
            'reparaciones' => $this->guardar(['repairs' => array_values($this->reparaciones)]),
            default => null,
        };
    }

    private function guardarDato(string $campo): void
    {
        if (! in_array($campo, self::DATOS, true)) {
            return;
        }

        $valor = $this->datos[$campo];
        $valor = is_string($valor) ? trim($valor) : $valor;

        $reglas = [
            'year' => ['nullable', 'integer', 'min:1950', 'max:'.(date('Y') + 1)],
            'mileage_km' => ['nullable', 'integer', 'min:0', 'max:2000000'],
            'keys_count' => ['nullable', 'integer', 'min:0', 'max:9'],
            'client_email' => ['nullable', 'email'],
            'inspected_at' => ['nullable', 'date'],
            'fuel' => ['nullable', 'in:'.implode(',', array_column(Fuel::cases(), 'value'))],
            'transmission' => ['nullable', 'in:'.implode(',', array_column(Transmission::cases(), 'value'))],
        ][$campo] ?? ['nullable', 'string', 'max:255'];

        $this->resetErrorBag("datos.{$campo}");

        $validador = Validator::make([$campo => $valor], [$campo => $reglas]);

        if ($validador->fails()) {
            $this->addError("datos.{$campo}", $validador->errors()->first($campo));

            return;
        }

        $valor = match ($campo) {
            'plate' => $valor ? strtoupper(str_replace([' ', '-', '·', '.'], '', $valor)) : null,
            'vin' => $valor ? strtoupper($valor) : null,
            'inspected_at' => $valor ? Carbon::parse($valor) : null,
            default => $valor === '' ? null : $valor,
        };

        $this->guardar([$campo => $valor]);

        if ($campo === 'plate' || $campo === 'vin') {
            $this->datos[$campo] = $valor;
        }
    }

    private function guardarNota(int $checkId): void
    {
        $nota = trim((string) ($this->notas[$checkId] ?? '')) ?: null;

        $this->check($checkId)->update(['note' => $nota ? Str::limit($nota, 1000, '') : null]);
    }

    private function guardarMedidas(): void
    {
        $m = $this->medidas;

        $this->guardar([
            'battery_voltage' => self::decimal($m['battery_voltage'] ?? null, 2),
            'charging_voltage' => self::decimal($m['charging_voltage'] ?? null, 2),
            'obd_scanned' => (bool) ($m['obd_scanned'] ?? false),
            'road_test_km' => is_numeric($m['road_test_km'] ?? null) ? (int) $m['road_test_km'] : null,
            'road_test_max_speed' => is_numeric($m['road_test_max_speed'] ?? null) ? (int) $m['road_test_max_speed'] : null,
            'road_test_max_gear' => filled($m['road_test_max_gear'] ?? null) ? trim($m['road_test_max_gear']) : null,
            'road_test_route' => filled($m['road_test_route'] ?? null) ? trim($m['road_test_route']) : null,
            'road_test_surface' => filled($m['road_test_surface'] ?? null) ? trim($m['road_test_surface']) : null,
        ]);
    }

    private function guardarCierre(): void
    {
        $c = $this->cierre;

        $this->guardar([
            'verdict' => RevisionVerdict::tryFrom((string) ($c['verdict'] ?? ''))?->value,
            'summary' => filled($c['summary'] ?? null) ? trim($c['summary']) : null,
            'vehicle_id' => Vehicle::query()->whereKey($c['vehicle_id'] ?? 0)->value('id'),
            'is_sample' => (bool) ($c['is_sample'] ?? false),
        ]);
    }

    private function guardar(array $atributos): void
    {
        $this->getRevision()->update($atributos);
    }

    /** Acepta coma decimal, que es como se escribe en Chile: "4,5" o "12,6". */
    private static function decimal(mixed $valor, int $decimales): ?float
    {
        $valor = str_replace(',', '.', trim((string) $valor));

        return is_numeric($valor) ? round((float) $valor, $decimales) : null;
    }

    /** @return array<string, int> */
    private function limpiarNumeros(array $valores): array
    {
        return collect($valores)
            ->filter(fn ($v) => is_numeric($v))
            ->map(fn ($v) => (int) $v)
            ->all();
    }

    private function neumaticosLimpios(): array
    {
        return collect($this->neumaticos)
            ->map(fn (array $n) => [
                'depth' => self::decimal($n['depth'] ?? null, 1),
                'dot' => filled($n['dot'] ?? null) ? preg_replace('/\D/', '', $n['dot']) : null,
                'brand' => filled($n['brand'] ?? null) ? trim($n['brand']) : null,
            ])
            ->filter(fn (array $n) => array_filter($n, fn ($v) => $v !== null) !== [])
            ->all();
    }

    // Filas dinámicas

    public function agregarCodigo(): void
    {
        $this->codigos[] = ['code' => null, 'description' => null];
    }

    public function quitarCodigo(int $i): void
    {
        unset($this->codigos[$i]);
        $this->codigos = array_values($this->codigos);
        $this->guardar(['obd_codes' => $this->codigos]);
    }

    public function agregarReparacion(): void
    {
        $this->reparaciones[] = ['description' => null, 'priority' => RepairPriority::Pronto->value, 'cost' => null];
    }

    public function quitarReparacion(int $i): void
    {
        unset($this->reparaciones[$i]);
        $this->reparaciones = array_values($this->reparaciones);
        $this->guardar(['repairs' => $this->reparaciones]);
    }

    // Cierre

    /** Borrador de la conclusión armado con los hallazgos. El inspector lo edita. */
    public function redactarConclusion(): void
    {
        $this->cierre['summary'] = RevisionSummary::draft($this->getRevision()->fresh(['checks']));
        $this->guardarCierre();
    }

    /** Propone una reparación por cada falla que todavía no tenga una. */
    public function sugerirReparaciones(): void
    {
        $existentes = collect($this->reparaciones)->pluck('description')->map(fn ($d) => Str::lower((string) $d));

        $this->getRevision()->checks()
            ->where('result', CheckResult::Incorrecto->value)
            ->get()
            ->reject(fn (RevisionCheck $c) => $existentes->contains(Str::lower($c->label)))
            ->each(function (RevisionCheck $c): void {
                $this->reparaciones[] = [
                    'description' => $c->label.($c->note ? ': '.$c->note : ''),
                    'priority' => RepairPriority::Pronto->value,
                    'cost' => null,
                ];
            });

        $this->guardar(['repairs' => array_values($this->reparaciones)]);
    }

    public function finalizar(): void
    {
        $revision = $this->getRevision();

        if (blank($this->cierre['verdict'] ?? null)) {
            $this->addError('cierre.verdict', 'Elige la recomendación antes de cerrar la revisión.');

            return;
        }

        if (blank($revision->brand) || blank($revision->model)) {
            $this->irA('datos');
            Notification::make()->title('Falta la marca y el modelo del auto')->danger()->send();

            return;
        }

        $revision->update([
            'status' => RevisionStatus::Completada,
            'completed_at' => $revision->completed_at ?? now(),
        ]);

        Notification::make()
            ->title('Revisión cerrada')
            ->body('El informe ya está disponible para enviar.')
            ->success()
            ->send();
    }

    public function reabrir(): void
    {
        $this->getRevision()->update(['status' => RevisionStatus::EnCurso]);
    }
}

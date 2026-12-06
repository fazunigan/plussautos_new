@extends('layouts.app')

@php
    use App\Enums\CheckResult;
    use App\Enums\RepairPriority;
    use App\Support\RevisionReport;

    /** @var RevisionReport $report */
    $r = $report->revision;
    $t = $report->tally();
    $sample = $sample ?? false;
    $verdict = $r->verdict;
    $findings = $report->findings();
    $repairs = $r->repairList();
    $cover = $report->cover();
    $money = fn (int $n) => '$'.number_format($n, 0, ',', '.');
    $pdfUrl = $sample ? route('revisions.sample.pdf') : $r->pdfUrl();

    // Todas las fotos del informe en una sola lista para el visor ampliado.
    $visor = collect();
    foreach ($findings as $f) {
        foreach ($f->media as $m) {
            $visor->push(['src' => RevisionReport::url($m, 'large'), 'caption' => $f->label.($f->note ? ': '.$f->note : '')]);
        }
    }
    $indiceGeneral = $visor->count();
    foreach ($report->generalPhotos() as $m) {
        $visor->push(['src' => RevisionReport::url($m, 'large'), 'caption' => $r->vehicleTitle()]);
    }
    $verdictClasses = [
        'recomendable' => 'border-[#1F8A4C] text-[#1F8A4C]',
        'con_reparaciones' => 'border-accent text-accent-ink',
        'no_recomendable' => 'border-danger text-danger',
    ];
@endphp

@section('title', ($sample ? 'Informe de ejemplo' : 'Informe '.$r->folio()).' · Revisión precompra '.$r->vehicleTitle().' · Pluss Autos')
@section('description', 'Revisión precompra de '.$t['total'].' puntos con fotos de cada hallazgo, mediciones y recomendación.')

@push('head')
    <meta name="robots" content="noindex, nofollow">
@endpush

@section('content')
    <div x-data="{ abierto: null, fotos: @js($visor->values()) }"
         @keydown.escape.window="abierto = null"
         @keydown.arrow-right.window="if (abierto !== null) abierto = (abierto + 1) % fotos.length"
         @keydown.arrow-left.window="if (abierto !== null) abierto = (abierto - 1 + fotos.length) % fotos.length">

        @if ($sample)
            <div class="bg-primary-soft">
                <p class="mx-auto max-w-[1120px] px-5 py-3 text-sm">
                    Este es un informe real de un cliente, publicado con su permiso y sin sus datos.
                    <a href="{{ route('inspection.create') }}" class="font-semibold text-primary underline underline-offset-2">Pide el tuyo</a>.
                </p>
            </div>
        @elseif (! $r->isCompleted())
            <div class="bg-accent">
                <p class="mx-auto max-w-[1120px] px-5 py-3 text-sm font-semibold text-ink">Borrador: la revisión sigue en curso. Solo el equipo ve esta página.</p>
            </div>
        @endif

        <div class="mx-auto max-w-[1120px] px-5 py-8 pb-28 lg:pb-12">
            {{-- Encabezado --}}
            <header class="grid gap-8 lg:grid-cols-[1.15fr_1fr] lg:items-start">
                <div class="min-w-0">
                    <p class="text-sm font-semibold uppercase tracking-wide text-primary">Informe de revisión precompra</p>
                    <h1 class="title-display mt-2 text-2xl">
                        {{ collect([$r->brand, $r->model])->filter()->implode(' ') }}
                        @if ($r->year) <span class="font-normal text-ink-muted">{{ $r->year }}</span> @endif
                    </h1>
                    @if ($r->version)
                        <p class="mt-1 text-lg text-ink-muted">{{ $r->version }}</p>
                    @endif

                    @if ($cover)
                        <button type="button" @click="abierto = {{ $indiceGeneral }}" class="mt-6 block w-full overflow-hidden rounded-[16px] bg-surface">
                            <img src="{{ RevisionReport::url($cover, 'large') }}" alt="{{ $r->vehicleTitle() }}"
                                 class="aspect-[4/3] w-full object-cover" fetchpriority="high">
                        </button>
                    @endif
                </div>

                <div class="min-w-0">
                    @if ($verdict)
                        <section class="rounded-[16px] border-l-[6px] bg-surface p-6 {{ $verdictClasses[$verdict->value] }}">
                            <p class="text-xs font-semibold uppercase tracking-wide text-ink-muted">Nuestra recomendación</p>
                            <p class="title-display mt-1 text-xl">{{ $verdict->getLabel() }}</p>
                            <p class="mt-2 text-ink-muted">{{ $verdict->getDescription() }}</p>
                            @if (count($repairs))
                                <p class="mt-4 border-t border-border pt-4 text-sm text-ink-muted">
                                    Reparaciones estimadas
                                    <span class="figure-mono ml-1 text-lg font-semibold text-ink">{{ $money($r->repairsTotal()) }}</span>
                                </p>
                            @endif
                        </section>
                    @endif

                    <dl class="mt-5 grid grid-cols-4 gap-2 text-center">
                        @foreach ([
                            ['revisados', $report->inspectedCount(), 'text-ink'],
                            ['correctos', $t['correcto'], 'text-[#1F8A4C]'],
                            ['observ.', $t['observacion'], 'text-accent-ink'],
                            ['fallas', $t['incorrecto'], 'text-danger'],
                        ] as [$label, $n, $color])
                            <div class="rounded-[10px] bg-surface py-3">
                                <dd class="figure-mono text-xl font-semibold sm:text-2xl {{ $color }}">{{ $n }}</dd>
                                <dt class="text-xs text-ink-muted">{{ $label }}</dt>
                            </div>
                        @endforeach
                    </dl>

                    <dl class="mt-5 grid gap-x-6 border-t border-border text-sm sm:grid-cols-2">
                        @foreach ([...$report->vehicleFacts(), ...$report->visitFacts()] as $fact)
                            <div class="flex items-baseline justify-between gap-3 border-b border-border py-2.5">
                                <dt class="shrink-0 text-ink-muted">{{ $fact['label'] }}</dt>
                                <dd @class(['min-w-0 break-words text-right font-medium', 'figure-mono' => in_array($fact['label'], ['Patente', 'VIN', 'Kilometraje', 'Año', 'Folio'], true)])>{{ $fact['value'] }}</dd>
                            </div>
                        @endforeach
                    </dl>

                    <div class="mt-6 hidden lg:block">
                        <x-btn href="{{ $pdfUrl }}" block class="px-4 py-3.5" target="_blank">Descargar informe en PDF</x-btn>
                    </div>
                </div>
            </header>

            {{-- Conclusión --}}
            @if ($r->summary)
                <section class="mt-14 max-w-[72ch]">
                    <h2 class="title-display text-xl">Conclusión del inspector</h2>
                    <div class="mt-4 space-y-4 leading-relaxed">
                        @foreach (preg_split("/\n\s*\n/", trim($r->summary)) as $parrafo)
                            <p>{!! nl2br(e($parrafo)) !!}</p>
                        @endforeach
                    </div>
                </section>
            @endif

            {{-- Estado por sección --}}
            <section class="mt-14">
                <h2 class="title-display text-xl">Estado por sección</h2>
                <ul class="mt-5 divide-y divide-border border-y border-border">
                    @foreach ($report->sections() as $s)
                        @php $base = max(1, $s['total']); @endphp
                        <li class="grid grid-cols-[1fr_auto] items-center gap-x-4 gap-y-2 py-3 sm:grid-cols-[220px_1fr_150px]">
                            <span class="font-medium">{{ $s['label'] }}</span>
                            <span class="order-last col-span-2 flex h-2 overflow-hidden rounded-full bg-border sm:order-none sm:col-span-1">
                                <span class="bg-[#1F8A4C]" style="width: {{ $s['correcto'] * 100 / $base }}%"></span>
                                <span class="bg-accent" style="width: {{ $s['observacion'] * 100 / $base }}%"></span>
                                <span class="bg-danger" style="width: {{ $s['incorrecto'] * 100 / $base }}%"></span>
                            </span>
                            <span class="text-right text-sm">
                                @if ($s['incorrecto']) <span class="font-semibold text-danger">{{ $s['incorrecto'] }} {{ $s['incorrecto'] === 1 ? 'falla' : 'fallas' }}</span> @endif
                                @if ($s['observacion']) <span class="font-semibold text-accent-ink">{{ $s['observacion'] }} obs.</span> @endif
                                @if (! $s['incorrecto'] && ! $s['observacion']) <span class="text-ink-muted">Sin hallazgos</span> @endif
                            </span>
                        </li>
                    @endforeach
                </ul>
            </section>

            {{-- Hallazgos --}}
            @if ($findings->isNotEmpty())
                <section class="mt-14">
                    <h2 class="title-display text-xl">{{ $findings->count() }} {{ $findings->count() === 1 ? 'hallazgo' : 'hallazgos' }}</h2>
                    <p class="mt-2 text-ink-muted">Cada observación y falla, con su foto. Las fallas van primero.</p>

                    @php $idx = 0; @endphp
                    <ul class="mt-6 space-y-4">
                        @foreach ($findings as $f)
                            <li @class([
                                'rounded-[10px] border border-border border-l-[5px] p-5',
                                'border-l-danger' => $f->result === CheckResult::Incorrecto,
                                'border-l-accent' => $f->result === CheckResult::Observacion,
                            ])>
                                <div class="flex flex-wrap items-start justify-between gap-3">
                                    <div>
                                        <p class="text-sm text-ink-muted">
                                            {{ $f->sectionLabel() }}
                                            @if ($f->critical) · <span class="font-semibold text-danger">Punto crítico</span> @endif
                                        </p>
                                        <p class="text-lg font-semibold">{{ $f->label }}</p>
                                    </div>
                                    <span @class([
                                        'rounded-full px-3 py-1 text-xs font-semibold',
                                        'bg-danger text-white' => $f->result === CheckResult::Incorrecto,
                                        'bg-accent text-ink' => $f->result === CheckResult::Observacion,
                                    ])>{{ $f->result->label() }}</span>
                                </div>
                                @if ($f->note)
                                    <p class="mt-2 max-w-[68ch] leading-relaxed">{{ $f->note }}</p>
                                @endif
                                @if ($f->media->isNotEmpty())
                                    <div class="mt-4 grid grid-cols-3 gap-2 sm:grid-cols-4 lg:grid-cols-6">
                                        @foreach ($f->media as $m)
                                            <button type="button" @click="abierto = {{ $idx++ }}" class="overflow-hidden rounded-[8px] bg-surface">
                                                <img src="{{ RevisionReport::url($m, 'thumb') }}" alt="{{ $f->label }}" loading="lazy" decoding="async"
                                                     class="aspect-[4/3] w-full object-cover transition-transform duration-300 hover:scale-[1.04]">
                                            </button>
                                        @endforeach
                                    </div>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif

            {{-- Reparaciones --}}
            @if (count($repairs))
                <section class="mt-14">
                    <h2 class="title-display text-xl">Reparaciones estimadas</h2>
                    <p class="mt-2 max-w-[68ch] text-ink-muted">Valores referenciales para negociar el precio con el detalle en la mano.</p>
                    <ul class="mt-5 divide-y divide-border border-y border-border">
                        @foreach ($repairs as $rep)
                            @php $prio = $rep['priority'] ? RepairPriority::tryFrom($rep['priority']) : null; @endphp
                            <li class="flex flex-wrap items-baseline justify-between gap-x-6 gap-y-1 py-3">
                                <span>
                                    {{ $rep['description'] }}
                                    @if ($prio) <span class="block text-sm text-ink-muted">{{ $prio->getLabel() }}</span> @endif
                                </span>
                                <span class="figure-mono font-medium">{{ $rep['cost'] !== null ? $money($rep['cost']) : '—' }}</span>
                            </li>
                        @endforeach
                        <li class="flex items-baseline justify-between gap-6 py-3 font-semibold">
                            <span>Total estimado</span>
                            <span class="figure-mono">{{ $money($r->repairsTotal()) }}</span>
                        </li>
                    </ul>
                </section>
            @endif

            {{-- Mediciones --}}
            @if ($report->hasMeasurements())
                <section class="mt-14">
                    <h2 class="title-display text-xl">Mediciones</h2>
                    <div class="mt-5 grid gap-5 lg:grid-cols-2">
                        @if ($r->hasPaintReadings())
                            <div class="rounded-[10px] border border-border p-5">
                                <h3 class="font-semibold">Espesor de pintura</h3>
                                <p class="mt-1 text-sm text-ink-muted">Hasta 160 µm es pintura de fábrica; sobre 300, casi siempre hay masilla.</p>
                                <ul class="mt-4 grid grid-cols-2 gap-x-6 text-sm">
                                    @foreach ($report->paint() as $panel)
                                        @continue($panel['microns'] === null)
                                        <li class="flex items-center justify-between gap-3 border-b border-border py-2">
                                            <span class="flex items-center gap-2">
                                                <span class="size-2.5 shrink-0 rounded-full" style="background: {{ RevisionReport::levelHex($panel['level']) }}"></span>
                                                {{ $panel['label'] }}
                                            </span>
                                            <span class="figure-mono">{{ $panel['microns'] }} µm</span>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        @if ($tires = $report->tires())
                            <div class="rounded-[10px] border border-border p-5">
                                <h3 class="font-semibold">Neumáticos</h3>
                                <p class="mt-1 text-sm text-ink-muted">Mínimo legal 1,6 mm de dibujo.</p>
                                <ul class="mt-4 text-sm">
                                    @foreach ($tires as $tire)
                                        <li class="flex items-center justify-between gap-3 border-b border-border py-2">
                                            <span class="flex items-center gap-2">
                                                <span class="size-2.5 shrink-0 rounded-full" style="background: {{ RevisionReport::levelHex($tire['level']) }}"></span>
                                                {{ $tire['label'] }}
                                                @if ($tire['brand']) <span class="text-ink-muted">· {{ $tire['brand'] }}</span> @endif
                                            </span>
                                            <span class="figure-mono text-right">
                                                {{ $tire['depth'] !== null ? number_format($tire['depth'], 1, ',', '.').' mm' : '—' }}
                                                @if ($tire['age'] !== null) <span class="text-ink-muted">· {{ $tire['age'] }} {{ $tire['age'] === 1 ? 'año' : 'años' }}</span> @endif
                                            </span>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        @if ($r->obd_scanned)
                            <div class="rounded-[10px] border border-border p-5">
                                <h3 class="font-semibold">Escáner OBD</h3>
                                @forelse ($r->obdCodeList() as $code)
                                    <p class="mt-3"><span class="figure-mono font-semibold text-danger">{{ $code['code'] }}</span> {{ $code['description'] }}</p>
                                @empty
                                    <p class="mt-3 text-ink-muted">Sin códigos de falla registrados.</p>
                                @endforelse
                            </div>
                        @endif

                        @if ($r->battery_voltage !== null || $r->charging_voltage !== null || $report->hasRoadTest())
                            <div class="rounded-[10px] border border-border p-5">
                                <h3 class="font-semibold">Batería y prueba en ruta</h3>
                                <dl class="mt-3 space-y-2 text-sm">
                                    @if ($r->battery_voltage !== null)
                                        <div class="flex justify-between"><dt class="text-ink-muted">Batería en reposo</dt><dd class="figure-mono">{{ number_format((float) $r->battery_voltage, 1, ',', '.') }} V</dd></div>
                                    @endif
                                    @if ($r->charging_voltage !== null)
                                        <div class="flex justify-between"><dt class="text-ink-muted">Carga con motor en marcha</dt><dd class="figure-mono">{{ number_format((float) $r->charging_voltage, 1, ',', '.') }} V</dd></div>
                                    @endif
                                    @if ($r->road_test_km !== null)
                                        <div class="flex justify-between"><dt class="text-ink-muted">Recorrido de prueba</dt><dd class="figure-mono">{{ $r->road_test_km }} km{{ $r->road_test_max_speed ? ' · '.$r->road_test_max_speed.' km/h' : '' }}</dd></div>
                                    @endif
                                    @if ($r->road_test_max_gear)
                                        <div class="flex justify-between"><dt class="text-ink-muted">Marcha máxima</dt><dd>{{ $r->road_test_max_gear }}</dd></div>
                                    @endif
                                    @if ($r->road_test_route)
                                        <div class="flex justify-between"><dt class="text-ink-muted">Tipo de vía</dt><dd>{{ $r->road_test_route }}</dd></div>
                                    @endif
                                    @if ($r->road_test_surface)
                                        <div class="flex justify-between"><dt class="text-ink-muted">Superficie</dt><dd>{{ $r->road_test_surface }}</dd></div>
                                    @endif
                                </dl>
                            </div>
                        @endif
                    </div>
                </section>
            @endif

            {{-- Pauta completa --}}
            <section class="mt-14" x-data="{ abierta: null }">
                <h2 class="title-display text-xl">Pauta completa</h2>
                <p class="mt-2 text-ink-muted">Los {{ $t['total'] }} puntos, sección por sección.</p>
                <div class="mt-5 divide-y divide-border border-y border-border">
                    @foreach ($report->sections() as $s)
                        <div>
                            <button type="button" @click="abierta = abierta === '{{ $s['key'] }}' ? null : '{{ $s['key'] }}'"
                                    :aria-expanded="abierta === '{{ $s['key'] }}'"
                                    class="flex w-full items-center justify-between gap-4 py-4 text-left">
                                <span class="font-medium">{{ $s['label'] }}</span>
                                <span class="flex items-center gap-3 text-sm text-ink-muted">
                                    <span class="figure-mono">{{ $s['correcto'] }}/{{ $s['total'] }}</span>
                                    <svg class="size-5 transition-transform duration-200" :class="abierta === '{{ $s['key'] }}' && 'rotate-45'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path d="M12 5v14M5 12h14" stroke-linecap="round"/></svg>
                                </span>
                            </button>
                            <ul x-show="abierta === '{{ $s['key'] }}'" x-collapse class="grid gap-x-10 pb-4 sm:grid-cols-2">
                                @foreach ($s['checks'] as $c)
                                    <li class="flex items-baseline justify-between gap-4 border-b border-border/60 py-2 text-sm">
                                        <span>
                                            {{ $c->label }}
                                            @if ($c->critical) <span class="ml-1 text-xs font-semibold text-danger">crítico</span> @endif
                                        </span>
                                        <span @class([
                                            'shrink-0 font-medium',
                                            'text-[#1F8A4C]' => $c->result === CheckResult::Correcto,
                                            'text-accent-ink' => $c->result === CheckResult::Observacion,
                                            'text-danger' => $c->result === CheckResult::Incorrecto,
                                            'text-ink-muted' => in_array($c->result, [CheckResult::NoAplica, CheckResult::Pendiente], true),
                                        ])>{{ $c->result === CheckResult::Pendiente ? 'No revisado' : $c->result->label() }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endforeach
                </div>
            </section>

            {{-- Fotos generales --}}
            @if ($report->generalPhotos()->count() > 1)
                <section class="mt-14">
                    <h2 class="title-display text-xl">Registro fotográfico</h2>
                    <div class="mt-5 grid grid-cols-2 gap-2 sm:grid-cols-3 lg:grid-cols-4">
                        @foreach ($report->generalPhotos() as $i => $m)
                            <button type="button" @click="abierto = {{ $indiceGeneral + $i }}" class="overflow-hidden rounded-[8px] bg-surface">
                                <img src="{{ RevisionReport::url($m, 'thumb') }}" alt="{{ $r->vehicleTitle() }}, foto {{ $i + 1 }}" loading="lazy" decoding="async"
                                     class="aspect-[4/3] w-full object-cover transition-transform duration-300 hover:scale-[1.04]">
                            </button>
                        @endforeach
                    </div>
                </section>
            @endif

            <section class="mt-14 max-w-[72ch] border-t border-border pt-6 text-sm leading-relaxed text-ink-muted">
                <h2 class="font-semibold text-ink">Alcance de esta revisión</h2>
                <p class="mt-2">
                    Inspección visual, funcional y con instrumentos (medidor de espesor de pintura, escáner OBD y multímetro), sin desarmar
                    componentes, en la fecha y lugar indicados. Describe el estado del auto en ese momento y no es una garantía de su
                    funcionamiento futuro. Recomendamos confirmar el certificado de anotaciones vigentes en el Registro Civil el mismo día de la compra.
                </p>
            </section>
        </div>

        {{-- Descarga del PDF, siempre a mano en el celular. --}}
        <div class="fixed inset-x-0 bottom-0 z-[20] border-t border-border bg-bg/95 p-3 backdrop-blur lg:hidden">
            <x-btn href="{{ $pdfUrl }}" block class="py-3" target="_blank">Descargar informe en PDF</x-btn>
        </div>

        {{-- Visor de fotos --}}
        <template x-if="abierto !== null">
            <div class="fixed inset-0 z-[40] flex flex-col bg-ink/95" role="dialog" aria-modal="true" aria-label="Foto ampliada"
                 x-data="{ x0: null }"
                 @touchstart="x0 = $event.touches[0].clientX"
                 @touchend="if (x0 !== null) { const d = $event.changedTouches[0].clientX - x0; if (Math.abs(d) > 50) abierto = d < 0 ? (abierto + 1) % fotos.length : (abierto - 1 + fotos.length) % fotos.length; x0 = null }">
                <div class="flex items-center justify-between p-4 text-white">
                    <p class="figure-mono text-sm" x-text="`${abierto + 1} / ${fotos.length}`"></p>
                    <button type="button" @click="abierto = null" class="rounded-full p-2 hover:bg-white/10" aria-label="Cerrar">
                        <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18" stroke-linecap="round"/></svg>
                    </button>
                </div>
                <div class="relative flex min-h-0 flex-1 items-center justify-center px-2" @click.self="abierto = null">
                    <img :src="fotos[abierto].src" :alt="fotos[abierto].caption" class="max-h-full max-w-full rounded-[8px] object-contain">
                    <button type="button" @click="abierto = (abierto - 1 + fotos.length) % fotos.length" x-show="fotos.length > 1"
                            class="absolute left-3 hidden rounded-full bg-white/10 p-3 text-white hover:bg-white/20 sm:block" aria-label="Foto anterior">
                        <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M15 18l-6-6 6-6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </button>
                    <button type="button" @click="abierto = (abierto + 1) % fotos.length" x-show="fotos.length > 1"
                            class="absolute right-3 hidden rounded-full bg-white/10 p-3 text-white hover:bg-white/20 sm:block" aria-label="Foto siguiente">
                        <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M9 18l6-6-6-6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </button>
                </div>
                <p class="p-4 text-center text-sm text-white/80" x-text="fotos[abierto].caption"></p>
            </div>
        </template>
    </div>
@endsection

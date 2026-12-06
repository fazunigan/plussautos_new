@php
    use App\Enums\CheckResult;
    use App\Enums\RepairPriority;
    use App\Support\RevisionReport;

    /** @var RevisionReport $report */
    $r = $report->revision;
    $t = $report->tally();
    $verdict = $r->verdict;
    $cover = $report->cover();
    $coverUri = $cover ? RevisionReport::dataUri($cover) : null;
    $findings = $report->findings();
    $repairs = $r->repairList();
    $fonts = resource_path('pdf/fonts');
    $money = fn (int $n) => '$'.number_format($n, 0, ',', '.');
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<title>Revisión precompra {{ $r->folio() }} · {{ $r->vehicleTitle() }}</title>
<style>
    @font-face { font-family: 'archivo'; font-weight: 400; src: url('{{ $fonts }}/Archivo-Regular.ttf'); }
    @font-face { font-family: 'archivo'; font-weight: 600; src: url('{{ $fonts }}/Archivo-SemiBold.ttf'); }
    @font-face { font-family: 'archivo'; font-weight: 700; src: url('{{ $fonts }}/Archivo-Bold.ttf'); }
    @font-face { font-family: 'geistmono'; font-weight: 400; src: url('{{ $fonts }}/GeistMono-Regular.ttf'); }
    @font-face { font-family: 'geistmono'; font-weight: 600; src: url('{{ $fonts }}/GeistMono-Medium.ttf'); }
    @font-face { font-family: 'geistmono'; font-weight: 700; src: url('{{ $fonts }}/GeistMono-Medium.ttf'); }

    @page { margin: 26mm 15mm 18mm 15mm; }

    * { box-sizing: border-box; }
    body { font-family: 'archivo', sans-serif; font-size: 9.5pt; line-height: 1.45; color: #101620; margin: 0; }
    h1, h2, h3, p { margin: 0; }
    table { border-collapse: collapse; width: 100%; }
    td, th { vertical-align: top; padding: 0; }
    .mono { font-family: 'geistmono', monospace; }
    .muted { color: #4F5661; }
    .small { font-size: 8pt; }
    .xs { font-size: 7pt; }
    .bold { font-weight: 700; }
    .semi { font-weight: 600; }
    .caps { text-transform: uppercase; letter-spacing: 0.08em; font-size: 7pt; font-weight: 600; color: #4F5661; }
    .page-break { page-break-before: always; }
    .avoid { page-break-inside: avoid; }

    /* Encabezado y pie en todas las páginas */
    .header { position: fixed; top: -19mm; left: 0; right: 0; height: 12mm; border-bottom: 1px solid #D9DEE6; }
    .header img { height: 8mm; }
    .footer { position: fixed; bottom: -12mm; left: 0; right: 0; height: 8mm; border-top: 1px solid #D9DEE6; padding-top: 2mm; font-size: 7pt; color: #4F5661; }

    .section-title { font-size: 13pt; font-weight: 700; color: #101620; margin: 0 0 3mm 0; }
    .section-title .count { color: #4F5661; font-weight: 400; }
    .block { margin-top: 7mm; }

    .pill { display: inline-block; padding: 0.6mm 2.2mm; border-radius: 2mm; font-size: 7pt; font-weight: 600; color: #fff; }
    .dot { display: inline-block; width: 2.2mm; height: 2.2mm; border-radius: 1.1mm; }

    .facts td { padding: 1.1mm 0; border-bottom: 1px solid #EEF1F5; }
    .facts td.k { color: #4F5661; width: 34%; }

    .stat { text-align: center; padding: 3mm 0; background: #F4F7FC; }
    .stat .n { font-size: 18pt; font-weight: 700; line-height: 1.1; }

    .bar td { height: 2.4mm; padding: 0; }

    .check-table td { padding: 0.8mm 1.5mm; border-bottom: 1px solid #EEF1F5; font-size: 7.6pt; line-height: 1.3; }
    .check-table td.res { width: 13mm; text-align: right; white-space: nowrap; }

    .finding { border: 1px solid #D9DEE6; border-left-width: 1.2mm; padding: 3mm 3.5mm; margin-bottom: 3.5mm; }
    .photo { width: 100%; border-radius: 1mm; }

    .panel-cell { border: 1px solid #D9DEE6; padding: 1.8mm 2mm; text-align: center; }
    .repairs td, .repairs th { padding: 1.8mm 2mm; border-bottom: 1px solid #EEF1F5; }
    .repairs th { text-align: left; font-size: 7pt; text-transform: uppercase; letter-spacing: 0.06em; color: #4F5661; border-bottom: 1px solid #D9DEE6; }
</style>
</head>
<body>

<div class="header">
    <table>
        <tr>
            <td style="vertical-align: middle;"><img src="{{ RevisionReport::fileUri(resource_path('pdf/logo.png')) }}" alt="Pluss Autos"></td>
            <td style="vertical-align: middle; text-align: right;" class="small muted">
                Revisión precompra · <span class="mono">{{ $r->folio() }}</span>
                @unless ($report->anonymous)
                    @if ($r->plate) · Patente <span class="mono">{{ $r->plate }}</span> @endif
                @endunless
            </td>
        </tr>
    </table>
</div>

<div class="footer">
    <table>
        <tr>
            <td>Pluss Autos · plussautos.cl · Informe {{ $r->completed_at ? 'emitido el '.$r->completed_at->format('d/m/Y') : 'en borrador' }}</td>
            <td></td>
        </tr>
    </table>
</div>

{{-- ============ PORTADA Y RESUMEN ============ --}}
<p class="caps" style="color: #004AAD;">Informe de revisión precompra</p>
<h1 style="font-size: 22pt; font-weight: 700; line-height: 1.15; margin-top: 1.5mm;">
    {{ collect([$r->brand, $r->model])->filter()->implode(' ') }}
    @if ($r->year) <span class="muted" style="font-weight: 400;">{{ $r->year }}</span> @endif
</h1>
@if ($r->version)
    <p class="muted" style="font-size: 11pt; margin-top: 0.5mm;">{{ $r->version }}</p>
@endif

@php $visita = collect($report->visitFacts())->reject(fn ($f) => $f['label'] === 'Folio'); @endphp
@if ($visita->isNotEmpty())
    <table style="margin-top: 3mm; border-top: 1px solid #D9DEE6; border-bottom: 1px solid #D9DEE6;">
        <tr>
            @foreach ($visita as $fact)
                <td style="padding: 1.8mm 3mm 1.8mm 0;">
                    <p class="xs muted">{{ $fact['label'] }}</p>
                    <p class="small semi">{{ $fact['value'] }}</p>
                </td>
            @endforeach
        </tr>
    </table>
@endif

<table style="margin-top: 4mm;">
    <tr>
        @if ($coverUri)
            <td style="width: 48%; padding-right: 5mm;">
                <img src="{{ $coverUri }}" class="photo" alt="">
            </td>
        @endif
        <td>
            {{-- Ficha en dos columnas: deja espacio en la portada para el estado por sección. --}}
            <table>
                @foreach (array_chunk($report->vehicleFacts(), 2) as $par)
                    <tr>
                        @foreach ($par as $fact)
                            <td style="width: 50%; padding: 0 2mm 2.2mm 0; border-bottom: 1px solid #EEF1F5;">
                                <p class="xs muted" style="padding-top: 1.5mm;">{{ $fact['label'] }}</p>
                                <p class="{{ in_array($fact['label'], ['Patente', 'VIN', 'Kilometraje', 'Año'], true) ? 'mono' : '' }} semi">{{ $fact['value'] }}</p>
                            </td>
                        @endforeach
                        @if (count($par) === 1) <td></td> @endif
                    </tr>
                @endforeach
            </table>
        </td>
    </tr>
</table>

{{-- Veredicto: lo primero que el cliente necesita saber --}}
@if ($verdict)
    <table class="avoid" style="margin-top: 5mm; background: #F4F7FC; border-left: 2mm solid {{ $verdict->hex() }};">
        <tr>
            <td style="padding: 4mm 5mm;">
                <p class="caps">Nuestra recomendación</p>
                <p style="font-size: 16pt; font-weight: 700; color: {{ $verdict->hex() }}; margin-top: 1mm;">{{ $verdict->getLabel() }}</p>
                <p class="muted" style="margin-top: 0.8mm;">{{ $verdict->getDescription() }}</p>
            </td>
            @if (count($repairs))
                <td style="padding: 4mm 5mm; width: 34%; text-align: right; vertical-align: middle;">
                    <p class="caps">Reparaciones estimadas</p>
                    <p class="mono" style="font-size: 15pt; font-weight: 600; margin-top: 1mm;">{{ $money($r->repairsTotal()) }}</p>
                    <p class="xs muted">{{ count($repairs) }} {{ count($repairs) === 1 ? 'ítem' : 'ítems' }}, detalle en la página 2</p>
                </td>
            @endif
        </tr>
    </table>
@endif

<table style="margin-top: 4mm;" class="avoid">
    <tr>
        <td class="stat" style="width: 25%;"><p class="n mono">{{ $report->inspectedCount() }}</p><p class="xs muted">puntos revisados</p></td>
        <td style="width: 1.5mm;"></td>
        <td class="stat" style="width: 25%;"><p class="n mono" style="color: #1F8A4C;">{{ $t['correcto'] }}</p><p class="xs muted">correctos</p></td>
        <td style="width: 1.5mm;"></td>
        <td class="stat" style="width: 25%;"><p class="n mono" style="color: #E88B23;">{{ $t['observacion'] }}</p><p class="xs muted">observaciones</p></td>
        <td style="width: 1.5mm;"></td>
        <td class="stat" style="width: 25%;"><p class="n mono" style="color: #B91C1E;">{{ $t['incorrecto'] }}</p><p class="xs muted">fallas</p></td>
    </tr>
</table>

{{-- Estado por sección --}}
<div class="avoid" style="margin-top: 5mm;">
    <p class="section-title" style="font-size: 11pt; margin-bottom: 1.5mm;">Estado por sección</p>
    @php $secciones = $report->sections(); $mitad = (int) ceil(count($secciones) / 2); @endphp
    {{-- En dos columnas para que quepa en la portada junto al veredicto. --}}
    <table>
        <tr>
            @foreach ([array_slice($secciones, 0, $mitad), array_slice($secciones, $mitad)] as $columna)
                <td style="width: 50%; {{ $loop->first ? 'padding-right: 4mm;' : 'padding-left: 4mm;' }}">
                    <table>
                        @foreach ($columna as $s)
                            @php $base = max(1, $s['total']); @endphp
                            <tr>
                                <td style="width: 42%; padding: 1mm 0; border-bottom: 1px solid #EEF1F5;" class="small">{{ $s['label'] }}</td>
                                <td style="padding: 2.4mm 2.5mm 0 0; border-bottom: 1px solid #EEF1F5;">
                                    <table class="bar">
                                        <tr>
                                            @if ($s['correcto']) <td style="width: {{ $s['correcto'] * 100 / $base }}%; background: #1F8A4C;"></td> @endif
                                            @if ($s['observacion']) <td style="width: {{ $s['observacion'] * 100 / $base }}%; background: #E88B23;"></td> @endif
                                            @if ($s['incorrecto']) <td style="width: {{ $s['incorrecto'] * 100 / $base }}%; background: #B91C1E;"></td> @endif
                                            @if ($s['otros']) <td style="width: {{ $s['otros'] * 100 / $base }}%; background: #D9DEE6;"></td> @endif
                                        </tr>
                                    </table>
                                </td>
                                <td style="width: 19%; padding: 1.2mm 0; text-align: right; border-bottom: 1px solid #EEF1F5;" class="xs">
                                    @if ($s['incorrecto']) <span style="color: #B91C1E;" class="semi">{{ $s['incorrecto'] }} {{ $s['incorrecto'] === 1 ? 'falla' : 'fallas' }}</span>
                                    @elseif ($s['observacion']) <span style="color: #924000;" class="semi">{{ $s['observacion'] }} obs.</span>
                                    @else <span class="muted">Sin hallazgos</span> @endif
                                </td>
                            </tr>
                        @endforeach
                    </table>
                </td>
            @endforeach
        </tr>
    </table>
</div>

{{-- ============ CONCLUSIÓN Y REPARACIONES ============ --}}
<div class="page-break"></div>

@if ($r->summary)
    <p class="section-title">Conclusión del inspector</p>
    @foreach (preg_split("/\n\s*\n/", trim($r->summary)) as $parrafo)
        <p style="margin-bottom: 2.5mm; font-size: 10pt; line-height: 1.55;">{!! nl2br(e($parrafo)) !!}</p>
    @endforeach
@endif

@if (count($repairs))
    <div class="block avoid">
        <p class="section-title">Reparaciones estimadas</p>
        <table class="repairs">
            <tr><th>Qué reparar</th><th style="width: 30%;">Urgencia</th><th style="width: 20%; text-align: right;">Costo aprox.</th></tr>
            @foreach ($repairs as $rep)
                @php $prio = $rep['priority'] ? RepairPriority::tryFrom($rep['priority']) : null; @endphp
                <tr>
                    <td>{{ $rep['description'] }}</td>
                    <td>@if ($prio)<span class="dot" style="background: {{ $prio->hex() }};"></span> {{ $prio->getLabel() }}@endif</td>
                    <td class="mono" style="text-align: right;">{{ $rep['cost'] !== null ? $money($rep['cost']) : '—' }}</td>
                </tr>
            @endforeach
            <tr>
                <td colspan="2" class="semi" style="border-bottom: 0;">Total estimado</td>
                <td class="mono semi" style="text-align: right; border-bottom: 0;">{{ $money($r->repairsTotal()) }}</td>
            </tr>
        </table>
        <p class="xs muted" style="margin-top: 1.5mm;">Valores referenciales de mercado en repuestos alternativos de buena calidad y mano de obra de taller independiente. Úsalos para negociar el precio.</p>
    </div>
@endif

{{-- ============ MEDICIONES ============ --}}
@if ($report->hasMeasurements())
    <div class="block">
        @if ($r->hasPaintReadings())
            @php $p = $report->paint(); @endphp
            <div class="avoid">
                <p class="section-title">Mediciones</p>
                <p class="semi" style="margin-bottom: 1.5mm;">Espesor de pintura <span class="muted small" style="font-weight: 400;">· micrones (µm)</span></p>
                @php
                    $cell = function (string $key) use ($p) {
                        $x = $p[$key];
                        $color = \App\Support\RevisionReport::levelHex($x['level']);
                        $valor = $x['microns'] !== null ? $x['microns'].' µm' : '—';
                        return '<div class="xs muted">'.e($x['label']).'</div>'
                            .'<div class="mono semi" style="font-size: 10pt; color: '.$color.';">'.e($valor).'</div>';
                    };
                @endphp
                {{-- Diagrama del auto visto desde arriba: lado izquierdo, centro y lado derecho. --}}
                <table style="width: 82%; margin: 0 auto;">
                    <tr>
                        <td style="width: 30%;"></td>
                        <td style="width: 40%; padding: 0 2mm;"><div class="panel-cell" style="border-radius: 6mm 6mm 1mm 1mm;">{!! $cell('capo') !!}</div></td>
                        <td style="width: 30%;"></td>
                    </tr>
                    <tr>
                        <td style="padding-top: 1.5mm;"><div class="panel-cell">{!! $cell('tapabarro_di') !!}</div></td>
                        <td rowspan="4" style="padding: 1.5mm 2mm 0;">
                            <div class="panel-cell" style="height: 46mm; padding-top: 18mm;">{!! $cell('techo') !!}</div>
                        </td>
                        <td style="padding-top: 1.5mm;"><div class="panel-cell">{!! $cell('tapabarro_dd') !!}</div></td>
                    </tr>
                    <tr>
                        <td style="padding-top: 1.5mm;"><div class="panel-cell">{!! $cell('puerta_di') !!}</div></td>
                        <td style="padding-top: 1.5mm;"><div class="panel-cell">{!! $cell('puerta_dd') !!}</div></td>
                    </tr>
                    <tr>
                        <td style="padding-top: 1.5mm;"><div class="panel-cell">{!! $cell('puerta_ti') !!}</div></td>
                        <td style="padding-top: 1.5mm;"><div class="panel-cell">{!! $cell('puerta_td') !!}</div></td>
                    </tr>
                    <tr>
                        <td style="padding-top: 1.5mm;"><div class="panel-cell">{!! $cell('costado_ti') !!}</div></td>
                        <td style="padding-top: 1.5mm;"><div class="panel-cell">{!! $cell('costado_td') !!}</div></td>
                    </tr>
                    <tr>
                        <td></td>
                        <td style="padding: 1.5mm 2mm 0;"><div class="panel-cell" style="border-radius: 1mm 1mm 4mm 4mm;">{!! $cell('maleta') !!}</div></td>
                        <td></td>
                    </tr>
                </table>
                <p class="xs muted" style="text-align: center; margin-top: 2mm;">
                    <span class="dot" style="background: #1F8A4C;"></span> Hasta 160 µm: pintura de fábrica &nbsp;
                    <span class="dot" style="background: #E88B23;"></span> 161 a 300 µm: repintado &nbsp;
                    <span class="dot" style="background: #B91C1E;"></span> Sobre 300 µm: masilla probable
                </p>
            </div>
        @endif

        @if ($tires = $report->tires())
            <div class="avoid" style="margin-top: 6mm;">
                @unless ($r->hasPaintReadings()) <p class="section-title">Mediciones</p> @endunless
                <p class="semi" style="margin-bottom: 1.5mm;">Neumáticos</p>
                <table class="repairs">
                    <tr><th>Posición</th><th>Marca</th><th style="text-align: right;">Dibujo</th><th style="text-align: right;">Fabricación (DOT)</th><th>Estado</th></tr>
                    @foreach ($tires as $tire)
                        <tr>
                            <td>{{ $tire['label'] }}</td>
                            <td>{{ $tire['brand'] ?: '—' }}</td>
                            <td class="mono" style="text-align: right;">{{ $tire['depth'] !== null ? number_format($tire['depth'], 1, ',', '.').' mm' : '—' }}</td>
                            <td class="mono" style="text-align: right;">
                                @if ($tire['dot'] && strlen($tire['dot']) === 4)
                                    {{ substr($tire['dot'], 0, 2) }}/20{{ substr($tire['dot'], 2, 2) }}
                                    @if ($tire['age'] !== null) <span class="muted">({{ $tire['age'] }} {{ $tire['age'] === 1 ? 'año' : 'años' }})</span> @endif
                                @else — @endif
                            </td>
                            <td>
                                <span class="dot" style="background: {{ RevisionReport::levelHex($tire['level']) }};"></span>
                                {{ RevisionReport::levelLabel($tire['level']) }}
                                @if ($tire['age'] !== null && $tire['age'] >= 6) <span style="color: #924000;">· antiguo</span> @endif
                            </td>
                        </tr>
                    @endforeach
                </table>
                <p class="xs muted" style="margin-top: 1.5mm;">El mínimo legal en Chile es 1,6 mm. Sobre 6 años el caucho se endurece aunque tenga dibujo.</p>
            </div>
        @endif

        <table style="margin-top: 6mm;" class="avoid">
            <tr>
                @if ($r->battery_voltage !== null || $r->charging_voltage !== null)
                    <td style="width: 33%; padding-right: 3mm;">
                        <div style="background: #F4F7FC; padding: 3mm;">
                            <p class="caps">Batería y carga</p>
                            @if ($r->battery_voltage !== null)
                                <p style="margin-top: 1.5mm;"><span class="mono semi">{{ number_format((float) $r->battery_voltage, 1, ',', '.') }} V</span> <span class="small muted">en reposo</span>
                                    <span class="dot" style="background: {{ $report->batteryOk() ? '#1F8A4C' : '#E88B23' }};"></span></p>
                            @endif
                            @if ($r->charging_voltage !== null)
                                <p><span class="mono semi">{{ number_format((float) $r->charging_voltage, 1, ',', '.') }} V</span> <span class="small muted">con motor en marcha</span>
                                    <span class="dot" style="background: {{ $report->chargingOk() ? '#1F8A4C' : '#E88B23' }};"></span></p>
                            @endif
                        </div>
                    </td>
                @endif
                @if ($r->obd_scanned)
                    @php $codes = $r->obdCodeList(); @endphp
                    <td style="padding-right: 3mm;">
                        <div style="background: #F4F7FC; padding: 3mm;">
                            <p class="caps">Escáner OBD</p>
                            @forelse ($codes as $code)
                                <p style="margin-top: 1.2mm;"><span class="mono semi" style="color: #B91C1E;">{{ $code['code'] }}</span> <span class="small">{{ $code['description'] }}</span></p>
                            @empty
                                <p style="margin-top: 1.5mm;"><span class="dot" style="background: #1F8A4C;"></span> Sin códigos de falla registrados</p>
                            @endforelse
                        </div>
                    </td>
                @endif
                @if ($report->hasRoadTest())
                    <td style="width: 33%;">
                        <div style="background: #F4F7FC; padding: 3mm;">
                            <p class="caps">Prueba en ruta</p>
                            <p style="margin-top: 1.5mm;">
                                @if ($r->road_test_km !== null) <span class="mono semi">{{ $r->road_test_km }} km</span> recorridos @endif
                                @if ($r->road_test_max_speed) · hasta <span class="mono semi">{{ $r->road_test_max_speed }} km/h</span> @endif
                                @if ($r->road_test_max_gear) · en {{ \Illuminate\Support\Str::lower($r->road_test_max_gear) }} @endif
                            </p>
                            @if ($r->road_test_route || $r->road_test_surface) <p class="small muted">{{ collect([$r->road_test_route, $r->road_test_surface])->filter()->implode(' · ') }}</p> @endif
                        </div>
                    </td>
                @endif
            </tr>
        </table>
    </div>
@endif

{{-- ============ HALLAZGOS CON FOTOS ============ --}}
@if ($findings->isNotEmpty())
    <div class="page-break"></div>
    <p class="section-title">Hallazgos <span class="count">· {{ $findings->count() }}</span></p>
    <p class="muted" style="margin-bottom: 4mm;">Cada observación y falla, con su ubicación y foto. Las fallas van primero.</p>

    @foreach ($findings as $f)
        @php
            $fotos = $f->media->take(3)->map(fn ($m) => RevisionReport::dataUri($m))->filter()->values();
        @endphp
        <div class="finding avoid" style="border-left-color: {{ $f->result->hex() }};">
            <table>
                <tr>
                    <td>
                        <p class="xs muted">{{ $f->sectionLabel() }}@if ($f->critical) · <span style="color: #B91C1E;" class="semi">Punto crítico</span>@endif</p>
                        <p class="semi" style="font-size: 10.5pt;">{{ $f->label }}</p>
                    </td>
                    <td style="width: 26mm; text-align: right;">
                        <span class="pill" style="background: {{ $f->result->hex() }}; {{ $f->result === CheckResult::Observacion ? 'color: #101620;' : '' }}">{{ $f->result->label() }}</span>
                    </td>
                </tr>
            </table>
            @if ($f->note)
                <p style="margin-top: 1.5mm;">{{ $f->note }}</p>
            @endif
            @if ($fotos->isNotEmpty())
                <table style="margin-top: 2.5mm;">
                    <tr>
                        @foreach ($fotos as $uri)
                            <td style="width: 33.33%; padding-right: {{ $loop->last ? 0 : '2mm' }};"><img src="{{ $uri }}" class="photo" alt=""></td>
                        @endforeach
                        @for ($i = $fotos->count(); $i < 3; $i++) <td style="width: 33.33%;"></td> @endfor
                    </tr>
                </table>
            @endif
        </div>
    @endforeach
@endif

{{-- ============ PAUTA COMPLETA ============ --}}
<div class="page-break"></div>
<p class="section-title">Pauta completa <span class="count">· {{ $t['total'] }} puntos</span></p>
<p class="muted" style="margin-bottom: 4mm;">
    <span class="dot" style="background: #1F8A4C;"></span> Correcto &nbsp;
    <span class="dot" style="background: #E88B23;"></span> Observación &nbsp;
    <span class="dot" style="background: #B91C1E;"></span> Falla &nbsp;
    <span class="dot" style="background: #9AA3AF;"></span> No aplica o no revisado &nbsp;
    <span class="semi" style="color: #B91C1E;">crítico</span>: punto crítico de garantía
</p>

@foreach ($report->sections() as $s)
    <div class="avoid" style="margin-bottom: 4mm;">
        <p class="semi" style="font-size: 10pt; padding-bottom: 1mm; border-bottom: 1.5px solid #101620;">{{ $s['label'] }}</p>
        <table class="check-table">
            @foreach ($s['checks']->chunk(2) as $pair)
                <tr>
                    @foreach ($pair as $c)
                        @php $label = $c->result === CheckResult::Pendiente ? 'No revisado' : $c->result->shortLabel(); @endphp
                        <td style="width: 37%;">{{ $c->label }}@if ($c->critical) <span class="xs semi" style="color: #B91C1E;">· crítico</span>@endif</td>
                        <td class="res" style="border-right: {{ $loop->first ? '6mm solid #fff' : '0' }};">
                            <span class="dot" style="background: {{ $c->result->hex() }};"></span>
                            <span class="xs" style="color: {{ $c->result->isFinding() ? $c->result->hex() : '#4F5661' }};">{{ $label }}</span>
                        </td>
                    @endforeach
                    @if ($pair->count() === 1) <td></td><td></td> @endif
                </tr>
            @endforeach
        </table>
    </div>
@endforeach

{{-- ============ FOTOS GENERALES ============ --}}
@php $general = $report->generalPhotos()->map(fn ($m) => RevisionReport::dataUri($m))->filter()->values(); @endphp
@if ($general->count() > 1)
    <div class="page-break"></div>
    <p class="section-title">Registro fotográfico <span class="count">· {{ $general->count() }}</span></p>
    <table>
        @foreach ($general->chunk(3) as $fila)
            <tr>
                @foreach ($fila as $uri)
                    <td style="width: 33.33%; padding: 0 {{ $loop->last ? 0 : '2mm' }} 2mm 0;"><img src="{{ $uri }}" class="photo" alt=""></td>
                @endforeach
                @for ($i = $fila->count(); $i < 3; $i++) <td style="width: 33.33%;"></td> @endfor
            </tr>
        @endforeach
    </table>
@endif

{{-- ============ ALCANCE ============ --}}
<div class="block avoid" style="border-top: 1px solid #D9DEE6; padding-top: 4mm;">
    <p class="semi">Alcance de esta revisión</p>
    <p class="small muted" style="margin-top: 1.5mm; line-height: 1.5;">
        Es una inspección visual, funcional y con instrumentos (medidor de espesor de pintura, escáner OBD y multímetro), realizada sin desarmar
        componentes, en la fecha y lugar indicados. Describe el estado del vehículo en ese momento y no constituye una garantía sobre su
        funcionamiento futuro. Fallas intermitentes, internas del motor o de la caja, o que no se manifiesten durante la prueba pueden no ser
        detectables. Los antecedentes legales se verifican con los documentos presentados; recomendamos confirmar el certificado de anotaciones
        vigentes en el Registro Civil el mismo día de la compra.
    </p>
    @if ($r->inspector_name)
        <table style="margin-top: 10mm; width: 60mm;">
            <tr><td style="border-top: 1px solid #101620; padding-top: 1.5mm;">
                <p class="semi">{{ $r->inspector_name }}</p>
                <p class="xs muted">Inspector · Pluss Autos</p>
            </td></tr>
        </table>
    @endif
    @unless ($report->anonymous)
        <p class="xs muted" style="margin-top: 5mm;">Versión en línea con fotos ampliables: {{ $r->publicUrl() }}</p>
    @endunless
</div>

</body>
</html>

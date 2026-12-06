@php
    $botones = [
        'correcto' => ['Correcto', 'heroicon-m-check', 'bg-success-600 text-white ring-success-600'],
        'observacion' => ['Observación', 'heroicon-m-exclamation-triangle', 'bg-warning-400 text-gray-950 ring-warning-400'],
        'incorrecto' => ['Incorrecto', 'heroicon-m-x-mark', 'bg-danger-600 text-white ring-danger-600'],
        'na' => ['No aplica', 'heroicon-m-minus', 'bg-gray-600 text-white ring-gray-600'],
    ];
@endphp

@if (($r['pendiente'] ?? 0) > 0)
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3 rounded-xl bg-primary-50 px-4 py-3 ring-1 ring-primary-600/10 dark:bg-primary-500/10">
        <p class="text-sm text-primary-900 dark:text-primary-200">
            Marca solo lo que tenga novedades y deja el resto como correcto de una vez.
        </p>
        <button type="button"
                wire:click="marcarPendientesComoCorrectos('{{ $paso }}')"
                wire:confirm="¿Marcar los {{ $r['pendiente'] }} puntos pendientes de esta sección como correctos?"
                class="shrink-0 rounded-lg bg-white px-3 py-2 text-sm font-semibold text-primary-700 ring-1 ring-primary-600/20 dark:bg-white/10 dark:text-primary-300">
            Pendientes → correctos ({{ $r['pendiente'] }})
        </button>
    </div>
@endif

<ul class="space-y-3">
    @foreach ($checks as $check)
        @php
            $tieneFotos = $check->media->isNotEmpty();
            $abierto = $check->result->isFinding() || filled($check->note) || $tieneFotos;
        @endphp
        {{-- La clave incluye el resultado: si cambia desde el servidor (marcado
             masivo), el bloque se vuelve a crear con el estado correcto. --}}
        <li wire:key="check-{{ $check->id }}-{{ $check->result->value }}"
            x-data="{ r: @js($check->result->value), extra: @js($abierto) }"
            class="rounded-xl bg-white p-3 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10"
            :class="{
                'ring-2 !ring-danger-500/60': r === 'incorrecto',
                'ring-2 !ring-warning-400/70': r === 'observacion',
            }">
            <div class="flex items-start justify-between gap-3">
                <p class="pt-0.5 font-medium text-gray-950 dark:text-white">
                    {{ $check->label }}
                    @if ($check->critical)
                        <span class="ml-1 inline-block rounded bg-danger-50 px-1.5 py-0.5 align-middle text-[10px] font-semibold uppercase tracking-wide text-danger-700 ring-1 ring-danger-600/20 dark:bg-danger-500/10 dark:text-danger-300">Crítico</span>
                    @endif
                </p>
                <button type="button" x-show="!extra && (r === 'correcto' || r === 'na' || r === 'pendiente')" @click="extra = true"
                        class="shrink-0 text-xs font-medium text-gray-500 underline underline-offset-2">
                    Nota o foto
                </button>
            </div>

            <div class="mt-3 grid grid-cols-4 gap-1.5">
                @foreach ($botones as $valor => [$texto, $icono, $activo])
                    <button type="button"
                            @click="r = (r === '{{ $valor }}' ? 'pendiente' : '{{ $valor }}'); if (r === 'observacion' || r === 'incorrecto') extra = true; $wire.marcar({{ $check->id }}, '{{ $valor }}')"
                            :class="r === '{{ $valor }}' ? '{{ $activo }}' : 'bg-white text-gray-600 ring-gray-950/10 dark:bg-white/5 dark:text-gray-300 dark:ring-white/10'"
                            :aria-pressed="r === '{{ $valor }}'"
                            class="flex min-h-14 flex-col items-center justify-center gap-0.5 rounded-lg px-1 py-2 text-[11px] font-semibold leading-tight ring-1 transition active:scale-95 sm:text-xs">
                        <x-filament::icon :icon="$icono" class="size-5" />
                        {{ $texto }}
                    </button>
                @endforeach
            </div>

            <div x-show="extra || r === 'observacion' || r === 'incorrecto'" x-cloak class="mt-3 space-y-3">
                <textarea wire:model.blur="notas.{{ $check->id }}" rows="2"
                          placeholder="Qué encontraste: dónde, cuánto, cómo. Ej.: raya de 8 cm en puerta trasera derecha."
                          class="block w-full rounded-lg border-0 bg-white px-3 py-2 text-base text-gray-950 shadow-sm ring-1 ring-gray-950/10 placeholder:text-gray-400 focus:ring-2 focus:ring-primary-600 sm:text-sm dark:bg-white/5 dark:text-white dark:ring-white/20"></textarea>

                @include('filament.revisions.partials.fotos', ['medios' => $check->media, 'checkId' => $check->id])
            </div>
        </li>
    @endforeach
</ul>

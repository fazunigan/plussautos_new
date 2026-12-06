@php
    $op = $this->opciones();
    $tally = $revision->tally();
    $hallazgos = $revision->findings();
    $totalReparaciones = collect($reparaciones)->sum(fn ($r) => is_numeric($r['cost'] ?? null) ? (int) $r['cost'] : 0);
    $colores = [
        'recomendable' => 'peer-checked:bg-success-50 peer-checked:ring-success-600 dark:peer-checked:bg-success-500/10',
        'con_reparaciones' => 'peer-checked:bg-warning-50 peer-checked:ring-warning-500 dark:peer-checked:bg-warning-500/10',
        'no_recomendable' => 'peer-checked:bg-danger-50 peer-checked:ring-danger-600 dark:peer-checked:bg-danger-500/10',
    ];
    $puntos = ['recomendable' => 'bg-success-600', 'con_reparaciones' => 'bg-warning-400', 'no_recomendable' => 'bg-danger-600'];
    $input = 'block w-full rounded-lg border-0 bg-white px-3 py-2.5 text-base text-gray-950 shadow-sm ring-1 ring-gray-950/10 placeholder:text-gray-400 focus:ring-2 focus:ring-primary-600 sm:text-sm dark:bg-white/5 dark:text-white dark:ring-white/20';
@endphp

<div class="space-y-6">
    {{-- Lo que salió en la pauta --}}
    <section class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
        <dl class="grid grid-cols-4 gap-2 text-center">
            @foreach ([
                ['Correctos', $tally['correcto'], 'text-success-600'],
                ['Observ.', $tally['observacion'], 'text-warning-600'],
                ['Fallas', $tally['incorrecto'], 'text-danger-600'],
                ['Pendientes', $tally['pendiente'], 'text-gray-500'],
            ] as [$label, $n, $color])
                <div class="rounded-lg bg-gray-50 py-2 dark:bg-white/5">
                    <dd class="text-2xl font-bold tabular-nums {{ $color }}">{{ $n }}</dd>
                    <dt class="text-xs text-gray-600 dark:text-gray-400">{{ $label }}</dt>
                </div>
            @endforeach
        </dl>

        @if ($tally['pendiente'] > 0)
            <p class="mt-3 text-sm text-warning-700 dark:text-warning-400">
                Quedan {{ $tally['pendiente'] }} puntos sin marcar. En el informe aparecerán como "no revisado".
            </p>
        @endif

        @if ($hallazgos->isNotEmpty())
            <ul class="mt-4 divide-y divide-gray-950/5 dark:divide-white/10">
                @foreach ($hallazgos as $h)
                    <li class="flex items-start gap-3 py-2">
                        <span @class(['mt-1.5 size-2 shrink-0 rounded-full', 'bg-danger-600' => $h->result === \App\Enums\CheckResult::Incorrecto, 'bg-warning-400' => $h->result !== \App\Enums\CheckResult::Incorrecto])></span>
                        <button type="button" wire:click="irA('{{ $h->section }}')" class="text-left text-sm">
                            <span class="font-medium text-gray-950 dark:text-white">{{ $h->label }}</span>
                            <span class="text-gray-500">· {{ $h->sectionLabel() }}</span>
                            @if ($h->note)
                                <span class="block text-gray-600 dark:text-gray-400">{{ $h->note }}</span>
                            @endif
                        </button>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

    {{-- Recomendación --}}
    <section>
        <h3 class="font-semibold text-gray-950 dark:text-white">Recomendación</h3>
        <div class="mt-3 grid gap-2 md:grid-cols-3">
            @foreach ($op['verdict'] as $v)
                <label class="block cursor-pointer">
                    <input type="radio" wire:model.live="cierre.verdict" value="{{ $v->value }}" class="peer sr-only">
                    <span class="block h-full rounded-xl bg-white p-4 ring-1 ring-gray-950/10 transition peer-checked:ring-2 dark:bg-gray-900 dark:ring-white/10 {{ $colores[$v->value] }}">
                        <span class="flex items-center gap-2 font-semibold text-gray-950 dark:text-white">
                            <span class="size-2.5 rounded-full {{ $puntos[$v->value] }}"></span>{{ $v->getLabel() }}
                        </span>
                        <span class="mt-1 block text-sm text-gray-600 dark:text-gray-400">{{ $v->getDescription() }}</span>
                    </span>
                </label>
            @endforeach
        </div>
        @error('cierre.verdict')
            <p class="mt-2 text-sm text-danger-600">{{ $message }}</p>
        @enderror
    </section>

    {{-- Conclusión --}}
    <section class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h3 class="font-semibold text-gray-950 dark:text-white">Conclusión</h3>
            <button type="button" wire:click="redactarConclusion"
                    @if (filled($cierre['summary'] ?? null)) wire:confirm="Se reemplazará el texto actual por un borrador nuevo. ¿Continuar?" @endif
                    class="inline-flex items-center gap-1.5 rounded-lg bg-white px-3 py-1.5 text-sm font-semibold text-primary-700 ring-1 ring-primary-600/20 dark:bg-white/5 dark:text-primary-300">
                <x-filament::icon icon="heroicon-m-sparkles" class="size-4" /> Redactar borrador
            </button>
        </div>
        <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">Lo primero que lee el cliente. El borrador se arma con lo marcado; revísalo y agrega tu criterio.</p>
        <textarea wire:model.blur="cierre.summary" rows="8" class="{{ $input }} mt-3"></textarea>
    </section>

    {{-- Reparaciones --}}
    <section class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h3 class="font-semibold text-gray-950 dark:text-white">Reparaciones estimadas</h3>
            @if ($tally['incorrecto'] > 0)
                <button type="button" wire:click="sugerirReparaciones"
                        class="text-sm font-semibold text-primary-700 underline underline-offset-2 dark:text-primary-300">
                    Traer las fallas
                </button>
            @endif
        </div>
        <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">Con un costo aproximado. Es lo que el cliente usa para negociar el precio.</p>

        <div class="mt-4 space-y-4">
            @foreach ($reparaciones as $i => $rep)
                <div wire:key="rep-{{ $i }}" class="grid grid-cols-[1fr_auto] gap-2 border-b border-gray-950/5 pb-4 dark:border-white/10">
                    <input type="text" wire:model.blur="reparaciones.{{ $i }}.description" placeholder="Qué hay que reparar" class="{{ $input }} col-span-2">
                    <div class="grid grid-cols-2 gap-2">
                        <select wire:model.blur="reparaciones.{{ $i }}.priority" class="{{ $input }}">
                            @foreach ($op['priority'] as $p)
                                <option value="{{ $p->value }}">{{ $p->getLabel() }}</option>
                            @endforeach
                        </select>
                        <span class="relative block">
                            <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-sm text-gray-500">$</span>
                            <input type="number" inputmode="numeric" min="0" step="1000" wire:model.blur="reparaciones.{{ $i }}.cost" placeholder="Costo" class="{{ $input }} pl-7 tabular-nums">
                        </span>
                    </div>
                    <button type="button" wire:click="quitarReparacion({{ $i }})" title="Quitar"
                            class="self-center rounded-lg p-2 text-gray-500 hover:bg-gray-100 hover:text-danger-600 dark:hover:bg-white/5">
                        <x-filament::icon icon="heroicon-m-trash" class="size-5" />
                    </button>
                </div>
            @endforeach
        </div>

        <div class="mt-4 flex flex-wrap items-center justify-between gap-3">
            <button type="button" wire:click="agregarReparacion"
                    class="inline-flex items-center gap-1.5 rounded-lg bg-white px-3 py-2 text-sm font-semibold text-gray-700 ring-1 ring-gray-950/10 dark:bg-white/5 dark:text-gray-200 dark:ring-white/10">
                <x-filament::icon icon="heroicon-m-plus" class="size-4" /> Agregar reparación
            </button>
            @if ($totalReparaciones > 0)
                <p class="text-sm text-gray-600 dark:text-gray-400">Total estimado
                    <span class="ml-1 font-semibold tabular-nums text-gray-950 dark:text-white">${{ number_format($totalReparaciones, 0, ',', '.') }}</span>
                </p>
            @endif
        </div>
    </section>

    {{-- Publicación --}}
    <section class="space-y-4 rounded-xl bg-white p-4 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
        <h3 class="font-semibold text-gray-950 dark:text-white">Publicación</h3>
        <label class="block">
            <span class="text-sm font-medium text-gray-700 dark:text-gray-300">Auto de nuestro stock</span>
            <select wire:model.live="cierre.vehicle_id" class="{{ $input }} mt-1">
                <option value="">No es un auto del stock</option>
                @foreach ($this->vehiculosDelStock() as $id => $titulo)
                    <option value="{{ $id }}">{{ $titulo }}</option>
                @endforeach
            </select>
            <span class="mt-1 block text-xs text-gray-500">Si lo es, la ficha del auto en el sitio enlaza este informe.</span>
        </label>
        <label class="flex items-start gap-3">
            <input type="checkbox" wire:model.live="cierre.is_sample" class="mt-0.5 size-5 rounded border-gray-300 text-primary-600 focus:ring-primary-600">
            <span>
                <span class="block text-sm font-medium text-gray-950 dark:text-white">Usar como informe de ejemplo</span>
                <span class="block text-xs text-gray-500">Se muestra en la página de revisión precompra del sitio, sin los datos del cliente. Pide permiso antes.</span>
            </span>
        </label>
    </section>

    {{-- Cerrar y entregar --}}
    @if ($revision->isCompleted())
        <section class="rounded-xl bg-success-50 p-4 ring-1 ring-success-600/20 dark:bg-success-500/10">
            <p class="font-semibold text-success-800 dark:text-success-300">Revisión cerrada el {{ $revision->completed_at?->format('d/m/Y \a \l\a\s H:i') }}</p>
            <div class="mt-3 flex flex-wrap gap-2" x-data="{ copiado: false }">
                @if ($revision->whatsappUrl())
                    <a href="{{ $revision->whatsappUrl() }}" target="_blank" rel="noopener"
                       class="inline-flex items-center gap-1.5 rounded-lg bg-success-600 px-4 py-2.5 text-sm font-semibold text-white">
                        <x-filament::icon icon="heroicon-m-chat-bubble-left-right" class="size-4" /> Enviar por WhatsApp
                    </a>
                @endif
                <a href="{{ $revision->pdfUrl() }}" target="_blank"
                   class="inline-flex items-center gap-1.5 rounded-lg bg-white px-4 py-2.5 text-sm font-semibold text-gray-700 ring-1 ring-gray-950/10 dark:bg-white/5 dark:text-gray-200">
                    <x-filament::icon icon="heroicon-m-arrow-down-tray" class="size-4" /> PDF
                </a>
                <a href="{{ $revision->publicUrl() }}" target="_blank"
                   class="inline-flex items-center gap-1.5 rounded-lg bg-white px-4 py-2.5 text-sm font-semibold text-gray-700 ring-1 ring-gray-950/10 dark:bg-white/5 dark:text-gray-200">
                    <x-filament::icon icon="heroicon-m-document-text" class="size-4" /> Ver informe
                </a>
                <button type="button" @click="navigator.clipboard.writeText(@js($revision->publicUrl())); copiado = true; setTimeout(() => copiado = false, 2000)"
                        class="inline-flex items-center gap-1.5 rounded-lg bg-white px-4 py-2.5 text-sm font-semibold text-gray-700 ring-1 ring-gray-950/10 dark:bg-white/5 dark:text-gray-200">
                    <x-filament::icon icon="heroicon-m-link" class="size-4" />
                    <span x-text="copiado ? 'Copiado' : 'Copiar enlace'"></span>
                </button>
                <button type="button" wire:click="reabrir" wire:confirm="La revisión vuelve a quedar en curso. ¿Continuar?"
                        class="ml-auto text-sm font-medium text-gray-600 underline underline-offset-2 dark:text-gray-400">
                    Reabrir
                </button>
            </div>
        </section>
    @else
        <button type="button" wire:click="finalizar"
                @if ($tally['pendiente'] > 0) wire:confirm="Quedan {{ $tally['pendiente'] }} puntos sin marcar. ¿Cerrar la revisión igual?" @endif
                class="w-full rounded-xl bg-primary-600 px-4 py-4 text-base font-semibold text-white shadow-sm hover:bg-primary-500">
            Cerrar revisión y generar informe
        </button>
    @endif
</div>

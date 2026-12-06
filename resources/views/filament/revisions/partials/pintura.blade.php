@php
    $niveles = [
        'original' => ['Original', 'bg-success-50 text-success-700 ring-success-600/20 dark:bg-success-500/10 dark:text-success-300'],
        'repintado' => ['Repintado', 'bg-warning-50 text-warning-700 ring-warning-600/20 dark:bg-warning-500/10 dark:text-warning-300'],
        'masilla' => ['Masilla', 'bg-danger-50 text-danger-700 ring-danger-600/20 dark:bg-danger-500/10 dark:text-danger-300'],
    ];
@endphp
<section class="mt-6 rounded-xl bg-white p-4 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
    <h3 class="font-semibold text-gray-950 dark:text-white">Espesor de pintura</h3>
    <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
        En micrones (µm), una lectura por panel al centro. Hasta 160 es pintura de fábrica, hasta 300 repintado y sobre 300 casi siempre hay masilla.
    </p>
    <div class="mt-4 grid grid-cols-2 gap-3 md:grid-cols-3">
        @foreach (\App\Support\RevisionChecklist::paintPanels() as $panel => $label)
            @php $nivel = \App\Models\Revision::paintLevel(is_numeric($pintura[$panel] ?? null) ? (int) $pintura[$panel] : null); @endphp
            <label class="block">
                <span class="flex items-center justify-between gap-2 text-sm font-medium text-gray-700 dark:text-gray-300">
                    {{ $label }}
                    @if ($nivel)
                        <span class="rounded-full px-2 py-0.5 text-[11px] font-semibold ring-1 {{ $niveles[$nivel][1] }}">{{ $niveles[$nivel][0] }}</span>
                    @endif
                </span>
                <span class="relative mt-1 block">
                    <input type="number" inputmode="numeric" min="0" max="5000" wire:model.blur="pintura.{{ $panel }}"
                           class="block w-full rounded-lg border-0 bg-white px-3 py-2.5 pr-10 text-base tabular-nums text-gray-950 shadow-sm ring-1 ring-gray-950/10 focus:ring-2 focus:ring-primary-600 sm:text-sm dark:bg-white/5 dark:text-white dark:ring-white/20">
                    <span class="pointer-events-none absolute inset-y-0 right-3 flex items-center text-sm text-gray-500">µm</span>
                </span>
            </label>
        @endforeach
    </div>
</section>

<section class="mt-6 rounded-xl bg-white p-4 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
    <h3 class="font-semibold text-gray-950 dark:text-white">Medición por neumático</h3>
    <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
        Profundidad del dibujo en mm (mínimo legal 1,6) y DOT: los cuatro dígitos de semana y año, por ejemplo 2321.
    </p>
    <div class="mt-4 space-y-4">
        @foreach (\App\Support\RevisionChecklist::tirePositions() as $pos => $label)
            @php
                $mm = is_numeric($neumaticos[$pos]['depth'] ?? null) ? (float) $neumaticos[$pos]['depth'] : null;
                $nivel = \App\Models\Revision::tireLevel($mm);
                $edad = \App\Models\Revision::tireAgeYears($neumaticos[$pos]['dot'] ?? null);
            @endphp
            <div class="border-b border-gray-950/5 pb-4 last:border-0 last:pb-0 dark:border-white/10">
                <p class="flex flex-wrap items-center gap-2 text-sm font-semibold text-gray-950 dark:text-white">
                    {{ $label }}
                    @if ($nivel === 'bien')
                        <span class="rounded-full bg-success-50 px-2 py-0.5 text-[11px] text-success-700 ring-1 ring-success-600/20">Buen dibujo</span>
                    @elseif ($nivel === 'desgastado')
                        <span class="rounded-full bg-warning-50 px-2 py-0.5 text-[11px] text-warning-700 ring-1 ring-warning-600/20">Desgastado</span>
                    @elseif ($nivel === 'bajo-minimo')
                        <span class="rounded-full bg-danger-50 px-2 py-0.5 text-[11px] text-danger-700 ring-1 ring-danger-600/20">Bajo el mínimo legal</span>
                    @endif
                    @if ($edad !== null && $edad >= 6)
                        <span class="rounded-full bg-warning-50 px-2 py-0.5 text-[11px] text-warning-700 ring-1 ring-warning-600/20">{{ $edad }} años</span>
                    @endif
                </p>
                <div class="mt-2 grid grid-cols-3 gap-2">
                    @include('filament.revisions.partials.campo', ['label' => 'Dibujo', 'modelo' => "neumaticos.{$pos}.depth", 'tipo' => 'text', 'sufijo' => 'mm', 'atributos' => 'inputmode="decimal"'])
                    @include('filament.revisions.partials.campo', ['label' => 'DOT', 'modelo' => "neumaticos.{$pos}.dot", 'atributos' => 'inputmode="numeric" maxlength="4" placeholder="2321"'])
                    @include('filament.revisions.partials.campo', ['label' => 'Marca', 'modelo' => "neumaticos.{$pos}.brand"])
                </div>
            </div>
        @endforeach
    </div>
</section>

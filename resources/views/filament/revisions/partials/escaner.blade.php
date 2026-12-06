<div class="space-y-4">
    <label class="flex items-center gap-3 rounded-xl bg-white p-4 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
        <input type="checkbox" wire:model.live="medidas.obd_scanned"
               class="size-5 rounded border-gray-300 text-primary-600 focus:ring-primary-600">
        <span>
            <span class="block font-medium text-gray-950 dark:text-white">Se conectó el escáner OBD</span>
            <span class="block text-sm text-gray-600 dark:text-gray-400">Si no tiene códigos, deja la lista vacía: el informe dirá "sin códigos de falla".</span>
        </span>
    </label>

    @if ($medidas['obd_scanned'] ?? false)
        <section class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
            <h3 class="font-semibold text-gray-950 dark:text-white">Códigos de falla</h3>
            <div class="mt-4 space-y-3">
                @foreach ($codigos as $i => $codigo)
                    <div wire:key="codigo-{{ $i }}" class="flex items-end gap-2">
                        @include('filament.revisions.partials.campo', ['label' => 'Código', 'modelo' => "codigos.{$i}.code", 'ancho' => 'w-28 shrink-0', 'atributos' => 'autocapitalize="characters" placeholder="P0420" style="text-transform:uppercase"'])
                        @include('filament.revisions.partials.campo', ['label' => 'Descripción', 'modelo' => "codigos.{$i}.description", 'ancho' => 'flex-1', 'atributos' => 'placeholder="Eficiencia del catalizador bajo el umbral"'])
                        <button type="button" wire:click="quitarCodigo({{ $i }})" title="Quitar"
                                class="mb-1 rounded-lg p-2 text-gray-500 hover:bg-gray-100 hover:text-danger-600 dark:hover:bg-white/5">
                            <x-filament::icon icon="heroicon-m-trash" class="size-5" />
                        </button>
                    </div>
                @endforeach
            </div>
            <button type="button" wire:click="agregarCodigo"
                    class="mt-4 inline-flex items-center gap-1.5 rounded-lg bg-white px-3 py-2 text-sm font-semibold text-gray-700 ring-1 ring-gray-950/10 dark:bg-white/5 dark:text-gray-200 dark:ring-white/10">
                <x-filament::icon icon="heroicon-m-plus" class="size-4" /> Agregar código
            </button>
        </section>
    @endif
</div>

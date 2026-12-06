<section class="mt-6 rounded-xl bg-white p-4 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
    <h3 class="font-semibold text-gray-950 dark:text-white">Batería y carga</h3>
    <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">Con el multímetro: en reposo debería marcar 12,4 V o más; con el motor en marcha, entre 13,5 y 14,8 V.</p>
    <div class="mt-4 grid grid-cols-2 gap-4">
        @include('filament.revisions.partials.campo', ['label' => 'En reposo', 'modelo' => 'medidas.battery_voltage', 'sufijo' => 'V', 'atributos' => 'inputmode="decimal" placeholder="12,6"'])
        @include('filament.revisions.partials.campo', ['label' => 'Motor en marcha', 'modelo' => 'medidas.charging_voltage', 'sufijo' => 'V', 'atributos' => 'inputmode="decimal" placeholder="14,1"'])
    </div>
</section>

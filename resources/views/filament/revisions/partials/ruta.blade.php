<section class="mb-4 rounded-xl bg-white p-4 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
    <h3 class="font-semibold text-gray-950 dark:text-white">Recorrido</h3>
    <div class="mt-4 grid grid-cols-2 gap-4 md:grid-cols-3">
        @include('filament.revisions.partials.campo', ['label' => 'Distancia', 'modelo' => 'medidas.road_test_km', 'tipo' => 'number', 'sufijo' => 'km', 'atributos' => 'inputmode="numeric"'])
        @include('filament.revisions.partials.campo', ['label' => 'Velocidad máxima', 'modelo' => 'medidas.road_test_max_speed', 'tipo' => 'number', 'sufijo' => 'km/h', 'atributos' => 'inputmode="numeric"'])
        @include('filament.revisions.partials.campo', ['label' => 'Marcha máxima', 'modelo' => 'medidas.road_test_max_gear', 'atributos' => 'placeholder="Cuarta"'])
        @include('filament.revisions.partials.campo', ['label' => 'Tipo de vía', 'modelo' => 'medidas.road_test_route', 'atributos' => 'placeholder="Calle y autopista"'])
        @include('filament.revisions.partials.campo', ['label' => 'Superficie', 'modelo' => 'medidas.road_test_surface', 'atributos' => 'placeholder="Asfalto"'])
    </div>
</section>

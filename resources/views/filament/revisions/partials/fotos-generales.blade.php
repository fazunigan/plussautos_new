<div class="space-y-4">
    <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
        <p class="text-sm text-gray-600 dark:text-gray-400">
            Las fotos de los hallazgos van en cada punto. Aquí, el recorrido general. La primera es la portada del informe.
        </p>
        <ul class="mt-3 flex flex-wrap gap-1.5">
            @foreach (['Frontal ¾', 'Trasera ¾', 'Lateral izquierdo', 'Lateral derecho', 'Tablero encendido', 'Odómetro', 'Motor', 'Interior delantero', 'Interior trasero', 'Maleta', 'Placa VIN', 'Padrón'] as $toma)
                <li class="rounded-full bg-gray-100 px-2.5 py-1 text-xs text-gray-700 dark:bg-white/5 dark:text-gray-300">{{ $toma }}</li>
            @endforeach
        </ul>
    </div>

    @include('filament.revisions.partials.fotos', ['medios' => $this->fotosGenerales(), 'checkId' => null, 'portada' => true])
</div>

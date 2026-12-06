@php $op = $this->opciones(); @endphp
<div class="space-y-6">
    <section class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
        <h3 class="font-semibold text-gray-950 dark:text-white">El auto</h3>
        <div class="mt-4 grid grid-cols-2 gap-4 md:grid-cols-3">
            @include('filament.revisions.partials.campo', ['label' => 'Marca', 'modelo' => 'datos.brand'])
            @include('filament.revisions.partials.campo', ['label' => 'Modelo', 'modelo' => 'datos.model'])
            @include('filament.revisions.partials.campo', ['label' => 'Versión', 'modelo' => 'datos.version'])
            @include('filament.revisions.partials.campo', ['label' => 'Año', 'modelo' => 'datos.year', 'tipo' => 'number', 'atributos' => 'inputmode="numeric"'])
            @include('filament.revisions.partials.campo', ['label' => 'Patente', 'modelo' => 'datos.plate', 'atributos' => 'autocapitalize="characters" style="text-transform:uppercase"'])
            @include('filament.revisions.partials.campo', ['label' => 'Kilometraje', 'modelo' => 'datos.mileage_km', 'tipo' => 'number', 'sufijo' => 'km', 'atributos' => 'inputmode="numeric"'])
            @include('filament.revisions.partials.campo', ['label' => 'Color', 'modelo' => 'datos.color'])
            @include('filament.revisions.partials.campo', ['label' => 'Motor', 'modelo' => 'datos.engine', 'atributos' => 'placeholder="2.0 bencina"'])
            @include('filament.revisions.partials.campo', ['label' => 'Combustible', 'modelo' => 'datos.fuel', 'tipo' => 'select', 'opciones' => $op['fuel']])
            @include('filament.revisions.partials.campo', ['label' => 'Transmisión', 'modelo' => 'datos.transmission', 'tipo' => 'select', 'opciones' => $op['transmission']])
            @include('filament.revisions.partials.campo', ['label' => 'Llaves', 'modelo' => 'datos.keys_count', 'tipo' => 'number', 'atributos' => 'inputmode="numeric" min="0" max="9"'])
            @include('filament.revisions.partials.campo', ['label' => 'VIN', 'modelo' => 'datos.vin', 'ancho' => 'col-span-2 md:col-span-1', 'atributos' => 'autocapitalize="characters" style="text-transform:uppercase"', 'ayuda' => 'Del parabrisas o del pilar de la puerta.'])
        </div>
    </section>

    <section class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
        <h3 class="font-semibold text-gray-950 dark:text-white">Cliente</h3>
        <div class="mt-4 grid gap-4 md:grid-cols-2">
            @include('filament.revisions.partials.campo', ['label' => 'Nombre', 'modelo' => 'datos.client_name'])
            @include('filament.revisions.partials.campo', ['label' => 'RUT', 'modelo' => 'datos.client_rut'])
            @include('filament.revisions.partials.campo', ['label' => 'Teléfono', 'modelo' => 'datos.client_phone', 'tipo' => 'tel'])
            @include('filament.revisions.partials.campo', ['label' => 'Correo', 'modelo' => 'datos.client_email', 'tipo' => 'email'])
        </div>
    </section>

    <section class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
        <h3 class="font-semibold text-gray-950 dark:text-white">Visita</h3>
        <div class="mt-4 grid gap-4 md:grid-cols-3">
            @include('filament.revisions.partials.campo', ['label' => 'Fecha y hora', 'modelo' => 'datos.inspected_at', 'tipo' => 'datetime-local'])
            @include('filament.revisions.partials.campo', ['label' => 'Lugar', 'modelo' => 'datos.location', 'atributos' => 'placeholder="Comuna o dirección"'])
            @include('filament.revisions.partials.campo', ['label' => 'Inspector', 'modelo' => 'datos.inspector_name'])
        </div>
    </section>
</div>

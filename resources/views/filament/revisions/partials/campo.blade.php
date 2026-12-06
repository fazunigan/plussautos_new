{{--
    Campo del asistente. Se guarda al salir del campo (blur), no en cada tecla:
    en el celular cada petición cuesta y el valor a medio escribir no sirve.
--}}
@php
    $tipo ??= 'text';
    $ancho ??= '';
    $sufijo ??= null;
    $ayuda ??= null;
    $atributos ??= '';
@endphp
<label class="block {{ $ancho }}">
    <span class="text-sm font-medium text-gray-700 dark:text-gray-300">{{ $label }}</span>
    <span class="relative mt-1 block">
        @if ($tipo === 'select')
            <select wire:model.blur="{{ $modelo }}"
                    class="block w-full rounded-lg border-0 bg-white px-3 py-2.5 text-base text-gray-950 shadow-sm ring-1 ring-gray-950/10 focus:ring-2 focus:ring-primary-600 sm:text-sm dark:bg-white/5 dark:text-white dark:ring-white/20">
                <option value="">—</option>
                @foreach ($opciones as $valor => $texto)
                    <option value="{{ $valor }}">{{ $texto }}</option>
                @endforeach
            </select>
        @else
            <input type="{{ $tipo }}" wire:model.blur="{{ $modelo }}" {!! $atributos !!}
                   class="block w-full rounded-lg border-0 bg-white px-3 py-2.5 text-base text-gray-950 shadow-sm ring-1 ring-gray-950/10 placeholder:text-gray-400 focus:ring-2 focus:ring-primary-600 sm:text-sm dark:bg-white/5 dark:text-white dark:ring-white/20 {{ $sufijo ? 'pr-12' : '' }}">
            @if ($sufijo)
                <span class="pointer-events-none absolute inset-y-0 right-3 flex items-center text-sm text-gray-500">{{ $sufijo }}</span>
            @endif
        @endif
    </span>
    @if ($ayuda)
        <span class="mt-1 block text-xs text-gray-500">{{ $ayuda }}</span>
    @endif
    @error($modelo)
        <span class="mt-1 block text-sm text-danger-600">{{ $message }}</span>
    @enderror
</label>

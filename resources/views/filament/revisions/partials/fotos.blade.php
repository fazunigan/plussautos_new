{{--
    Fotos de un punto (checkId) o generales (checkId null).

    Las que se están subiendo se muestran al instante desde el propio celular,
    con un indicador encima; la cola global las sube en segundo plano.
--}}
@php $clave = $checkId ?? 'general'; @endphp
<div x-data="{ pend: plussFotos.pendientesDe(@js($clave)) }"
     @fotos-cola.window="pend = plussFotos.pendientesDe(@js($clave))">
    <div class="grid grid-cols-3 gap-2 sm:grid-cols-4">
        @foreach ($medios as $media)
            <figure wire:key="media-{{ $media->id }}" class="relative aspect-[4/3] overflow-hidden rounded-lg bg-gray-100 dark:bg-white/5">
                <img src="{{ $media->hasGeneratedConversion('thumb') ? $media->getUrl('thumb') : $media->getUrl() }}"
                     alt="" loading="lazy" class="size-full object-cover">
                @if (($portada ?? false) && $loop->first)
                    <span class="absolute left-1.5 top-1.5 rounded bg-primary-600 px-1.5 py-0.5 text-[10px] font-semibold text-white">Portada</span>
                @endif
                <div class="absolute right-1 top-1 flex gap-1">
                    @if (($portada ?? false) && ! $loop->first)
                        <button type="button" wire:click="usarComoPortada({{ $media->id }})" title="Usar como portada"
                                class="rounded-full bg-gray-950/70 p-1.5 text-white">
                            <x-filament::icon icon="heroicon-m-star" class="size-3.5" />
                        </button>
                    @endif
                    <button type="button" wire:click="borrarFoto({{ $media->id }})" wire:confirm="¿Borrar esta foto?" title="Borrar"
                            class="rounded-full bg-gray-950/70 p-1.5 text-white">
                        <x-filament::icon icon="heroicon-m-trash" class="size-3.5" />
                    </button>
                </div>
            </figure>
        @endforeach

        <template x-for="p in pend" :key="p.id">
            <figure class="relative aspect-[4/3] overflow-hidden rounded-lg bg-gray-100 dark:bg-white/5">
                <img :src="p.url" alt="" class="size-full object-cover opacity-60">
                <span class="absolute inset-0 flex items-center justify-center">
                    <x-filament::loading-indicator class="size-6 text-white drop-shadow" />
                </span>
            </figure>
        </template>

        <label class="flex aspect-[4/3] cursor-pointer flex-col items-center justify-center gap-1 rounded-lg border-2 border-dashed border-gray-300 text-xs font-medium text-gray-600 hover:border-primary-500 hover:text-primary-600 dark:border-white/20 dark:text-gray-400">
            <input type="file" accept="image/*" multiple class="sr-only"
                   @change="plussFotos.encolar([...$event.target.files], {{ $checkId ?? 'null' }}); $event.target.value = ''">
            <x-filament::icon icon="heroicon-o-camera" class="size-6" />
            <span>Agregar foto</span>
        </label>
    </div>
</div>

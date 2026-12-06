<x-filament-panels::page>
    @assets
        <script>
            /*
             * Cola de fotos de la revisión.
             *
             * La foto aparece al instante como miniatura y se sube en segundo
             * plano, de a una: el inspector sigue marcando puntos o cambia de
             * paso sin esperar. Antes de subirla se reduce en el navegador (una
             * foto de celular pesa 3 a 5 MB; a 1600 px queda en 250 a 400 KB).
             * Si se cae la señal, reintenta sola.
             */
            window.plussFotos = window.plussFotos || {
                wire: null,
                cola: [],
                activo: false,
                error: null,
                siguienteId: 1,

                async reducir(file, max = 1600, calidad = 0.82) {
                    if (!file.type.startsWith('image/')) return file;
                    let bmp;
                    try {
                        bmp = await createImageBitmap(file, { imageOrientation: 'from-image' });
                    } catch (e) {
                        return file;
                    }
                    const escala = Math.min(1, max / Math.max(bmp.width, bmp.height));
                    const lienzo = document.createElement('canvas');
                    lienzo.width = Math.round(bmp.width * escala);
                    lienzo.height = Math.round(bmp.height * escala);
                    lienzo.getContext('2d').drawImage(bmp, 0, 0, lienzo.width, lienzo.height);
                    const blob = await new Promise((ok) => lienzo.toBlob(ok, 'image/jpeg', calidad));
                    if (!blob) return file;
                    const nombre = (file.name || 'foto').replace(/\.[^.]+$/, '') + '.jpg';
                    return new File([blob], nombre, { type: 'image/jpeg' });
                },

                pendientesDe(clave) {
                    return this.cola
                        .filter((t) => String(t.checkId ?? 'general') === String(clave))
                        .map((t) => ({ id: t.id, url: t.url }));
                },

                emitir() {
                    window.dispatchEvent(new CustomEvent('fotos-cola', {
                        detail: { pendientes: this.cola.length, error: this.error },
                    }));
                },

                encolar(archivos, checkId) {
                    for (const archivo of archivos) {
                        this.cola.push({
                            id: this.siguienteId++,
                            archivo,
                            checkId,
                            url: URL.createObjectURL(archivo),
                            intentos: 0,
                        });
                    }
                    this.emitir();
                    this.procesar();
                },

                async procesar() {
                    if (this.activo || !this.wire) return;
                    this.activo = true;
                    while (this.cola.length) {
                        const tarea = this.cola[0];
                        try {
                            tarea.reducido ??= await this.reducir(tarea.archivo);
                            await new Promise((ok, falla) => this.wire.upload('foto', tarea.reducido, ok, falla));
                            // Un rechazo (formato, tamaño) no se arregla
                            // reintentando: se avisa y se sigue con la próxima.
                            const rechazo = await this.wire.adjuntarFoto(tarea.checkId);
                            this.error = rechazo || null;
                            this.cola.shift();
                            URL.revokeObjectURL(tarea.url);
                        } catch (e) {
                            tarea.intentos++;
                            if (tarea.intentos >= 5) {
                                this.error = 'Una foto no se pudo subir. Tómala de nuevo.';
                                this.cola.shift();
                                URL.revokeObjectURL(tarea.url);
                            } else {
                                this.error = 'Sin señal. Reintentando…';
                                this.emitir();
                                await new Promise((ok) => setTimeout(ok, 3000 * tarea.intentos));
                            }
                        }
                        this.emitir();
                    }
                    this.activo = false;
                    this.emitir();
                },
            };

            // No dejar salir de la página con fotos sin subir.
            window.addEventListener('beforeunload', (e) => {
                if (window.plussFotos.cola.length) {
                    e.preventDefault();
                    e.returnValue = '';
                }
            });
        </script>
    @endassets

    @php
        $revision = $this->getRevision();
        $pasos = $this->pasos();
        $claves = array_keys($pasos);
        $indice = array_search($paso, $claves, true);
        $resumen = $this->resumenPorSeccion();
        $total = array_sum(array_column($resumen, 'total'));
        $pendientes = array_sum(array_column($resumen, 'pendiente'));
        $avance = $total ? (int) floor(($total - $pendientes) * 100 / $total) : 0;
        $siguiente = $claves[$indice + 1] ?? null;
        $anterior = $claves[$indice - 1] ?? null;
        $completada = $revision->isCompleted();
    @endphp

    <div class="space-y-5" x-data x-init="plussFotos.wire = $wire; plussFotos.procesar()">
        {{-- Avance y pasos. Fijo arriba para saber siempre dónde se está. --}}
        <div class="sticky top-16 z-10 -mx-4 space-y-3 border-b border-gray-950/5 bg-gray-50/95 px-4 pb-3 pt-2 backdrop-blur sm:-mx-6 sm:px-6 lg:-mx-8 lg:px-8 dark:border-white/10 dark:bg-gray-950/95">
            <div class="flex items-center gap-3">
                <div class="h-2 flex-1 overflow-hidden rounded-full bg-gray-200 dark:bg-white/10">
                    <div class="h-full rounded-full bg-primary-600 transition-all duration-500" style="width: {{ $avance }}%"></div>
                </div>
                <p class="shrink-0 text-sm tabular-nums text-gray-600 dark:text-gray-400">
                    <span class="font-semibold text-gray-950 dark:text-white">{{ $total - $pendientes }}</span>/{{ $total }}
                </p>
                {{-- Todo se guarda solo: este indicador es la única señal que hace falta. --}}
                <p class="w-28 shrink-0 text-right text-xs text-gray-500"
                   x-data="{ fotos: plussFotos.cola.length, error: plussFotos.error }"
                   @fotos-cola.window="fotos = $event.detail.pendientes; error = $event.detail.error">
                    <span x-show="error" x-text="error" x-cloak class="text-danger-600"></span>
                    <span x-show="!error && fotos > 0" x-cloak x-text="fotos === 1 ? 'Subiendo 1 foto…' : `Subiendo ${fotos} fotos…`" class="text-primary-600"></span>
                    <span x-show="!error && fotos === 0">
                        <span wire:loading.delay>Guardando…</span>
                        <span wire:loading.delay.remove class="inline-flex items-center gap-1">
                            <x-filament::icon icon="heroicon-m-check" class="size-3.5 text-success-600" />Guardado
                        </span>
                    </span>
                </p>
            </div>

            <nav aria-label="Pasos de la revisión"
                 class="-mx-1 flex gap-1.5 overflow-x-auto px-1 pb-1 [scrollbar-width:none]"
                 x-data
                 x-init="$nextTick(() => $el.querySelector('[aria-current=step]')?.scrollIntoView({ inline: 'center', block: 'nearest' }))"
                 @paso-cambiado.window="$nextTick(() => $el.querySelector('[aria-current=step]')?.scrollIntoView({ inline: 'center', block: 'nearest', behavior: 'smooth' }))">
                @foreach ($pasos as $clave => $label)
                    @php
                        $r = $resumen[$clave] ?? null;
                        $actual = $clave === $paso;
                    @endphp
                    <button type="button"
                            wire:click="irA('{{ $clave }}')"
                            x-on:click="window.scrollTo({ top: 0 })"
                            @if ($actual) aria-current="step" @endif
                            @class([
                                'inline-flex shrink-0 items-center gap-1.5 rounded-full px-3 py-1.5 text-sm font-medium ring-1 transition',
                                'bg-primary-600 text-white ring-primary-600' => $actual,
                                'bg-white text-gray-700 ring-gray-950/10 hover:bg-gray-50 dark:bg-white/5 dark:text-gray-200 dark:ring-white/10' => ! $actual,
                            ])>
                        <span class="tabular-nums opacity-60">{{ $loop->iteration }}</span>
                        {{ $label }}
                        @if ($r)
                            @if ($r['fallas'] > 0)
                                <span class="size-2 rounded-full bg-danger-500" title="Con fallas"></span>
                            @elseif ($r['hallazgos'] > 0)
                                <span class="size-2 rounded-full bg-warning-400" title="Con observaciones"></span>
                            @endif
                            @if ($r['pendiente'] === 0)
                                <x-filament::icon icon="heroicon-m-check-circle" @class(['size-4', 'text-white' => $actual, 'text-success-600' => ! $actual]) />
                            @else
                                <span @class(['text-xs tabular-nums', 'text-white/80' => $actual, 'text-gray-500' => ! $actual])>{{ $r['pendiente'] }}</span>
                            @endif
                        @endif
                    </button>
                @endforeach
            </nav>
        </div>

        @if ($completada && $paso !== 'cierre')
            <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl bg-success-50 px-4 py-3 text-sm text-success-800 ring-1 ring-success-600/20 dark:bg-success-500/10 dark:text-success-300">
                <span>Revisión cerrada. Los cambios se guardan y actualizan el informe.</span>
                <button type="button" wire:click="irA('cierre')" class="font-semibold underline underline-offset-2">Ir al cierre</button>
            </div>
        @endif

        <div wire:key="paso-{{ $paso }}">
            <header class="mb-4">
                <p class="text-xs font-semibold uppercase tracking-wide text-primary-600 dark:text-primary-400">
                    Paso {{ $indice + 1 }} de {{ count($pasos) }}
                </p>
                <h2 class="mt-1 text-xl font-bold tracking-tight text-gray-950 dark:text-white">{{ $pasos[$paso] }}</h2>
                @if ($this->esSeccion($paso))
                    <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">{{ \App\Support\RevisionChecklist::intro($paso) }}</p>
                @endif
            </header>

            @if ($paso === 'datos')
                @include('filament.revisions.partials.datos')
            @elseif ($paso === 'escaner')
                @include('filament.revisions.partials.escaner')
            @elseif ($paso === 'fotos')
                @include('filament.revisions.partials.fotos-generales')
            @elseif ($paso === 'cierre')
                @include('filament.revisions.partials.cierre')
            @else
                @if ($paso === 'ruta')
                    @include('filament.revisions.partials.ruta')
                @endif

                @include('filament.revisions.partials.seccion', ['checks' => $this->checksDelPaso(), 'r' => $resumen[$paso] ?? null])

                @if ($paso === 'exterior')
                    @include('filament.revisions.partials.pintura')
                @elseif ($paso === 'suspension')
                    @include('filament.revisions.partials.neumaticos')
                @elseif ($paso === 'electrico')
                    @include('filament.revisions.partials.bateria')
                @endif
            @endif
        </div>

        {{-- Navegación al pie, al alcance del pulgar. --}}
        <div class="sticky bottom-0 z-10 -mx-4 flex gap-3 border-t border-gray-950/5 bg-gray-50/95 px-4 py-3 backdrop-blur sm:-mx-6 sm:px-6 lg:-mx-8 lg:px-8 dark:border-white/10 dark:bg-gray-950/95">
            <button type="button" wire:click="anterior" @disabled(! $anterior)
                    class="rounded-lg bg-white px-4 py-3 text-sm font-semibold text-gray-700 ring-1 ring-gray-950/10 disabled:opacity-40 dark:bg-white/5 dark:text-gray-200 dark:ring-white/10">
                Anterior
            </button>
            @if ($siguiente)
                <button type="button" wire:click="siguiente" x-on:click="window.scrollTo({ top: 0 })"
                        class="flex-1 rounded-lg bg-primary-600 px-4 py-3 text-sm font-semibold text-white shadow-sm hover:bg-primary-500">
                    Siguiente: {{ $pasos[$siguiente] }}
                </button>
            @endif
        </div>
    </div>
</x-filament-panels::page>

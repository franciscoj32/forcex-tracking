{{--
    Avisos de la esquina (campanita y chat). Sutiles: sin sonido, maximo 3 a
    la vez, se van solos y se pausan al pasar el mouse. Ver Alpine.store('fxToasts').
--}}
@php
    $toastBubbles = \App\Support\NoticeStyle::bubbles();
    $toastBars = \App\Support\NoticeStyle::bars();
    $toastIcons = \App\Support\NoticeStyle::icons();
@endphp
<div x-data="{ styles: @js($toastBubbles), bars: @js($toastBars), icons: @js($toastIcons) }"
    class="pointer-events-none fixed right-4 top-16 z-[60] flex w-80 max-w-[calc(100vw-2rem)] flex-col gap-2 print:hidden" aria-live="polite">
    <template x-for="toast in $store.fxToasts.items" :key="toast.key">
        <div x-show="toast.show"
            x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 translate-x-6" x-transition:enter-end="opacity-100 translate-x-0"
            x-transition:leave="transition ease-in duration-200" x-transition:leave-start="opacity-100 translate-x-0" x-transition:leave-end="opacity-0 translate-x-6"
            x-on:mouseenter="$store.fxToasts.pause(toast)" x-on:mouseleave="$store.fxToasts.resume(toast)"
            class="fx-toast pointer-events-auto relative overflow-hidden rounded-xl border border-slate-200/80 bg-white/95 shadow-lg shadow-slate-900/10 backdrop-blur">
            <button type="button" x-on:click="$store.fxToasts.open(toast)" class="flex w-full gap-3 p-3 pr-9 text-left">
                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full"
                    :class="styles[toast.tipo] ?? styles.aviso" x-html="icons[toast.tipo] ?? icons.aviso"></span>
                <span class="min-w-0">
                    <span class="block text-sm font-semibold text-slate-900" x-text="toast.titulo"></span>
                    <span class="mt-0.5 block break-words text-xs leading-snug text-slate-600" x-text="toast.texto"></span>
                </span>
            </button>
            <button type="button" x-on:click="$store.fxToasts.dismiss(toast)" class="absolute right-2 top-2 rounded-md p-1 text-slate-400 transition hover:bg-slate-100 hover:text-slate-600" aria-label="Cerrar aviso">
                <x-nav-icon name="close" class="h-3.5 w-3.5" />
            </button>
            <span class="fx-toast-progress absolute inset-x-0 bottom-0 h-0.5" :class="bars[toast.tipo] ?? bars.aviso"></span>
        </div>
    </template>
</div>

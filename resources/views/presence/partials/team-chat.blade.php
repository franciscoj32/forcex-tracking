{{--
    "En linea" en la barra superior y ventana lateral con el equipo conectado
    y el chat interno uno a uno (modulo "En linea y chat").
    La Gerencia ve a todos; los demas se ven entre ellos (no a la Gerencia).
--}}
<div
    class="relative"
    x-data="teamChat({
        userId: @js(auth()->id()),
        online: @js($teamChat['online']),
        unread: @js($teamChat['unread']),
        recent: @js($teamChat['recent']),
        now: @js(now()->toIso8601String()),
        statusUrl: @js(route('chat.estado')),
        indexUrl: @js(route('chat.index')),
        chatUrl: @js(url('/chat')),
    })"
>
    <button type="button" x-on:click="toggle()"
        class="relative inline-flex h-8 items-center gap-1.5 rounded-full border border-emerald-200 bg-emerald-50 pl-2.5 pr-3 text-xs font-semibold text-emerald-700 transition hover:border-emerald-300 hover:bg-emerald-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500/40"
        :aria-expanded="open.toString()"
        :aria-label="`${online} en línea${unread ? ', ' + unread + ' mensajes sin leer' : ''}`"
        title="Equipo en línea y chat">
        <span class="relative flex h-2 w-2">
            <span x-show="online > 0" class="absolute inline-flex h-full w-full animate-ping rounded-full bg-emerald-400 opacity-60"></span>
            <span class="relative inline-flex h-2 w-2 rounded-full" :class="online > 0 ? 'bg-emerald-500' : 'bg-slate-300'"></span>
        </span>
        <span class="tabular-nums" x-text="online"></span>
        <span class="hidden sm:inline">en línea</span>
        <span x-show="unread > 0" x-cloak x-text="unread > 99 ? '99+' : unread"
            class="absolute -right-1.5 -top-1.5 min-w-[1.125rem] rounded-full bg-rose-500 px-1 text-center text-[10px] font-semibold leading-[1.125rem] text-white ring-2 ring-white"></span>
    </button>

    <template x-teleport="body">
        <div x-show="open" x-cloak class="fixed inset-0 z-50" x-on:keydown.escape.window="close()" role="dialog" aria-modal="true" aria-label="Equipo en línea y chat">
            <div class="absolute inset-0 bg-slate-900/20" x-on:click="close()" x-show="open" x-transition.opacity></div>

            <aside x-show="open"
                x-transition:enter="transition ease-out duration-200" x-transition:enter-start="translate-x-full" x-transition:enter-end="translate-x-0"
                x-transition:leave="transition ease-in duration-150" x-transition:leave-start="translate-x-0" x-transition:leave-end="translate-x-full"
                class="absolute inset-y-0 right-0 flex w-full max-w-sm flex-col overflow-hidden bg-white shadow-2xl shadow-slate-900/20 sm:rounded-l-2xl">

                {{-- ============ LISTA ============ --}}
                <div x-show="view === 'list'" class="flex min-h-0 flex-1 flex-col">
                    <header class="flex items-start justify-between gap-3 border-b border-slate-100 px-5 pb-3 pt-4">
                        <div>
                            <h2 class="text-base font-semibold text-slate-900">Equipo</h2>
                            <p class="mt-0.5 flex items-center gap-1.5 text-xs text-slate-500">
                                <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                                <span x-text="`${online} en línea`"></span>
                                <span class="text-slate-300">·</span>
                                Los chats son privados
                            </p>
                        </div>
                        <button type="button" x-on:click="close()" class="rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-slate-700" aria-label="Cerrar">
                            <x-nav-icon name="close" class="h-5 w-5" />
                        </button>
                    </header>

                    <div class="space-y-3 px-5 pt-3">
                        <div class="grid grid-cols-3 rounded-lg bg-slate-100 p-1 text-xs font-medium">
                            <button type="button" x-on:click="tab = 'online'" class="rounded-md px-2 py-1.5 transition" :class="tab === 'online' ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-500 hover:text-slate-800'">
                                En línea <span class="tabular-nums" x-text="people.length"></span>
                            </button>
                            <button type="button" x-on:click="tab = 'chats'" class="relative rounded-md px-2 py-1.5 transition" :class="tab === 'chats' ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-500 hover:text-slate-800'">
                                Chats
                                <span x-show="unread > 0" x-text="unread" class="ml-0.5 rounded-full bg-rose-500 px-1.5 text-[10px] font-semibold text-white"></span>
                            </button>
                            <button type="button" x-on:click="tab = 'nuevo'" class="rounded-md px-2 py-1.5 transition" :class="tab === 'nuevo' ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-500 hover:text-slate-800'">
                                Escribir
                            </button>
                        </div>
                        <label class="relative block">
                            <span class="sr-only">Buscar persona</span>
                            <x-nav-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                            <input type="search" x-model="search" placeholder="Buscar persona…" autocomplete="off"
                                class="h-9 w-full rounded-lg border border-slate-200 bg-slate-50 pl-9 pr-3 text-sm placeholder:text-slate-400 focus:border-brand-500 focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-500/20">
                        </label>
                    </div>

                    <div class="min-h-0 flex-1 overflow-y-auto px-3 py-3">
                        <template x-if="loading">
                            <div class="space-y-2 px-2">
                                <div class="h-12 animate-pulse rounded-xl bg-slate-100"></div>
                                <div class="h-12 animate-pulse rounded-xl bg-slate-100"></div>
                                <div class="h-12 animate-pulse rounded-xl bg-slate-100"></div>
                            </div>
                        </template>

                        {{-- En linea --}}
                        <ul x-show="! loading && tab === 'online'" class="space-y-0.5">
                            <template x-for="person in filtered(people)" :key="person.id">
                                <li>
                                    <button type="button" x-on:click="openConversation(person.id)" class="flex w-full items-center gap-3 rounded-xl px-2 py-2 text-left transition hover:bg-slate-50">
                                        <span class="relative flex h-10 w-10 shrink-0 items-center justify-center rounded-full text-sm font-semibold" :class="avatar(person.id)">
                                            <span x-text="person.initials"></span>
                                            <span class="absolute bottom-0 right-0 h-3 w-3 rounded-full bg-emerald-500 ring-2 ring-white"></span>
                                        </span>
                                        <span class="min-w-0 flex-1">
                                            <span class="block truncate text-sm font-medium text-slate-900" x-text="person.name"></span>
                                            <span class="block truncate text-xs text-slate-500" x-text="[person.role, person.since].filter(Boolean).join(' · ')"></span>
                                        </span>
                                        <span class="text-slate-300"><x-nav-icon name="chat" class="h-4 w-4" /></span>
                                    </button>
                                </li>
                            </template>
                            <template x-if="filtered(people).length === 0">
                                <li class="px-4 py-10 text-center">
                                    <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-slate-100 text-slate-400"><x-nav-icon name="users" class="h-6 w-6" /></span>
                                    <p class="mt-3 text-sm font-medium text-slate-700">Nadie más está conectado ahora</p>
                                    <p class="mt-1 text-xs text-slate-500">Igual puedes escribirle a alguien en "Escribir": lo verá al entrar.</p>
                                </li>
                            </template>
                        </ul>

                        {{-- Conversaciones --}}
                        <ul x-show="! loading && tab === 'chats'" class="space-y-0.5">
                            <template x-for="conversation in filtered(conversations)" :key="conversation.user.id">
                                <li>
                                    <button type="button" x-on:click="openConversation(conversation.user.id)" class="flex w-full items-center gap-3 rounded-xl px-2 py-2 text-left transition hover:bg-slate-50" :class="conversation.unread ? 'bg-brand-50/50' : ''">
                                        <span class="relative flex h-10 w-10 shrink-0 items-center justify-center rounded-full text-sm font-semibold" :class="avatar(conversation.user.id)">
                                            <span x-text="conversation.user.initials"></span>
                                            <span x-show="conversation.user.online" class="absolute bottom-0 right-0 h-3 w-3 rounded-full bg-emerald-500 ring-2 ring-white"></span>
                                        </span>
                                        <span class="min-w-0 flex-1">
                                            <span class="flex items-baseline justify-between gap-2">
                                                <span class="truncate text-sm text-slate-900" :class="conversation.unread ? 'font-semibold' : 'font-medium'" x-text="conversation.user.name"></span>
                                                <span class="shrink-0 text-[11px] text-slate-400" x-text="conversation.time"></span>
                                            </span>
                                            <span class="flex items-center justify-between gap-2">
                                                <span class="truncate text-xs" :class="conversation.unread ? 'text-slate-800' : 'text-slate-500'" x-text="(conversation.mine ? 'Tú: ' : '') + conversation.last"></span>
                                                <span x-show="conversation.unread" x-text="conversation.unread" class="shrink-0 rounded-full bg-brand-600 px-1.5 text-[10px] font-semibold leading-4 text-brand-contrast"></span>
                                            </span>
                                        </span>
                                    </button>
                                </li>
                            </template>
                            <template x-if="filtered(conversations).length === 0">
                                <li class="px-4 py-10 text-center">
                                    <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-slate-100 text-slate-400"><x-nav-icon name="chat" class="h-6 w-6" /></span>
                                    <p class="mt-3 text-sm font-medium text-slate-700">Aún no tienes conversaciones</p>
                                    <p class="mt-1 text-xs text-slate-500">Elige a alguien en "En línea" o en "Escribir".</p>
                                </li>
                            </template>
                        </ul>

                        {{-- Escribir a cualquiera del equipo --}}
                        <ul x-show="! loading && tab === 'nuevo'" class="space-y-0.5">
                            <template x-for="person in filtered(contacts)" :key="person.id">
                                <li>
                                    <button type="button" x-on:click="openConversation(person.id)" class="flex w-full items-center gap-3 rounded-xl px-2 py-2 text-left transition hover:bg-slate-50">
                                        <span class="relative flex h-9 w-9 shrink-0 items-center justify-center rounded-full text-xs font-semibold" :class="avatar(person.id)">
                                            <span x-text="person.initials"></span>
                                            <span x-show="person.online" class="absolute bottom-0 right-0 h-2.5 w-2.5 rounded-full bg-emerald-500 ring-2 ring-white"></span>
                                        </span>
                                        <span class="min-w-0 flex-1">
                                            <span class="block truncate text-sm font-medium text-slate-900" x-text="person.name"></span>
                                            <span class="block truncate text-xs text-slate-500" x-text="[person.role, person.status].filter(Boolean).join(' · ')"></span>
                                        </span>
                                    </button>
                                </li>
                            </template>
                        </ul>
                    </div>
                </div>

                {{-- ============ CONVERSACION ============ --}}
                <div x-show="view === 'conversation'" x-cloak class="flex min-h-0 flex-1 flex-col">
                    <header class="flex items-center gap-3 border-b border-slate-100 px-3 py-3">
                        <button type="button" x-on:click="back()" class="rounded-lg p-1.5 text-slate-500 transition hover:bg-slate-100 hover:text-slate-800" aria-label="Volver">
                            <x-nav-icon name="arrow-left" class="h-5 w-5" />
                        </button>
                        <span class="relative flex h-9 w-9 shrink-0 items-center justify-center rounded-full text-xs font-semibold" :class="partner ? avatar(partner.id) : ''">
                            <span x-text="partner?.initials"></span>
                            <span x-show="partner?.online" class="absolute bottom-0 right-0 h-2.5 w-2.5 rounded-full bg-emerald-500 ring-2 ring-white"></span>
                        </span>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-semibold text-slate-900" x-text="partner?.name || 'Cargando…'"></p>
                            <p class="truncate text-xs" :class="partner?.online ? 'text-emerald-600' : 'text-slate-500'" x-text="partner?.status || partner?.role"></p>
                        </div>
                        <button type="button" x-on:click="close()" class="rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-slate-700" aria-label="Cerrar">
                            <x-nav-icon name="close" class="h-5 w-5" />
                        </button>
                    </header>

                    <div x-ref="thread" class="min-h-0 flex-1 space-y-1 overflow-y-auto bg-gradient-to-b from-slate-50 to-white px-4 py-4">
                        <template x-if="! loading && messages.length === 0">
                            <div class="flex h-full flex-col items-center justify-center text-center">
                                <span class="flex h-12 w-12 items-center justify-center rounded-full bg-white text-slate-400 shadow-sm ring-1 ring-slate-200"><x-nav-icon name="chat" class="h-6 w-6" /></span>
                                <p class="mt-3 text-sm font-medium text-slate-700" x-text="`Escríbele a ${partner?.first || ''}`"></p>
                                <p class="mt-1 text-xs text-slate-500">Si no está conectado, lo verá al entrar.</p>
                            </div>
                        </template>

                        <template x-for="(message, index) in messages" :key="message.id">
                            <div>
                                <p x-show="newDay(index)" class="my-3 text-center">
                                    <span class="rounded-full bg-white px-2.5 py-0.5 text-[11px] font-medium text-slate-500 shadow-sm ring-1 ring-slate-200" x-text="message.day_label"></span>
                                </p>
                                <div class="flex" :class="message.mine ? 'justify-end' : 'justify-start'">
                                    <div class="max-w-[80%] rounded-2xl px-3 py-2 text-sm shadow-sm"
                                        :class="message.mine ? 'rounded-br-md bg-brand-600 text-brand-contrast' : 'rounded-bl-md bg-white text-slate-800 ring-1 ring-slate-200'">
                                        <p class="whitespace-pre-line break-words" x-text="message.text"></p>
                                        <p class="mt-0.5 text-right text-[10px]" :class="message.mine ? 'text-white/70' : 'text-slate-400'" x-text="message.time"></p>
                                    </div>
                                </div>
                                <p x-show="message.mine && message.id === lastMineId && vistoHasta && vistoHasta >= message.id" class="mt-0.5 text-right text-[10px] text-slate-400">Visto</p>
                            </div>
                        </template>
                    </div>

                    <footer class="border-t border-slate-100 bg-white p-3">
                        <template x-if="canWrite">
                            <form x-on:submit.prevent="send()" class="flex items-end gap-2">
                                <label for="chat-draft" class="sr-only">Mensaje</label>
                                <textarea id="chat-draft" x-ref="draft" x-model="draft" rows="1" maxlength="2000" placeholder="Escribe un mensaje…"
                                    x-on:input="autosize()" x-on:keydown="onKey($event)"
                                    class="max-h-32 min-h-[2.5rem] w-full resize-none rounded-2xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm placeholder:text-slate-400 focus:border-brand-500 focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-500/20"></textarea>
                                <button type="submit" :disabled="sending || ! draft.trim()"
                                    class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-brand-600 text-brand-contrast shadow-sm transition hover:bg-brand-700 disabled:opacity-40" aria-label="Enviar">
                                    <x-nav-icon name="send-arrow" class="h-4 w-4" />
                                </button>
                            </form>
                        </template>
                        <template x-if="! canWrite">
                            <p class="px-1 py-2 text-center text-xs text-slate-500">No puedes iniciar una conversación con esta persona.</p>
                        </template>
                        <p x-show="error" x-text="error" class="mt-1.5 px-1 text-xs text-rose-600"></p>
                        <p x-show="canWrite" class="mt-1.5 px-1 text-[11px] text-slate-400">Enter para enviar · Shift + Enter para otra línea</p>
                    </footer>
                </div>
            </aside>
        </div>
    </template>
</div>

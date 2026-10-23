<x-app-layout>
    <x-slot name="header">
        <p class="hidden text-xs text-slate-500 sm:block"><a href="{{ route('usuarios.index') }}" class="hover:underline">Usuarios</a></p>
        <h1>{{ $user->name }}</h1>
    </x-slot>

    <x-slot name="actions">
        <a href="{{ route('usuarios.edit', $user) }}" class="fx-btn-secondary">Editar</a>
    </x-slot>

    <section class="fx-card max-w-2xl">
        <dl class="divide-y divide-slate-100 px-4 py-1">
            <div class="flex justify-between gap-4 py-2"><dt class="text-slate-500">Usuario</dt><dd class="text-slate-900">{{ $user->username }}</dd></div>
            <div class="flex justify-between gap-4 py-2"><dt class="text-slate-500">Correo</dt><dd class="text-slate-900">{{ $user->email }}</dd></div>
            <div class="flex justify-between gap-4 py-2"><dt class="text-slate-500">Rol</dt><dd class="text-slate-900">{{ $user->role_label }}</dd></div>
            <div class="flex justify-between gap-4 py-2"><dt class="text-slate-500">Estado</dt><dd class="text-slate-900">{{ ucfirst($user->estado) }}</dd></div>
            <div class="flex justify-between gap-4 py-2">
                <dt class="text-slate-500">Último ingreso</dt>
                <dd class="text-right text-slate-900">
                    @if ($user->isOnline())
                        <span class="inline-flex items-center gap-1.5 font-medium text-emerald-700"><span class="h-2 w-2 rounded-full bg-emerald-500"></span> En línea</span>
                        <span class="block text-xs text-slate-500">desde las {{ $user->ultimo_ingreso_en?->format('H:i') }}</span>
                    @elseif ($user->ultimo_ingreso_en)
                        <span class="tabular-nums">{{ $user->ultimo_ingreso_en->format('d/m/Y H:i') }}</span>
                        @if ($user->ultimo_acceso_en)
                            <span class="block text-xs text-slate-500">Última actividad: {{ $user->ultimo_acceso_en->format('d/m/Y H:i') }}</span>
                        @endif
                    @else
                        <span class="text-slate-400">Nunca</span>
                    @endif
                </dd>
            </div>
        </dl>
        @if (auth()->id() !== $user->id)
            <div class="border-t border-slate-200 px-4 py-3">
                <form method="POST" action="{{ route('usuarios.destroy', $user) }}" onsubmit="return confirm('¿Eliminar este usuario? Si solo deja la empresa, mejor márcalo como inactivo.')">
                    @csrf
                    @method('DELETE')
                    <button class="text-sm font-medium text-rose-700 hover:underline" type="submit">Eliminar usuario</button>
                </form>
            </div>
        @endif
    </section>

    {{-- Historial de ingresos: se muestran 7 dias y se guardan 30 --}}
    <section class="fx-card mt-4 max-w-2xl">
        <div class="fx-card-header">
            <h2 class="fx-section-title">Conexiones de los últimos 7 días</h2>
            <span class="text-xs text-slate-500">{{ $logins->count() }} {{ $logins->count() === 1 ? 'ingreso' : 'ingresos' }}</span>
        </div>
        @if ($logins->isEmpty())
            <p class="px-4 py-6 text-center text-sm text-slate-500">Sin ingresos en los últimos 7 días.</p>
        @else
            <div class="overflow-x-auto">
                <table class="fx-table">
                    <thead>
                        <tr>
                            <th class="fx-th">Fecha</th>
                            <th class="fx-th">Ingreso</th>
                            <th class="fx-th">Salida</th>
                            <th class="fx-th">Duración</th>
                            <th class="fx-th">Equipo</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @foreach ($logins as $login)
                            @php $current = $login->salida_en === null && $loop->first && $user->isOnline(); @endphp
                            <tr>
                                <td class="fx-td whitespace-nowrap">{{ ucfirst($login->ingreso_en->locale('es')->translatedFormat('D d/m')) }}</td>
                                <td class="fx-td tabular-nums">{{ $login->ingreso_en->format('H:i') }}</td>
                                <td class="fx-td whitespace-nowrap tabular-nums">
                                    @if ($current)
                                        <span class="inline-flex items-center gap-1.5 text-emerald-700"><span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span> En línea</span>
                                    @elseif ($login->salida_en)
                                        {{ $login->salida_en->format('H:i') }}
                                        @if ($login->salida_estimada)
                                            <span class="text-xs text-slate-400" title="No cerró sesión: es su última actividad">aprox.</span>
                                        @endif
                                    @else
                                        <span class="text-slate-400">Sin cerrar</span>
                                    @endif
                                </td>
                                <td class="fx-td whitespace-nowrap tabular-nums text-slate-600">{{ $login->durationLabel($current ? now() : null) ?? '—' }}</td>
                                <td class="fx-td whitespace-nowrap text-slate-600">
                                    {{ $login->dispositivo ?? '—' }}
                                    @if ($login->navegador)
                                        <span class="block text-xs text-slate-400">{{ $login->navegador }}</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</x-app-layout>

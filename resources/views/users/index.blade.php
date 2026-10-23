<x-app-layout>
    <x-slot name="header">
        <h1>Usuarios</h1>
    </x-slot>

    <x-slot name="actions">
        <a href="{{ route('roles.index') }}" class="fx-btn-secondary hidden sm:inline-flex">Permisos por rol</a>
        <a href="{{ route('usuarios.create') }}" class="fx-btn-primary">Nuevo usuario</a>
    </x-slot>

    <div class="overflow-x-auto rounded-md border border-slate-200 bg-white">
        <table class="fx-table">
            <thead>
                <tr>
                    <th class="fx-th">Nombre</th>
                    <th class="fx-th">Usuario</th>
                    <th class="fx-th">Correo</th>
                    <th class="fx-th">Rol</th>
                    <th class="fx-th">Último ingreso</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 bg-white">
                @forelse ($users as $user)
                    <tr class="hover:bg-slate-50">
                        <td class="fx-td">
                            <a href="{{ route('usuarios.show', $user) }}" class="font-medium text-slate-900 hover:underline">{{ $user->name }}</a>
                            @if ($user->estado !== 'activo')
                                <span class="fx-badge ml-1 bg-slate-100 text-slate-600">Inactivo</span>
                            @endif
                        </td>
                        <td class="fx-td">{{ $user->username }}</td>
                        <td class="fx-td">{{ $user->email }}</td>
                        <td class="fx-td">{{ $user->role_label }}</td>
                        <td class="fx-td whitespace-nowrap">
                            @if ($user->isOnline())
                                <span class="inline-flex items-center gap-1.5 font-medium text-emerald-700">
                                    <span class="h-2 w-2 rounded-full bg-emerald-500"></span> En línea
                                </span>
                                <span class="block text-xs text-slate-500">desde las {{ $user->ultimo_ingreso_en?->format('H:i') }}</span>
                            @elseif ($user->ultimo_ingreso_en)
                                <span class="tabular-nums text-slate-700">{{ $user->ultimo_ingreso_en->format('d/m/Y H:i') }}</span>
                                <span class="block text-xs text-slate-500">{{ $user->ultimo_ingreso_en->locale('es')->diffForHumans() }}</span>
                            @else
                                <span class="text-slate-400">Nunca</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="fx-td py-10 text-center text-slate-500">Sin usuarios.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($users->hasPages())
        <div class="mt-4">{{ $users->links() }}</div>
    @endif
</x-app-layout>

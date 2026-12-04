<x-app-layout>
    <x-slot name="header">
        <p class="hidden text-xs text-slate-500 sm:block">
            <a href="{{ route(\App\Models\Client::STAGE_LISTS[$client->etapa][1] ?? 'clientes.index') }}" class="hover:underline">{{ \App\Models\Client::STAGE_LISTS[$client->etapa][0] ?? 'Clientes' }}</a> /
            <a href="{{ route('clientes.show', $client) }}" class="hover:underline">{{ $client->razon_social }}</a>
        </p>
        <h1>Editar ficha</h1>
    </x-slot>

    <form method="POST" action="{{ route('clientes.update', $client) }}" data-disable-native-autocomplete="true" class="max-w-5xl">
        @method('PUT')
        @include('clients._form')
    </form>
</x-app-layout>

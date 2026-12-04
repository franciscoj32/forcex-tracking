<x-app-layout>
    <x-slot name="header">
        <p class="hidden text-xs text-slate-500 sm:block">Comercial</p>
        <h1>Nueva empresa</h1>
    </x-slot>

    <form method="POST" action="{{ route('clientes.store') }}" data-disable-native-autocomplete="true" class="max-w-5xl">
        @include('clients._form')
    </form>
</x-app-layout>

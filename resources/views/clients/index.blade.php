{{-- Cartera comercial: Clientes, Prospectos o Seguimiento (misma ficha, distinta etapa). --}}
@php
    $isPipeline = $stage !== \App\Models\Client::STAGE_CUSTOMER;
    $title = \App\Models\Client::STAGE_LISTS[$stage][0];
    $grid = $isPipeline
        ? 'md:grid md:grid-cols-[minmax(0,1.6fr)_8rem_minmax(0,1fr)_7rem_8rem] md:items-center md:gap-4'
        : 'md:grid md:grid-cols-[minmax(0,1.6fr)_8rem_minmax(0,1fr)_minmax(0,1fr)_7rem] md:items-center md:gap-4';
    $empty = match ($stage) {
        \App\Models\Client::STAGE_PROSPECT => 'Sin prospectos. Registra a las empresas que quieres captar.',
        \App\Models\Client::STAGE_FOLLOW_UP => 'Sin cuentas en seguimiento. Pasa aquí los prospectos con los que ya conversaste.',
        default => 'Sin clientes todavía. Un prospecto pasa aquí cuando acepta una cotización.',
    };
@endphp

<x-app-layout>
    <x-slot name="header">
        <p class="hidden text-xs text-slate-500 sm:block">Comercial</p>
        <h1>{{ $title }}</h1>
    </x-slot>

    <x-slot name="actions">
        @can('create', \App\Models\Client::class)
            <a href="{{ route('clientes.create', ['etapa' => $stage]) }}" class="fx-btn-primary">
                {{ match ($stage) { 'prospecto' => 'Nuevo prospecto', 'seguimiento' => 'Nuevo en seguimiento', default => 'Nuevo cliente' } }}
            </a>
        @endcan
    </x-slot>

    @if (count($tabs) > 1)
        <x-view-tabs :views="$tabs" :current="$stage" />
    @endif

    <form method="GET" action="{{ route(\App\Models\Client::STAGE_LISTS[$stage][1]) }}" class="mt-4 flex flex-wrap items-end gap-2" role="search">
        <div class="min-w-[16rem] flex-1 sm:max-w-sm">
            <label class="sr-only" for="q">Buscar</label>
            <input class="fx-input mt-0" id="q" name="q" type="search" value="{{ $search }}" placeholder="Buscar por razón social o RUC">
        </div>
        @if ($comerciales->isNotEmpty())
            <div>
                <label class="sr-only" for="comercial_id">Comercial</label>
                <select class="fx-select mt-0" id="comercial_id" name="comercial_id" onchange="this.form.submit()">
                    <option value="">Todos los comerciales</option>
                    @foreach ($comerciales as $comercial)
                        <option value="{{ $comercial->id }}" @selected($comercialId === $comercial->id)>{{ $comercial->name }}</option>
                    @endforeach
                </select>
            </div>
        @endif
        <button type="submit" class="fx-btn-secondary">Buscar</button>
        @if ($search !== '' || $comercialId)
            <a href="{{ route(\App\Models\Client::STAGE_LISTS[$stage][1]) }}" class="fx-btn-link-primary">Limpiar</a>
        @endif
    </form>

    <div class="mt-4 overflow-hidden rounded-md border border-slate-200 bg-white">
        <div class="hidden border-b border-slate-200 bg-slate-50 px-4 py-2.5 text-xs font-medium text-slate-500 {{ $grid }}">
            <span>Razón social · contacto</span>
            <span>RUC</span>
            <span>Comercial</span>
            @if ($isPipeline)
                <span class="text-right">Cotizaciones</span>
                <span>Última cotización</span>
            @else
                <span>Crédito</span>
                <span class="text-right">Activos · total</span>
            @endif
        </div>
        <ul class="divide-y divide-slate-100">
            @forelse ($clients as $client)
                @php
                    $url = route('clientes.show', $client);
                    $contact = $client->contacts->first();
                @endphp
                <li x-data x-on:click="if (! $event.target.closest('a')) window.location = @js($url)" class="cursor-pointer px-4 py-3 hover:bg-slate-50 {{ $grid }}">
                    <div class="min-w-0">
                        <a href="{{ $url }}" class="block truncate font-semibold text-slate-900 hover:underline">{{ $client->razon_social }}</a>
                        <p class="truncate text-xs text-slate-500">
                            {{ $contact ? $contact->nombre.($contact->telefono ? ' · '.$contact->telefono : '') : 'Sin contacto' }}
                            @if ($client->estado !== 'activo')
                                · <span class="text-rose-600">Inactivo</span>
                            @endif
                        </p>
                    </div>
                    <p class="tabular-nums text-slate-700"><span class="text-xs text-slate-500 md:hidden">RUC </span>{{ $client->ruc }}</p>
                    <p class="truncate text-slate-700"><span class="text-xs text-slate-500 md:hidden">Comercial </span>{{ $client->comercial?->name ?? $client->registeredBy->name }}</p>
                    @if ($isPipeline)
                        <p class="tabular-nums text-slate-700 md:text-right">{{ $client->quotations_count }} <span class="text-xs text-slate-500 md:hidden">cotizaciones</span></p>
                        <p class="text-slate-700">{{ $client->quotations_max_fecha ? \Illuminate\Support\Carbon::parse($client->quotations_max_fecha)->format('d/m/Y') : '—' }}</p>
                    @else
                        <p class="text-slate-700">{{ $client->creditLabel() }}</p>
                        <p class="tabular-nums text-slate-700 md:text-right">
                            <span class="font-semibold text-slate-900">{{ $client->shipments_active_count }}</span> · {{ $client->shipments_count }}
                            <span class="text-xs text-slate-500 md:hidden">embarques activos · total</span>
                        </p>
                    @endif
                </li>
            @empty
                <li class="px-4 py-10 text-center text-slate-500">{{ $search !== '' ? 'Sin resultados para "'.$search.'".' : $empty }}</li>
            @endforelse
        </ul>
    </div>

    @if ($clients->hasPages())
        <div class="mt-4">{{ $clients->links() }}</div>
    @endif
</x-app-layout>

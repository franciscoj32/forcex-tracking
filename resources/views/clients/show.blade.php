@php
    $row = 'flex items-baseline justify-between gap-4 py-1.5';
    $dt = 'shrink-0 text-slate-500';
    $dd = 'min-w-0 text-right text-slate-900 break-words';
    $list = \App\Models\Client::STAGE_LISTS[$client->etapa] ?? ['Clientes', 'clientes.index'];
    $missing = $client->isCustomerStage() ? $client->missingCustomerData() : [];
@endphp

<x-app-layout>
    <x-slot name="header">
        <p class="hidden text-xs text-slate-500 sm:block">
            <a href="{{ route($list[1]) }}" class="hover:underline">{{ $list[0] }}</a> / RUC {{ $client->ruc }}
        </p>
        <h1 class="flex items-center gap-2">
            <span class="truncate">{{ $client->razon_social }}</span>
            <span class="fx-badge shrink-0 {{ $client->stageBadge() }}">{{ $client->stageLabel() }}</span>
        </h1>
    </x-slot>

    <x-slot name="actions">
        @if ($client->isCustomerStage())
            <a href="{{ route('embarques.index', ['client_id' => $client->id, 'vista' => 'todos']) }}" class="fx-btn-secondary hidden sm:inline-flex">Ver embarques</a>
        @endif
        @can('create', \App\Models\Quotation::class)
            <a href="{{ route('cotizaciones.create', ['client_id' => $client->id]) }}" class="fx-btn-secondary">Cotizar</a>
        @endcan
        @can('update', $client)
            <a href="{{ route('clientes.edit', $client) }}" class="fx-btn-secondary">Editar</a>
        @endcan
    </x-slot>

    <div class="space-y-4">
        {{-- Etapa de la cuenta --}}
        <section class="fx-card flex flex-wrap items-center justify-between gap-3 p-4">
            <div class="min-w-0">
                <p class="text-sm text-slate-700">
                    @if ($client->isCustomerStage())
                        Cliente {{ $client->cliente_desde ? 'desde el '.$client->cliente_desde->format('d/m/Y') : '' }}.
                    @elseif ($client->etapa === \App\Models\Client::STAGE_PROSPECT)
                        Prospecto: cliente potencial. Cuando acepte una cotización pasa a Clientes.
                    @else
                        En seguimiento: ya se le está trabajando. Cuando acepte una cotización pasa a Clientes.
                    @endif
                </p>
                <p class="text-xs text-slate-500">Comercial a cargo: {{ $client->comercial?->name ?? $client->registeredBy->name }} · Registrado el {{ $client->created_at->format('d/m/Y') }}</p>
            </div>
            @can('changeStage', $client)
                @php $target = $client->etapa === \App\Models\Client::STAGE_PROSPECT ? \App\Models\Client::STAGE_FOLLOW_UP : \App\Models\Client::STAGE_PROSPECT; @endphp
                <form method="POST" action="{{ route('clientes.etapa', $client) }}">
                    @csrf
                    <input type="hidden" name="etapa" value="{{ $target }}">
                    <button type="submit" class="fx-btn-secondary">
                        {{ $target === \App\Models\Client::STAGE_FOLLOW_UP ? 'Pasar a Seguimiento' : 'Volver a Prospecto' }}
                    </button>
                </form>
            @endcan
        </section>

        @if ($missing !== [])
            <p class="rounded-md border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                Ya es cliente, pero falta completar: {{ implode(', ', $missing) }}.
                @can('update', $client)
                    <a href="{{ route('clientes.edit', $client) }}" class="font-medium underline">Completar ahora</a>
                @endcan
            </p>
        @endif

        {{-- Numeros: embarques para los clientes, cotizaciones para la cartera --}}
        @if ($client->isCustomerStage())
            <section class="fx-card grid grid-cols-2 gap-4 p-4 tabular-nums sm:grid-cols-4">
                <a href="{{ route('embarques.index', ['client_id' => $client->id]) }}" class="group">
                    <p class="text-xs text-slate-500">Embarques activos</p>
                    <p class="mt-0.5 text-2xl font-semibold text-slate-900 group-hover:underline">{{ $client->shipments_active_count }}</p>
                </a>
                <a href="{{ route('embarques.index', ['client_id' => $client->id, 'vista' => 'retrasados']) }}" class="group">
                    <p class="text-xs text-slate-500">Retrasados</p>
                    <p @class(['mt-0.5 text-2xl font-semibold group-hover:underline', 'text-rose-700' => $client->shipments_delayed_count > 0, 'text-slate-900' => $client->shipments_delayed_count === 0])>{{ $client->shipments_delayed_count }}</p>
                </a>
                <div>
                    <p class="text-xs text-slate-500">Registrados en {{ now()->year }}</p>
                    <p class="mt-0.5 text-2xl font-semibold text-slate-900">{{ $client->shipments_year_count }}</p>
                    <p class="text-xs text-slate-500">{{ $client->shipments_count }} en total</p>
                </div>
                <div>
                    <p class="text-xs text-slate-500">Cotizaciones</p>
                    <p class="mt-0.5 text-2xl font-semibold text-slate-900">{{ $client->quotations_count }}</p>
                </div>
            </section>
        @endif

        <div class="grid gap-4 lg:grid-cols-[minmax(0,1fr)_minmax(0,1.3fr)]">
            <section class="fx-card">
                <h2 class="fx-section-title border-b border-slate-200 px-4 py-3">Datos de la cuenta</h2>
                <dl class="divide-y divide-slate-100 px-4 py-1">
                    <div class="{{ $row }}"><dt class="{{ $dt }}">RUC</dt><dd class="{{ $dd }} tabular-nums">{{ $client->ruc }}</dd></div>
                    <div class="{{ $row }}"><dt class="{{ $dt }}">Crédito</dt><dd class="{{ $dd }}">{{ $client->creditLabel() }}</dd></div>
                    <div class="{{ $row }}">
                        <dt class="{{ $dt }}">Línea de crédito</dt>
                        <dd class="{{ $dd }} tabular-nums">{{ $client->linea_credito ? $client->moneda_linea_credito.' '.number_format($client->linea_credito, 2) : 'No aplica' }}</dd>
                    </div>
                    <div class="{{ $row }}"><dt class="{{ $dt }}">Dirección fiscal</dt><dd class="{{ $dd }}">{{ $client->direccion ?: '—' }}</dd></div>
                    <div class="{{ $row }}"><dt class="{{ $dt }}">Correo</dt><dd class="{{ $dd }}">{{ $client->correo ?: '—' }}</dd></div>
                    <div class="{{ $row }}"><dt class="{{ $dt }}">Teléfono</dt><dd class="{{ $dd }}">{{ $client->telefono ?: '—' }}</dd></div>
                    @if ($client->estado !== 'activo')
                        <div class="{{ $row }}"><dt class="{{ $dt }}">Estado</dt><dd class="{{ $dd }}">Inactivo</dd></div>
                    @endif
                </dl>
            </section>

            @include('clients._contacts')
        </div>

        {{-- Cotizaciones --}}
        <section class="fx-card">
            <div class="flex items-center justify-between gap-3 border-b border-slate-200 px-4 py-3">
                <h2 class="fx-section-title">Cotizaciones <span class="font-normal text-slate-500">({{ $client->quotations_count }})</span></h2>
                @can('create', \App\Models\Quotation::class)
                    <a href="{{ route('cotizaciones.create', ['client_id' => $client->id]) }}" class="fx-btn-link-primary">+ Nueva cotización</a>
                @endcan
            </div>
            @if ($client->quotations->isEmpty())
                <p class="px-4 py-4 text-slate-500">Sin cotizaciones.</p>
            @else
                <ul class="divide-y divide-slate-100">
                    @foreach ($client->quotations as $quotation)
                        <li class="flex flex-wrap items-center justify-between gap-3 px-4 py-2.5">
                            <div class="min-w-0">
                                @can('view', $quotation)
                                    <a href="{{ route('cotizaciones.show', $quotation) }}" class="font-semibold tabular-nums text-slate-900 hover:underline">{{ $quotation->numero }}</a>
                                @else
                                    <span class="font-semibold tabular-nums text-slate-900">{{ $quotation->numero }}</span>
                                @endcan
                                <p class="text-xs text-slate-500">{{ $quotation->fecha->format('d/m/Y') }} · {{ $quotation->cargoLabel() }}{{ $quotation->routeLabel() !== '' ? ' · '.$quotation->routeLabel() : '' }} · {{ $quotation->comercial?->name }}</p>
                            </div>
                            <div class="flex items-center gap-3">
                                <span class="tabular-nums text-slate-700">{{ \App\Support\Money::formatTotals($quotation->grandTotals()) }}</span>
                                <span class="fx-badge {{ $quotation->statusBadge() }}">{{ $quotation->statusLabel() }}</span>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        @if ($client->isCustomerStage())
            <section class="fx-card">
                <h2 class="fx-section-title border-b border-slate-200 px-4 py-3">Embarques recientes</h2>
                @if ($client->shipments->isEmpty())
                    <p class="px-4 py-4 text-slate-500">Sin embarques.</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="fx-table">
                            <thead>
                                <tr>
                                    <th class="fx-th">OT / RO</th>
                                    <th class="fx-th">Tipo</th>
                                    <th class="fx-th">Ruta</th>
                                    <th class="fx-th">ETA</th>
                                    <th class="fx-th">Estado</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 bg-white">
                                @foreach ($client->shipments as $shipment)
                                    <tr>
                                        <td class="fx-td">
                                            <a href="{{ route('embarques.show', $shipment) }}" class="font-semibold text-slate-900 hover:underline">{{ $shipment->nro_orden_trabajo }}</a>
                                            <p class="text-xs text-slate-500">{{ $shipment->routing_order }}</p>
                                        </td>
                                        <td class="fx-td">{{ $shipment->tipo_carga === 'AEREO' ? 'Aéreo' : $shipment->tipo_carga }}</td>
                                        <td class="fx-td">{{ $shipment->puerto_carga }} → {{ $shipment->puerto_descarga }}</td>
                                        <td class="fx-td whitespace-nowrap">{{ $shipment->fecha_eta?->format('d/m/Y') ?? '—' }}</td>
                                        <td class="fx-td">
                                            <span class="inline-flex items-center gap-1.5">
                                                <span class="fx-status-dot {{ \App\Support\ChartPalette::stage($shipment->estado_actual)['dot'] }}"></span>
                                                {{ $shipment->estado_actual }}
                                            </span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>
        @endif

        @can('delete', $client)
            @if ($client->shipments_count === 0)
                <form method="POST" action="{{ route('clientes.destroy', $client) }}" x-data x-on:submit="if (! confirm('¿Eliminar la ficha de {{ addslashes($client->razon_social) }}? Sus cotizaciones quedan sin vínculo.')) $event.preventDefault()">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="fx-btn-link-primary text-rose-700">Eliminar ficha</button>
                </form>
            @endif
        @endcan
    </div>
</x-app-layout>

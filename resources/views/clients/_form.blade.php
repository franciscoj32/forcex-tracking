@csrf

@php
    $me = auth()->user();
    $creditCondition = old('condicion_credito', $client->condicion_credito ?? \App\Models\Client::CREDIT_CASH);
    $stage = old('etapa', $client->etapa ?? \App\Models\Client::STAGE_PROSPECT);
    $canChooseOwner = $me->isAdmin();
    $blankContact = ['nombre' => '', 'correo' => '', 'telefono' => '', 'cargo' => '', 'area' => 'comercial', 'recibe_tracking' => true, 'recibe_facturacion' => false];
    $contactRows = collect(old('contactos', [$blankContact]))
        ->map(fn ($row) => [
            'nombre' => (string) ($row['nombre'] ?? ''),
            'correo' => (string) ($row['correo'] ?? ''),
            'telefono' => (string) ($row['telefono'] ?? ''),
            'cargo' => (string) ($row['cargo'] ?? ''),
            'area' => (string) ($row['area'] ?? 'comercial'),
            'recibe_tracking' => filter_var($row['recibe_tracking'] ?? false, FILTER_VALIDATE_BOOLEAN),
            'recibe_facturacion' => filter_var($row['recibe_facturacion'] ?? false, FILTER_VALIDATE_BOOLEAN),
        ])->values()->all();
@endphp

<div class="space-y-4" x-data="{ stage: @js($stage) }">
    {{-- Etapa y responsable --}}
    @if (! $client->exists || $canChooseOwner)
        <section class="fx-card">
            <h2 class="fx-section-title border-b border-slate-200 px-4 py-3">Cartera</h2>
            <div class="grid gap-4 p-4 sm:grid-cols-2">
                @unless ($client->exists)
                    <fieldset>
                        <legend class="fx-label">Lista</legend>
                        <div class="mt-1 grid grid-cols-3 gap-2">
                            @foreach (\App\Models\Client::STAGE_LISTS as $key => [$label])
                                <label class="flex cursor-pointer items-center justify-center rounded-md border px-3 py-2 text-sm font-medium transition"
                                    :class="stage === @js($key) ? 'border-brand-600 bg-brand-50 text-brand-800' : 'border-slate-300 text-slate-600 hover:bg-slate-50'">
                                    <input type="radio" name="etapa" value="{{ $key }}" class="sr-only" x-model="stage">
                                    {{ $label }}
                                </label>
                            @endforeach
                        </div>
                        <p class="mt-1 text-xs text-slate-500" x-show="stage === 'cliente'" x-cloak>Para empresas que ya te compraron. Un prospecto pasa a Cliente solo, cuando acepta una cotización.</p>
                        <p class="mt-1 text-xs text-slate-500" x-show="stage !== 'cliente'">Puedes moverlo entre Prospecto y Seguimiento cuando quieras.</p>
                    </fieldset>
                @endunless
                @if ($canChooseOwner)
                    <div>
                        <label class="fx-label" for="comercial_id">Comercial a cargo</label>
                        <select class="fx-select" id="comercial_id" name="comercial_id">
                            @foreach ($comerciales as $comercial)
                                <option value="{{ $comercial->id }}" @selected((int) old('comercial_id', $client->comercial_id ?? $me->id) === $comercial->id)>{{ $comercial->name }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
            </div>
        </section>
    @endif

    <section class="fx-card">
        <h2 class="fx-section-title border-b border-slate-200 px-4 py-3">Datos fiscales</h2>
        <div class="grid gap-4 p-4 sm:grid-cols-2">
            <div>
                <label class="fx-label" for="razon_social">Razón social</label>
                <input class="fx-input" id="razon_social" name="razon_social" value="{{ old('razon_social', $client->razon_social) }}" required>
            </div>
            <div>
                <label class="fx-label" for="ruc">RUC (11 dígitos)</label>
                <input class="fx-input tabular-nums" id="ruc" name="ruc" inputmode="numeric" maxlength="11" pattern="\d{11}" value="{{ old('ruc', $client->ruc) }}" required>
            </div>
            <div class="sm:col-span-2">
                <label class="fx-label" for="direccion">
                    Dirección fiscal
                    <span class="font-normal text-slate-400" x-show="stage !== 'cliente'">(opcional hasta que sea cliente)</span>
                </label>
                <input class="fx-input" id="direccion" name="direccion" value="{{ old('direccion', $client->direccion) }}" :required="stage === 'cliente'">
            </div>
            <div>
                <label class="fx-label" for="correo">Correo general</label>
                <input class="fx-input" id="correo" name="correo" type="email" value="{{ old('correo', $client->correo) }}">
            </div>
            <div>
                <label class="fx-label" for="telefono">Teléfono general</label>
                <input class="fx-input" id="telefono" name="telefono" value="{{ old('telefono', $client->telefono) }}">
            </div>
            <div>
                <label class="fx-label" for="estado">Estado</label>
                <select class="fx-select" id="estado" name="estado">
                    @foreach (['activo' => 'Activo', 'inactivo' => 'Inactivo'] as $value => $label)
                        <option value="{{ $value }}" @selected(old('estado', $client->estado ?? 'activo') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
        </div>
    </section>

    <section class="fx-card" x-data="{ condition: @js($creditCondition) }">
        <h2 class="fx-section-title border-b border-slate-200 px-4 py-3">Crédito</h2>
        <div class="grid gap-4 p-4 sm:grid-cols-2 lg:grid-cols-4">
            <div>
                <label class="fx-label" for="condicion_credito">Condición</label>
                <select class="fx-select" id="condicion_credito" name="condicion_credito" x-model="condition" required>
                    <option value="contado">Pago contado</option>
                    <option value="credito">Crédito</option>
                </select>
            </div>
            <div x-show="condition === 'credito'" x-cloak>
                <label class="fx-label" for="dias_credito">Días de crédito</label>
                <select class="fx-select" id="dias_credito" name="dias_credito">
                    <option value="">Seleccionar</option>
                    @foreach (\App\Models\Client::CREDIT_DAYS_OPTIONS as $days)
                        <option value="{{ $days }}" @selected((int) old('dias_credito', $client->dias_credito) === $days)>{{ $days }} días</option>
                    @endforeach
                </select>
            </div>
            <div x-show="condition === 'credito'" x-cloak>
                <label class="fx-label" for="linea_credito">Línea de crédito</label>
                <input class="fx-input" id="linea_credito" name="linea_credito" type="number" step="0.01" min="0" value="{{ old('linea_credito', $client->linea_credito) }}">
            </div>
            <div>
                <label class="fx-label" for="moneda_linea_credito">Moneda</label>
                <select class="fx-select" id="moneda_linea_credito" name="moneda_linea_credito">
                    @foreach (\App\Models\Client::CURRENCIES as $currency)
                        <option value="{{ $currency }}" @selected(old('moneda_linea_credito', $client->moneda_linea_credito ?? 'USD') === $currency)>{{ $currency }}</option>
                    @endforeach
                </select>
            </div>
        </div>
    </section>

    {{-- Contactos al registrar (despues se agregan o editan en la ficha) --}}
    @unless ($client->exists)
        <section class="fx-card"
            x-data="{
                rows: @js($contactRows),
                blank: @js($blankContact),
                add() { this.rows.push(Object.assign({}, this.blank)); },
                remove(index) { if (this.rows.length > 1) this.rows.splice(index, 1); },
            }">
            <div class="flex items-center justify-between gap-3 border-b border-slate-200 px-4 py-3">
                <h2 class="fx-section-title">Contactos</h2>
                <span class="text-xs text-slate-500">El primero es el principal. Luego puedes agregar más en la ficha.</span>
            </div>
            <div class="space-y-4 p-4">
                <template x-for="(row, index) in rows" :key="index">
                    <div class="rounded-md border border-slate-200 p-4">
                        <div class="mb-3 flex items-center justify-between">
                            <p class="text-sm font-semibold text-slate-900" x-text="`Contacto ${index + 1}${index === 0 ? ' (principal)' : ''}`"></p>
                            <button type="button" x-show="rows.length > 1" x-on:click="remove(index)" class="text-sm font-medium text-rose-700 hover:underline">Quitar</button>
                        </div>
                        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                            <div>
                                <label class="fx-label" :for="`contact_${index}_nombre`">Nombre</label>
                                <input class="fx-input" :id="`contact_${index}_nombre`" :name="`contactos[${index}][nombre]`" x-model="row.nombre" required>
                            </div>
                            <div>
                                <label class="fx-label" :for="`contact_${index}_correo`">Correo</label>
                                <input class="fx-input" type="email" :id="`contact_${index}_correo`" :name="`contactos[${index}][correo]`" x-model="row.correo" required>
                            </div>
                            <div>
                                <label class="fx-label" :for="`contact_${index}_telefono`">Celular (para WhatsApp)</label>
                                <input class="fx-input" :id="`contact_${index}_telefono`" :name="`contactos[${index}][telefono]`" x-model="row.telefono">
                            </div>
                            <div>
                                <label class="fx-label" :for="`contact_${index}_cargo`">Cargo</label>
                                <input class="fx-input" :id="`contact_${index}_cargo`" :name="`contactos[${index}][cargo]`" x-model="row.cargo">
                            </div>
                            <div>
                                <label class="fx-label" :for="`contact_${index}_area`">Área</label>
                                <select class="fx-select" :id="`contact_${index}_area`" :name="`contactos[${index}][area]`" x-model="row.area">
                                    @foreach (\App\Models\ClientContact::AREA_LABELS as $area => $areaLabel)
                                        <option value="{{ $area }}">{{ $areaLabel }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="flex flex-col justify-end gap-2 text-sm text-slate-700">
                                <input type="hidden" :name="`contactos[${index}][recibe_tracking]`" :value="row.recibe_tracking ? 1 : 0">
                                <label class="inline-flex items-center gap-2">
                                    <input type="checkbox" x-model="row.recibe_tracking" class="rounded border-slate-300 text-brand-600 focus:ring-brand-600/30">
                                    Recibe avisos de la carga
                                </label>
                                <input type="hidden" :name="`contactos[${index}][recibe_facturacion]`" :value="row.recibe_facturacion ? 1 : 0">
                                <label class="inline-flex items-center gap-2">
                                    <input type="checkbox" x-model="row.recibe_facturacion" class="rounded border-slate-300 text-brand-600 focus:ring-brand-600/30">
                                    Recibe facturación
                                </label>
                            </div>
                        </div>
                    </div>
                </template>
                <button type="button" x-on:click="add()" class="fx-btn-link-primary" x-show="rows.length < 10">+ Agregar otro contacto</button>
            </div>
        </section>
    @endunless
</div>

<div class="sticky bottom-0 z-10 -mx-4 mt-4 flex items-center gap-2 border-t border-slate-200 bg-white px-4 py-3 sm:-mx-6 sm:px-6">
    <button class="fx-btn-primary" type="submit">{{ $client->exists ? 'Guardar cambios' : 'Registrar' }}</button>
    <a href="{{ $client->exists ? route('clientes.show', $client) : route(\App\Models\Client::STAGE_LISTS[$stage][1] ?? 'clientes.index') }}" class="fx-btn-secondary">Cancelar</a>
</div>

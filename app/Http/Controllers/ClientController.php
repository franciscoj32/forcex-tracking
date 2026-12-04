<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\ClientContact;
use App\Models\Shipment;
use App\Models\User;
use App\Services\ShipmentNotifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Cartera comercial: una sola ficha por empresa, en tres listas segun su etapa
 * (Clientes, Prospectos y Seguimiento). Ver App\Policies\ClientPolicy.
 */
class ClientController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Client::class);

        $user = $request->user();
        $stage = (string) $request->route()->parameter('etapa', Client::STAGE_CUSTOMER);
        abort_unless(in_array($stage, Client::STAGES, true), 404);

        if ($stage !== Client::STAGE_CUSTOMER) {
            Gate::authorize('viewPipeline', Client::class);
        }

        $search = trim((string) $request->query('q', ''));
        $comercialId = $user->isAdmin() ? (int) $request->query('comercial_id') : 0;
        $isPipeline = $stage !== Client::STAGE_CUSTOMER;

        $base = fn () => Client::query()
            ->visibleTo($user)
            // En Prospectos y Seguimiento el Comercial ve solo su cartera.
            ->when($comercialId > 0, fn ($query) => $query->where('comercial_id', $comercialId))
            ->when($search !== '', fn ($query) => $query->where(fn ($match) => $match
                ->where('razon_social', 'like', "%{$search}%")
                ->orWhere('ruc', 'like', "%{$search}%")));

        $clients = $base()->stage($stage)
            ->with(['comercial:id,name', 'registeredBy:id,name', 'contacts' => fn ($query) => $query->where('es_principal', true)])
            ->when($isPipeline, fn ($query) => $query->withCount('quotations')->withMax('quotations', 'fecha'))
            ->unless($isPipeline, fn ($query) => $query->withCount([
                'shipments',
                'shipments as shipments_active_count' => fn ($shipments) => $shipments->where('estado_actual', '!=', 'Finalizado'),
            ]))
            ->when($isPipeline, fn ($query) => $query->latest('updated_at'), fn ($query) => $query->orderBy('razon_social'))
            ->paginate(15)
            ->withQueryString();

        $counts = $base()->selectRaw('etapa, COUNT(*) as total')->groupBy('etapa')->pluck('total', 'etapa');
        $query = array_filter(['q' => $search, 'comercial_id' => $comercialId ?: null]);
        $tabs = collect(Client::STAGE_LISTS)
            ->filter(fn (array $list, string $key) => $key === Client::STAGE_CUSTOMER || $user->can('viewPipeline', Client::class))
            ->map(fn (array $list, string $key) => [
                'label' => $list[0],
                'count' => (int) ($counts[$key] ?? 0),
                'url' => route($list[1], $query),
                'icon' => match ($key) {
                    Client::STAGE_PROSPECT => 'search',
                    Client::STAGE_FOLLOW_UP => 'clock',
                    default => 'check-circle',
                },
            ])->all();

        return view('clients.index', [
            'clients' => $clients,
            'stage' => $stage,
            'tabs' => $tabs,
            'search' => $search,
            'comercialId' => $comercialId,
            'comerciales' => $user->isAdmin() ? $this->comerciales() : collect(),
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Client::class);

        $stage = in_array($request->query('etapa'), Client::STAGES, true) ? $request->query('etapa') : Client::STAGE_PROSPECT;
        $client = new Client(['estado' => 'activo', 'condicion_credito' => Client::CREDIT_CASH, 'moneda_linea_credito' => 'USD']);
        $client->etapa = $stage;

        return view('clients.create', ['client' => $client, 'comerciales' => $this->comerciales()]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Client::class);

        $user = $request->user();
        $stage = in_array($request->input('etapa'), Client::STAGES, true) ? $request->input('etapa') : Client::STAGE_PROSPECT;
        $data = $this->validatedData($request, $stage, null, [
            'etapa' => ['required', Rule::in(Client::STAGES)],
            'contactos' => ['required', 'array', 'min:1', 'max:10'],
        ] + self::contactRules('contactos.*.'));

        $contacts = collect($data['contactos'])->map(fn (array $contact) => self::normalizeContact($contact));
        $duplicated = $contacts->pluck('correo')->duplicates();

        if ($duplicated->isNotEmpty()) {
            return back()->withInput()->withErrors(['contactos' => 'Hay dos contactos con el mismo correo: '.$duplicated->first().'.']);
        }

        unset($data['contactos']);

        $client = DB::transaction(function () use ($data, $contacts, $user, $stage) {
            $client = new Client($data);
            $client->etapa = $stage;
            $client->registrado_por_id = $user->id;
            $client->comercial_id = $this->ownerFor($user, $data['comercial_id'] ?? null);
            // Sin aprobacion de la Gerencia.
            $client->estado_aprobacion = Client::APPROVAL_APPROVED;
            $client->aprobado_por_id = $user->id;
            $client->aprobado_en = now();
            $client->cliente_desde = $stage === Client::STAGE_CUSTOMER ? now() : null;
            $client->save();

            foreach ($contacts->values() as $index => $contact) {
                $client->contacts()->create($contact + ['es_principal' => $index === 0]);
            }

            return $client;
        });

        return redirect()->route('clientes.show', $client)
            ->with('status', $client->stageLabel().' registrado: '.$client->razon_social.'.');
    }

    public function show(Client $client): View
    {
        Gate::authorize('view', $client);

        $lastState = Shipment::TRACKING_STATES[array_key_last(Shipment::TRACKING_STATES)];

        $client->loadCount([
            'shipments',
            'quotations',
            'shipments as shipments_active_count' => fn ($query) => $query->where('estado_actual', '!=', $lastState),
            'shipments as shipments_finished_count' => fn ($query) => $query->where('estado_actual', $lastState),
            'shipments as shipments_delayed_count' => fn ($query) => $query->delayed(),
            'shipments as shipments_year_count' => fn ($query) => $query->whereYear('created_at', now()->year),
        ]);

        $client->load([
            'contacts',
            'comercial:id,name',
            'registeredBy:id,name',
            'shipments' => fn ($query) => $query->latest()->take(20),
            'quotations' => fn ($query) => $query->with(['items', 'comercial:id,name'])->latest('fecha')->latest('id')->take(10),
        ]);

        return view('clients.show', [
            'client' => $client,
            'contactAreas' => ClientContact::AREA_LABELS,
        ]);
    }

    public function edit(Client $client): View
    {
        Gate::authorize('update', $client);

        return view('clients.edit', ['client' => $client, 'comerciales' => $this->comerciales()]);
    }

    public function update(Request $request, Client $client): RedirectResponse
    {
        Gate::authorize('update', $client);

        $data = $this->validatedData($request, $client->etapa, $client);

        if ($request->user()->can('reassign', $client) && array_key_exists('comercial_id', $data)) {
            $client->comercial_id = $data['comercial_id'] ?: $client->comercial_id;
        }

        unset($data['comercial_id']);
        $client->fill($data)->save();

        return redirect()->route('clientes.show', $client)->with('status', 'Datos actualizados.');
    }

    /** Prospecto <-> Seguimiento. "Cliente" no se elige: llega con la cotizacion aceptada o la RO. */
    public function changeStage(Request $request, Client $client): RedirectResponse
    {
        Gate::authorize('changeStage', $client);

        $data = $request->validate([
            'etapa' => ['required', Rule::in(Client::OPEN_STAGES)],
        ]);

        $client->forceFill(['etapa' => $data['etapa']])->save();

        return redirect()->route('clientes.show', $client)
            ->with('status', $client->razon_social.' pasó a '.mb_strtolower($client->stageLabel()).'.');
    }

    /** Se conserva por compatibilidad: ya no hay aprobacion de la Gerencia. */
    public function approve(Request $request, Client $client): RedirectResponse
    {
        Gate::authorize('approve', $client);

        $client->forceFill([
            'estado_aprobacion' => Client::APPROVAL_APPROVED,
            'aprobado_por_id' => $request->user()->id,
            'aprobado_en' => now(),
        ])->save();

        app(ShipmentNotifier::class)->clientReviewed($client);

        return redirect()->route('clientes.show', $client)->with('status', 'Cliente aprobado.');
    }

    public function reject(Request $request, Client $client): RedirectResponse
    {
        Gate::authorize('approve', $client);

        return redirect()->route('clientes.show', $client);
    }

    public function destroy(Client $client): RedirectResponse
    {
        Gate::authorize('delete', $client);
        abort_if($client->users()->exists() || $client->shipments()->exists(), 422, 'No se puede eliminar una ficha con usuarios o embarques asociados.');

        $list = Client::STAGE_LISTS[$client->etapa][1] ?? 'clientes.index';
        $client->delete();

        return redirect()->route($list)->with('status', 'Ficha eliminada.');
    }

    /** Reglas de un contacto. Se reutilizan en ClientContactController. */
    public static function contactRules(string $prefix = ''): array
    {
        return [
            $prefix.'nombre' => ['required', 'string', 'max:255'],
            $prefix.'cargo' => ['nullable', 'string', 'max:255'],
            $prefix.'correo' => ['required', 'email', 'max:255'],
            $prefix.'telefono' => ['nullable', 'string', 'max:50'],
            $prefix.'area' => ['required', Rule::in(ClientContact::AREAS)],
            $prefix.'recibe_tracking' => ['nullable', 'boolean'],
            $prefix.'recibe_facturacion' => ['nullable', 'boolean'],
        ];
    }

    public static function normalizeContact(array $data): array
    {
        return [
            'nombre' => $data['nombre'],
            'cargo' => $data['cargo'] ?? null,
            'correo' => strtolower(trim($data['correo'])),
            'telefono' => $data['telefono'] ?? null,
            'area' => $data['area'],
            'recibe_tracking' => (bool) ($data['recibe_tracking'] ?? false),
            'recibe_facturacion' => (bool) ($data['recibe_facturacion'] ?? false),
        ];
    }

    /**
     * Mismos campos en todas las etapas. Razon social, RUC y contacto siempre;
     * la direccion fiscal es obligatoria solo en los clientes.
     */
    private function validatedData(Request $request, string $stage, ?Client $client = null, array $extraRules = []): array
    {
        $data = $request->validate($extraRules + [
            'razon_social' => ['required', 'string', 'max:255'],
            'ruc' => ['required', 'digits:11', function (string $attribute, mixed $value, \Closure $fail) use ($client) {
                $existing = Client::query()->with('comercial:id,name')->where('ruc', $value)
                    ->when($client, fn ($query) => $query->whereKeyNot($client->id))->first();

                if ($existing) {
                    $owner = $existing->comercial?->name;
                    $fail("Este RUC ya está registrado: {$existing->razon_social} ({$existing->stageLabel()}".($owner ? ", de {$owner}" : '').').');
                }
            }],
            'correo' => ['nullable', 'email', 'max:255'],
            'telefono' => ['nullable', 'string', 'max:50'],
            'direccion' => [$stage === Client::STAGE_CUSTOMER ? 'required' : 'nullable', 'string', 'max:255'],
            'estado' => ['required', 'in:activo,inactivo'],
            'condicion_credito' => ['required', Rule::in(Client::CREDIT_CONDITIONS)],
            'dias_credito' => ['nullable', 'required_if:condicion_credito,'.Client::CREDIT_TERM, 'integer', 'min:1', 'max:365'],
            'linea_credito' => ['nullable', 'numeric', 'min:0'],
            'moneda_linea_credito' => ['required', Rule::in(Client::CURRENCIES)],
            'comercial_id' => ['nullable', 'integer', Rule::in($this->comerciales()->pluck('id')->all())],
        ], [
            'ruc.digits' => 'El RUC debe tener 11 dígitos.',
            'dias_credito.required_if' => 'Indica los días de crédito.',
            'direccion.required' => 'Indica la dirección fiscal del cliente.',
            'contactos.required' => 'Agrega al menos un contacto.',
        ], [
            'contactos.*.nombre' => 'nombre del contacto',
            'contactos.*.correo' => 'correo del contacto',
            'contactos.*.area' => 'área del contacto',
            'comercial_id' => 'comercial',
        ]);

        if ($data['condicion_credito'] === Client::CREDIT_CASH) {
            $data['dias_credito'] = null;
            $data['linea_credito'] = null;
        }

        return $data;
    }

    /** Duenio de una cuenta nueva: el Comercial que la registra; la Gerencia puede elegir. */
    private function ownerFor(User $user, mixed $chosen): int
    {
        if ($user->isAdmin() && filled($chosen)) {
            return (int) $chosen;
        }

        return $user->id;
    }

    /** Comerciales activos (y la Gerencia) a quienes se puede asignar una cuenta. */
    private function comerciales()
    {
        return User::query()
            ->whereIn('role', [User::ROLE_COMERCIAL, User::ROLE_ADMIN])
            ->where('estado', User::ESTADO_ACTIVO)
            ->orderBy('name')
            ->get(['id', 'name', 'role']);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Client extends Model
{
    use HasFactory;

    public const APPROVAL_PENDING = 'pendiente';
    public const APPROVAL_APPROVED = 'aprobado';
    public const APPROVAL_REJECTED = 'rechazado';

    public const APPROVAL_STATUSES = [
        self::APPROVAL_PENDING,
        self::APPROVAL_APPROVED,
        self::APPROVAL_REJECTED,
    ];

    public const APPROVAL_LABELS = [
        self::APPROVAL_PENDING => 'Pendiente de aprobacion',
        self::APPROVAL_APPROVED => 'Aprobado',
        self::APPROVAL_REJECTED => 'Rechazado',
    ];

    /*
     | Etapas de la cartera comercial (misma ficha, mismos datos):
     | prospecto <-> seguimiento -> cliente. "Cliente" es definitivo.
     */
    public const STAGE_PROSPECT = 'prospecto';
    public const STAGE_FOLLOW_UP = 'seguimiento';
    public const STAGE_CUSTOMER = 'cliente';

    public const STAGES = [self::STAGE_CUSTOMER, self::STAGE_PROSPECT, self::STAGE_FOLLOW_UP];

    /** Etapas entre las que el Comercial mueve libremente la ficha. */
    public const OPEN_STAGES = [self::STAGE_PROSPECT, self::STAGE_FOLLOW_UP];

    public const STAGE_LABELS = [
        self::STAGE_CUSTOMER => 'Cliente',
        self::STAGE_PROSPECT => 'Prospecto',
        self::STAGE_FOLLOW_UP => 'Seguimiento',
    ];

    /** Nombre de la lista (menu) de cada etapa. */
    public const STAGE_LISTS = [
        self::STAGE_CUSTOMER => ['Clientes', 'clientes.index'],
        self::STAGE_PROSPECT => ['Prospectos', 'prospectos.index'],
        self::STAGE_FOLLOW_UP => ['Seguimiento', 'seguimiento.index'],
    ];

    public const CREDIT_CASH = 'contado';
    public const CREDIT_TERM = 'credito';

    public const CREDIT_CONDITIONS = [self::CREDIT_CASH, self::CREDIT_TERM];

    public const CREDIT_DAYS_OPTIONS = [7, 15, 30, 45, 60, 90];

    public const CURRENCIES = ['USD', 'PEN'];

    protected $fillable = [
        'razon_social',
        'ruc',
        'correo',
        'telefono',
        'direccion',
        'estado',
        'estado_aprobacion',
        'registrado_por_id',
        'aprobado_por_id',
        'aprobado_en',
        'observacion_aprobacion',
        'condicion_credito',
        'dias_credito',
        'linea_credito',
        'moneda_linea_credito',
    ];

    protected function casts(): array
    {
        return [
            'aprobado_en' => 'datetime',
            'cliente_desde' => 'datetime',
            'dias_credito' => 'integer',
            'linea_credito' => 'decimal:2',
        ];
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function shipments(): HasMany
    {
        return $this->hasMany(Shipment::class);
    }

    public function contacts(): HasMany
    {
        return $this->hasMany(ClientContact::class)
            ->orderByDesc('es_principal')
            ->orderBy('nombre');
    }

    public function registeredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'registrado_por_id')->withDefault(['name' => 'Sin registro']);
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'aprobado_por_id');
    }

    /** Comercial duenio de la cuenta. */
    public function comercial(): BelongsTo
    {
        return $this->belongsTo(User::class, 'comercial_id');
    }

    public function quotations(): HasMany
    {
        return $this->hasMany(Quotation::class);
    }

    /**
     * Fichas que el usuario puede ver:
     * - Gerencia: todas.
     * - Comercial: todos los clientes y solo sus prospectos y seguimientos.
     * - Customer y Operaciones: solo los clientes.
     */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->isAdmin()) {
            return $query;
        }

        if ($user->isComercial()) {
            return $query->where(fn (Builder $visible) => $visible
                ->where('etapa', self::STAGE_CUSTOMER)
                ->orWhere('comercial_id', $user->id));
        }

        return $query->where('etapa', self::STAGE_CUSTOMER);
    }

    public function scopeStage(Builder $query, string $stage): Builder
    {
        return $query->where('etapa', $stage);
    }

    /**
     * Clientes a los que se les puede emitir una RO: activos. Emitir la RO
     * convierte en cliente a un prospecto o seguimiento.
     */
    public function scopeOperable(Builder $query): Builder
    {
        return $query->where('estado', 'activo');
    }

    public function isCustomerStage(): bool
    {
        return $this->etapa === self::STAGE_CUSTOMER;
    }

    public function isOpenStage(): bool
    {
        return in_array($this->etapa, self::OPEN_STAGES, true);
    }

    public function stageLabel(): string
    {
        return self::STAGE_LABELS[$this->etapa] ?? ucfirst((string) $this->etapa);
    }

    public function stageBadge(): string
    {
        return match ($this->etapa) {
            self::STAGE_PROSPECT => 'bg-sky-100 text-sky-800',
            self::STAGE_FOLLOW_UP => 'bg-amber-100 text-amber-800',
            default => 'bg-green-100 text-green-800',
        };
    }

    /** Ya compro: pasa a "cliente" para siempre. */
    public function markAsCustomer(): bool
    {
        if ($this->isCustomerStage()) {
            return false;
        }

        $this->forceFill(['etapa' => self::STAGE_CUSTOMER, 'cliente_desde' => now()])->save();

        return true;
    }

    /** Datos que faltan para operar como cliente (se completan en la ficha). */
    public function missingCustomerData(): array
    {
        return array_keys(array_filter([
            'dirección fiscal' => blank($this->direccion),
        ]));
    }

    public function scopePendingApproval(Builder $query): Builder
    {
        return $query->where('estado_aprobacion', self::APPROVAL_PENDING);
    }

    public function isApproved(): bool
    {
        return $this->estado_aprobacion === self::APPROVAL_APPROVED;
    }

    public function isPendingApproval(): bool
    {
        return $this->estado_aprobacion === self::APPROVAL_PENDING;
    }

    public function isRejected(): bool
    {
        return $this->estado_aprobacion === self::APPROVAL_REJECTED;
    }

    public function canOperate(): bool
    {
        return $this->estado === 'activo';
    }

    public function approvalLabel(): string
    {
        return self::APPROVAL_LABELS[$this->estado_aprobacion] ?? ucfirst((string) $this->estado_aprobacion);
    }

    public static function creditLabelFor(?string $condition, ?int $days): string
    {
        if ($condition === self::CREDIT_TERM) {
            return $days ? "Credito {$days} dias" : 'Credito';
        }

        return 'Pago contado';
    }

    public function creditLabel(): string
    {
        return static::creditLabelFor($this->condicion_credito, $this->dias_credito);
    }

    /** Correos de los contactos que reciben los avisos de la carga. */
    public function trackingRecipientEmails(): array
    {
        $contacts = $this->relationLoaded('contacts') ? $this->contacts : $this->contacts()->get();

        return $contacts
            ->where('recibe_tracking', true)
            ->pluck('correo')
            ->filter()
            ->unique()
            ->values()
            ->all();
    }
}

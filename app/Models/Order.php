<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Enums\Role;
use App\Models\Concerns\RecordsHistory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    use RecordsHistory;

    protected $fillable = [
        'code', 'client_id', 'package_size_id', 'zone_id', 'courier_id',
        'settlement_id', 'return_request_id', 'cash_handover_id',
        'recipient_name', 'recipient_phone', 'recipient_city', 'recipient_address',
        'description', 'note', 'cod_amount', 'delivery_cost', 'return_cost',
        'status', 'delivered_at', 'returned_at', 'courier_fee', 'courier_payout_id',
    ];

    protected $appends = ['status_label'];

    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'cod_amount' => 'decimal:2',
            'delivery_cost' => 'decimal:2',
            'return_cost' => 'decimal:2',
            'courier_fee' => 'decimal:2',
            'delivered_at' => 'datetime',
            'returned_at' => 'datetime',
        ];
    }

    public function getStatusLabelAttribute(): ?string
    {
        return $this->status?->label();
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function packageSize(): BelongsTo
    {
        return $this->belongsTo(PackageSize::class);
    }

    public function zone(): BelongsTo
    {
        return $this->belongsTo(Zone::class);
    }

    public function courier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'courier_id');
    }

    public function settlement(): BelongsTo
    {
        return $this->belongsTo(Settlement::class);
    }

    public function returnRequest(): BelongsTo
    {
        return $this->belongsTo(ReturnRequest::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(OrderEvent::class)->orderBy('id');
    }

    public function refusals(): HasMany
    {
        return $this->hasMany(Refusal::class)->orderBy('id');
    }

    /** Gjendjet që i sheh menaxheri i refuzimeve: të refuzuarat dhe ato në depo për kthim. */
    public const REFUSAL_STATUSES = [OrderStatus::Refused, OrderStatus::ReturnReady];

    /** Çdo rol sheh vetëm porositë që i duhen për punën e vet. */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return match ($user->role) {
            Role::Client => $query->where('client_id', $user->client?->id),
            Role::Courier => $query->where('courier_id', $user->id),
            Role::RefusalManager => $query->whereIn('status', self::REFUSAL_STATUSES),
            default => $query,
        };
    }

    /**
     * Porositë gati për barazim financiar: të dorëzuara me para të dorëzuara në arkë,
     * ose të kthyera te klienti (për to mbahet vetëm kosto e kthimit).
     */
    public function scopeReadyForSettlement(Builder $query): Builder
    {
        return $query->whereNull('settlement_id')->where(function (Builder $q) {
            $q->where(fn ($d) => $d->where('status', OrderStatus::Delivered)->whereNotNull('cash_handover_id'))
                ->orWhere('status', OrderStatus::Returned);
        });
    }

    /** Pakot e dorëzuara për të cilat korrieri nuk është paguar ende. */
    public function scopeCourierUnpaid(Builder $query): Builder
    {
        return $query->where('status', OrderStatus::Delivered)->whereNotNull('courier_fee')->whereNull('courier_payout_id');
    }

    /** Gjendja e barazimit: e përfunduar pa barazuar, në pritje të pagesës, ose e barazuar (e mbyllur). */
    public function scopeSettlementState(Builder $query, string $state): Builder
    {
        return match ($state) {
            'unsettled' => $query->whereNull('settlement_id')->whereIn('status', [OrderStatus::Delivered, OrderStatus::Returned]),
            'pending' => $query->whereHas('settlement', fn ($s) => $s->where('status', 'pending')),
            'settled' => $query->whereHas('settlement', fn ($s) => $s->where('status', 'paid')),
        };
    }

    /** Paratë e arkëtuara që korrieri nuk i ka dorëzuar ende në arkë. */
    public function scopeCashWithCourier(Builder $query): Builder
    {
        return $query->where('status', OrderStatus::Delivered)->whereNull('cash_handover_id');
    }
}

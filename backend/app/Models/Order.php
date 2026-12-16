<?php

namespace App\Models;

use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['user_id', 'status', 'total', 'currency', 'stripe_session_id', 'stripe_payment_intent_id', 'paid_at'])]
class Order extends Model
{
    /** @use HasFactory<OrderFactory> */
    use HasFactory;

    /** Čeka uplatu (postavlja se kod kreiranja Stripe Checkout sesije). */
    public const STATUS_PENDING = 'pending';

    /** Plaćeno: backend je proverio uplatu kod Stripe-a (verify ili webhook). */
    public const STATUS_PAID = 'paid';

    /** Poslato kupcu (admin, Deo 3). */
    public const STATUS_SHIPPED = 'shipped';

    /** Otkazano ili je Stripe sesija istekla. */
    public const STATUS_CANCELLED = 'cancelled';

    /** Novac je vraćen kupcu (admin refund, Deo 3). */
    public const STATUS_REFUNDED = 'refunded';

    /** Svi dozvoljeni statusi, npr. za validaciju filtera `?status=`. */
    public const STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_PAID,
        self::STATUS_SHIPPED,
        self::STATUS_CANCELLED,
        self::STATUS_REFUNDED,
    ];

    /**
     * Podrazumevane vrednosti (da bi status bio poznat odmah posle create()).
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => self::STATUS_PENDING,
    ];

    protected function casts(): array
    {
        return [
            'total' => 'integer',
            'paid_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<OrderItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function isPaid(): bool
    {
        return $this->status === self::STATUS_PAID;
    }

    /** Novac može da se vrati samo za naplaćenu porudžbinu, i pre i posle slanja. */
    public function isRefundable(): bool
    {
        return in_array($this->status, [self::STATUS_PAID, self::STATUS_SHIPPED], true);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * Shop siparişi. Ödeme Pro gibi havale/EFT ile: alıcı açıklamaya ödeme kodunu (reference) yazar, yönetici ödemeyi görünce
 * panelden "Ödendi" der; sonra "Kargoya verildi". Her değişiklikte alıcıya sitenin bildirimi gider (App\Support\ShopOrders).
 */
class ShopOrder extends Model
{
    public const STATUS_AWAITING_PAYMENT = 'awaiting_payment';
    public const STATUS_PAID = 'paid';
    public const STATUS_SHIPPED = 'shipped';
    public const STATUS_CANCELLED = 'cancelled';

    public const STATUSES = [
        self::STATUS_AWAITING_PAYMENT => 'Ödeme bekleniyor',
        self::STATUS_PAID => 'Ödendi',
        self::STATUS_SHIPPED => 'Kargoda',
        self::STATUS_CANCELLED => 'İptal edildi',
    ];

    protected $fillable = [
        'user_id', 'reference', 'status', 'subtotal', 'discount', 'total', 'item_count',
        'customer_name', 'customer_email', 'customer_phone', 'province', 'district', 'neighborhood', 'address', 'postal_code',
        'pre_information', 'contract', 'legal_accepted_at', 'legal_accepted_ip', 'admin_note',
        'paid_at', 'shipped_at', 'cancelled_at',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2',
            'discount' => 'decimal:2',
            'total' => 'decimal:2',
            'item_count' => 'integer',
            'legal_accepted_at' => 'datetime',
            'paid_at' => 'datetime',
            'shipped_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public static function newReference(): string
    {
        do {
            $reference = 'SHP-'.Str::upper(Str::random(6));
        } while (static::query()->where('reference', $reference)->exists());

        return $reference;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(ShopOrderItem::class);
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function isAwaitingPayment(): bool
    {
        return $this->status === self::STATUS_AWAITING_PAYMENT;
    }

    public function isPaid(): bool
    {
        return $this->status === self::STATUS_PAID;
    }

    public function isShipped(): bool
    {
        return $this->status === self::STATUS_SHIPPED;
    }

    public function isCancelled(): bool
    {
        return $this->status === self::STATUS_CANCELLED;
    }

    /** 0: ödeme bekleniyor, 1: ödendi, 2: kargoda; iptalde null (sayfadaki üç adımlı çizgi için). */
    public function step(): ?int
    {
        return match ($this->status) {
            self::STATUS_AWAITING_PAYMENT => 0,
            self::STATUS_PAID => 1,
            self::STATUS_SHIPPED => 2,
            default => null,
        };
    }

    public function fullAddress(): string
    {
        return trim($this->address.', '.$this->neighborhood.', '.$this->district.' / '.$this->province, ' ,');
    }
}

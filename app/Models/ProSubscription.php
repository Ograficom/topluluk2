<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Bir Pro abonelik talebi ya da dönemi. Kullanıcı ayarlardan plan seçer, talep "pending" açılır ve bir ödeme kodu alır;
 * kullanıcı havaleyi açıklamaya bu kodu yazarak yapar, yönetici panelinde onaylanınca "active" olur ve kullanıcının
 * pro_until tarihi uzar (süresi bitmemişse kalan sürenin üstüne eklenir).
 */
class ProSubscription extends Model
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_ACTIVE = 'active';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_CANCELLED = 'cancelled';

    public const STATUSES = [
        self::STATUS_PENDING => 'Ödeme bekleniyor',
        self::STATUS_ACTIVE => 'Onaylandı',
        self::STATUS_REJECTED => 'Reddedildi',
        self::STATUS_CANCELLED => 'İptal edildi',
    ];

    public const PLANS = [
        'monthly' => 'Aylık',
        'yearly' => 'Yıllık',
    ];

    protected $fillable = ['user_id', 'plan', 'amount', 'currency', 'method', 'status', 'reference', 'payer_name'];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public static function newReference(): string
    {
        do {
            $reference = 'PRO-'.Str::upper(Str::random(6));
        } while (static::query()->where('reference', $reference)->exists());

        return $reference;
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function planLabel(): string
    {
        return self::PLANS[$this->plan] ?? $this->plan;
    }

    /** Yönetici onayı: dönem, kullanıcının süresi bitmemişse onun ucundan başlar. */
    public function approve(?User $admin = null): void
    {
        DB::transaction(function () use ($admin): void {
            $locked = static::query()->lockForUpdate()->findOrFail($this->id);
            if (! $locked->isPending()) return;
            $user = $this->user()->lockForUpdate()->first();
            $start = $user->pro_until && $user->pro_until->isFuture() ? $user->pro_until->copy() : now();
            $end = $this->plan === 'yearly' ? $start->copy()->addYear() : $start->copy()->addMonth();

            $this->forceFill([
                'status' => self::STATUS_ACTIVE,
                'starts_at' => $start,
                'ends_at' => $end,
                'approved_by' => $admin?->id,
                'ga4_activation_pending_at' => now(),
            ])->save();

            $user->forceFill(['pro_until' => $end])->save();
        });
    }

    public function reject(?string $note = null): void
    {
        $this->forceFill(['status' => self::STATUS_REJECTED, 'admin_note' => $note])->save();
    }
}

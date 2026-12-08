<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Bir siparişin satırı: ürünün sipariş anındaki adı, görseli ve fiyatı (sonradan değişse de sipariş aynı kalır). */
class ShopOrderItem extends Model
{
    protected $fillable = ['product_slug', 'name', 'category', 'image', 'unit_price', 'list_price', 'quantity', 'line_total'];

    protected function casts(): array
    {
        return [
            'unit_price' => 'decimal:2',
            'list_price' => 'decimal:2',
            'line_total' => 'decimal:2',
            'quantity' => 'integer',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(ShopOrder::class, 'shop_order_id');
    }

    public function imageUrl(): ?string
    {
        return ShopSetting::imageUrl($this->image, 'products');
    }
}

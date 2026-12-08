<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContractItem extends Model
{
    protected $fillable = [
        'contract_id', 'product_id', 'inventory_item_id', 'product_name', 'unit_price', 'days', 'deposit', 'late_fee_per_day', 'line_total',
    ];

    protected $casts = ['unit_price' => 'integer', 'deposit' => 'integer', 'late_fee_per_day' => 'integer', 'line_total' => 'integer'];

    public function contract(): BelongsTo
    {
        return $this->belongsTo(Contract::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function inventoryItem(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class);
    }
}

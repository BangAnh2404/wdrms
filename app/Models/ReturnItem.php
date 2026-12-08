<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReturnItem extends Model
{
    protected $fillable = ['return_record_id', 'inventory_item_id', 'condition', 'damage_type', 'note', 'proposed_fee', 'approved_fee'];

    protected $casts = ['proposed_fee' => 'integer', 'approved_fee' => 'integer'];

    public function returnRecord(): BelongsTo
    {
        return $this->belongsTo(ReturnRecord::class);
    }

    public function inventoryItem(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class);
    }
}

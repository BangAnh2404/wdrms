<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Promotion extends Model
{
    protected $fillable = [
        'code', 'name', 'type', 'value', 'max_discount', 'min_order', 'usage_limit', 'used_count',
        'category_id', 'starts_at', 'ends_at', 'is_active',
    ];

    protected $casts = [
        'starts_at' => 'date', 'ends_at' => 'date', 'is_active' => 'boolean',
        'value' => 'integer', 'max_discount' => 'integer', 'min_order' => 'integer',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function label(): string
    {
        return $this->type === 'percent' ? $this->value . '%' : money($this->value);
    }
}

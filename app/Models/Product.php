<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    protected $fillable = [
        'code', 'sku', 'name', 'slug', 'category_id', 'description', 'brand', 'size', 'color', 'material',
        'rental_price', 'deposit_amount', 'asset_value', 'late_fee_per_day', 'image', 'is_featured', 'status',
    ];

    protected $casts = [
        'is_featured' => 'boolean',
        'rental_price' => 'integer', 'deposit_amount' => 'integer', 'asset_value' => 'integer', 'late_fee_per_day' => 'integer',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderByDesc('is_primary');
    }

    public function items(): HasMany
    {
        return $this->hasMany(InventoryItem::class);
    }

    public function bookingItems(): HasMany
    {
        return $this->hasMany(BookingItem::class);
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('status', 'active');
    }

    public function getImageUrlAttribute(): string
    {
        return media_url($this->image) ?? asset('images/products/placeholder.svg');
    }

    public function getRentableCountAttribute(): int
    {
        return $this->items->whereNotIn('status', InventoryItem::UNRENTABLE)->count();
    }
}

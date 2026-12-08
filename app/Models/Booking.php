<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Booking extends Model
{
    /** Booking còn giữ tài sản – dùng để kiểm tra trùng lịch (BR-005). */
    public const HOLDING = ['pending', 'confirmed', 'contracted'];

    protected $fillable = [
        'code', 'customer_id', 'pickup_date', 'return_date', 'rental_days', 'subtotal', 'discount', 'total', 'deposit',
        'promotion_id', 'contact_name', 'contact_phone', 'note', 'status', 'source', 'cancel_reason',
        'created_by', 'confirmed_by', 'confirmed_at', 'cancelled_by', 'cancelled_at',
    ];

    protected $casts = [
        'pickup_date' => 'date', 'return_date' => 'date', 'confirmed_at' => 'datetime', 'cancelled_at' => 'datetime',
        'subtotal' => 'integer', 'discount' => 'integer', 'total' => 'integer', 'deposit' => 'integer',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(BookingItem::class);
    }

    public function contract(): HasOne
    {
        return $this->hasOne(Contract::class);
    }

    public function promotion(): BelongsTo
    {
        return $this->belongsTo(Promotion::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function confirmer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }

    public function canCancel(): bool
    {
        return in_array($this->status, ['pending', 'confirmed'], true);
    }

    public function canEdit(): bool
    {
        return in_array($this->status, ['pending', 'confirmed'], true);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ReturnRecord extends Model
{
    protected $fillable = [
        'code', 'contract_id', 'returned_at', 'staff_id', 'returned_by', 'late_days', 'late_fee', 'damage_fee',
        'fee_status', 'approved_by', 'approved_at', 'images', 'note',
    ];

    protected $casts = [
        'returned_at' => 'datetime', 'approved_at' => 'datetime', 'images' => 'array',
        'late_fee' => 'integer', 'damage_fee' => 'integer',
    ];

    public function contract(): BelongsTo
    {
        return $this->belongsTo(Contract::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(ReturnItem::class);
    }

    public function staff(): BelongsTo
    {
        return $this->belongsTo(User::class, 'staff_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}

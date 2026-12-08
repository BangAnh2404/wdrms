<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Handover extends Model
{
    protected $fillable = [
        'code', 'contract_id', 'handed_at', 'staff_id', 'receiver_name', 'receiver_phone', 'condition_note',
        'accessories', 'images', 'customer_confirmed',
    ];

    protected $casts = ['handed_at' => 'datetime', 'images' => 'array', 'customer_confirmed' => 'boolean'];

    public function contract(): BelongsTo
    {
        return $this->belongsTo(Contract::class);
    }

    public function staff(): BelongsTo
    {
        return $this->belongsTo(User::class, 'staff_id');
    }
}

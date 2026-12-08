<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    protected $fillable = [
        'code', 'contract_id', 'customer_id', 'type', 'amount', 'method', 'reference', 'status', 'paid_at', 'due_date', 'user_id', 'note',
    ];

    protected $casts = ['paid_at' => 'datetime', 'due_date' => 'date', 'amount' => 'integer'];

    public function contract(): BelongsTo
    {
        return $this->belongsTo(Contract::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

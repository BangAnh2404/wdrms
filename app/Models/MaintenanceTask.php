<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MaintenanceTask extends Model
{
    public const TYPES = ['cleaning' => 'Vệ sinh', 'repair' => 'Sửa chữa', 'maintenance' => 'Bảo trì định kỳ'];

    protected $fillable = [
        'code', 'inventory_item_id', 'return_record_id', 'type', 'description', 'estimated_cost', 'actual_cost',
        'assigned_to', 'start_date', 'completed_date', 'progress', 'status', 'result_note', 'created_by', 'inspected_by',
    ];

    protected $casts = [
        'start_date' => 'date', 'completed_date' => 'date', 'estimated_cost' => 'integer', 'actual_cost' => 'integer',
    ];

    public function item(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class, 'inventory_item_id');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function inspector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'inspected_by');
    }

    public function isOpen(): bool
    {
        return in_array($this->status, ['pending', 'in_progress'], true);
    }
}

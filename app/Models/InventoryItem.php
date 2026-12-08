<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InventoryItem extends Model
{
    /** Trạng thái không thể cho thuê (BR-006). */
    public const UNRENTABLE = ['repairing', 'damaged', 'lost', 'retired'];

    protected $fillable = ['product_id', 'code', 'status', 'condition_note', 'acquired_at'];

    protected $casts = ['acquired_at' => 'date'];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function statusLogs(): HasMany
    {
        return $this->hasMany(ItemStatusLog::class)->latest();
    }

    public function maintenanceTasks(): HasMany
    {
        return $this->hasMany(MaintenanceTask::class)->latest();
    }

    public function bookingItems(): HasMany
    {
        return $this->hasMany(BookingItem::class);
    }

    /** Đổi trạng thái và lưu lịch sử (FR-024, FR-055). */
    public function changeStatus(string $to, ?string $reason = null): void
    {
        $from = $this->status;
        if ($from === $to) {
            return;
        }
        $this->update(['status' => $to]);
        $this->statusLogs()->create([
            'from_status' => $from, 'to_status' => $to, 'reason' => $reason, 'user_id' => auth()->id(),
        ]);
    }
}

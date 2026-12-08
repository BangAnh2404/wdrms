<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use RuntimeException;

/**
 * Nhật ký kiểm toán – chỉ ghi thêm, không cho phép sửa/xóa (FR-070).
 */
class AuditLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'user_id', 'action', 'subject_type', 'subject_id', 'description', 'old_values', 'new_values',
        'result', 'ip_address', 'user_agent',
    ];

    protected $casts = ['old_values' => 'array', 'new_values' => 'array', 'created_at' => 'datetime'];

    protected static function booted(): void
    {
        static::updating(fn () => throw new RuntimeException('Audit log là bất biến.'));
        static::deleting(fn () => throw new RuntimeException('Không được xóa audit log.'));
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;

/** Ghi nhật ký hoạt động (FR-068, BR-018). */
class AuditService
{
    private const HIDDEN = ['password', 'remember_token', 'updated_at', 'created_at'];

    public static function log(string $action, ?Model $subject = null, ?string $description = null, ?array $old = null, ?array $new = null, string $result = 'success', ?int $userId = null): void
    {
        $request = request();
        AuditLog::create([
            'user_id' => $userId ?? auth()->id(),
            'action' => $action,
            'subject_type' => $subject ? class_basename($subject) : null,
            'subject_id' => $subject?->getKey(),
            'description' => $description,
            'old_values' => $old ? self::clean($old) : null,
            'new_values' => $new ? self::clean($new) : null,
            'result' => $result,
            'ip_address' => $request?->ip(),
            'user_agent' => substr((string) $request?->userAgent(), 0, 255),
        ]);
    }

    /** Ghi thay đổi trước/sau của một model vừa được cập nhật. */
    public static function changes(string $action, Model $model, array $original, ?string $description = null): void
    {
        $changed = array_diff_key($model->getChanges(), array_flip(self::HIDDEN));
        if (! $changed) {
            return;
        }
        $old = array_intersect_key($original, $changed);
        self::log($action, $model, $description, $old, $changed);
    }

    private static function clean(array $values): array
    {
        return array_diff_key($values, array_flip(self::HIDDEN));
    }
}

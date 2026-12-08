<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\SystemNotification;
use App\Models\User;

/** Thông báo trong hệ thống (FR-059 → FR-062). Email/SMS/Zalo có thể nối thêm tại đây. */
class NotificationService
{
    public static function toUser(?User $user, string $title, ?string $message = null, ?string $link = null, string $type = 'info'): void
    {
        if (! $user) {
            return;
        }
        SystemNotification::create(compact('title', 'message', 'link', 'type') + ['user_id' => $user->id]);
    }

    public static function toCustomer(Customer $customer, string $title, ?string $message = null, ?string $link = null, string $type = 'info'): void
    {
        self::toUser($customer->user, $title, $message, $link, $type);
    }

    /** Gửi cho mọi nhân viên có quyền $permission. */
    public static function toPermission(string $permission, string $title, ?string $message = null, ?string $link = null, string $type = 'info'): void
    {
        User::with('role.permissions')->where('status', 'active')->get()
            ->filter(fn (User $u) => $u->isStaff() && $u->hasPermission($permission) && $u->id !== auth()->id())
            ->each(fn (User $u) => self::toUser($u, $title, $message, $link, $type));
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\SystemNotification;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $notifications = SystemNotification::where('user_id', $request->user()->id)->latest()->paginate(20);
        $layout = $request->user()->isStaff() ? 'layouts.admin' : 'layouts.site';

        return view('notifications', compact('notifications', 'layout'));
    }

    public function read(Request $request, SystemNotification $notification)
    {
        abort_unless($notification->user_id === $request->user()->id, 403);
        $notification->update(['read_at' => now()]);

        return $notification->link ? redirect($notification->link) : back();
    }

    public function readAll(Request $request)
    {
        SystemNotification::where('user_id', $request->user()->id)->whereNull('read_at')->update(['read_at' => now()]);

        return back()->with('success', 'Đã đánh dấu tất cả thông báo là đã đọc.');
    }
}

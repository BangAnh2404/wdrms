<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;

/** FR-069 – chỉ xem & lọc; không có chức năng sửa/xóa (FR-070). */
class AuditLogController extends Controller
{
    public function index(Request $request)
    {
        $logs = AuditLog::with('user.role')
            ->when($request->user_id, fn ($q, $u) => $q->where('user_id', $u))
            ->when($request->action, fn ($q, $a) => $q->where('action', 'like', "$a%"))
            ->when($request->subject, fn ($q, $s) => $q->where('subject_type', $s))
            ->when($request->result, fn ($q, $r) => $q->where('result', $r))
            ->when($request->from, fn ($q, $d) => $q->whereDate('created_at', '>=', $d))
            ->when($request->to, fn ($q, $d) => $q->whereDate('created_at', '<=', $d))
            ->latest('created_at')->paginate(25)->withQueryString();
        $users = User::whereIn('id', AuditLog::select('user_id')->distinct())->orderBy('name')->get(['id', 'name']);
        $subjects = AuditLog::select('subject_type')->whereNotNull('subject_type')->distinct()->pluck('subject_type');
        $actions = AuditLog::selectRaw("SUBSTRING_INDEX(action, '.', 1) a")->distinct()->pluck('a');

        return view('admin.audit.index', compact('logs', 'users', 'subjects', 'actions'));
    }
}

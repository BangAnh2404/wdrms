<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/** Quản lý tài khoản nhân viên. Quản lý (không phải Admin) không được tạo/sửa tài khoản Administrator. */
class UserController extends Controller
{
    private function assignableRoles()
    {
        return Role::where('slug', '!=', 'customer')
            ->when(! auth()->user()->hasRole('admin'), fn ($q) => $q->where('slug', '!=', 'admin'))
            ->orderBy('id')->get();
    }

    private function guardTarget(User $user): void
    {
        abort_if($user->isCustomer(), 404);
        abort_if($user->hasRole('admin') && ! auth()->user()->hasRole('admin'), 403, 'Chỉ Administrator mới chỉnh sửa tài khoản Administrator.');
    }

    public function index(Request $request)
    {
        $users = User::with('role')->whereHas('role', fn ($q) => $q->where('slug', '!=', 'customer'))
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('name', 'like', "%$s%")->orWhere('email', 'like', "%$s%")->orWhere('phone', 'like', "%$s%")))
            ->when($request->role, fn ($q, $r) => $q->where('role_id', $r))
            ->orderBy('name')->paginate($this->perPage())->withQueryString();

        return view('admin.users.index', ['users' => $users, 'roles' => $this->assignableRoles()]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|unique:users,email',
            'phone' => ['nullable', 'regex:/^(0|\+84)[0-9]{9,10}$/', 'unique:users,phone'],
            'role_id' => ['required', Rule::in($this->assignableRoles()->pluck('id'))],
            'password' => ['required', Password::min(8)->letters()->mixedCase()->numbers()],
        ], [], ['role_id' => 'vai trò']);
        $user = User::create($data + ['status' => 'active']);
        AuditService::log('user.create', $user, "Tạo tài khoản {$user->email} ({$user->role->name})");

        return back()->with('success', 'Đã tạo tài khoản nhân viên.');
    }

    public function update(Request $request, User $user)
    {
        $this->guardTarget($user);
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'email' => ['required', 'email', Rule::unique('users')->ignore($user->id)],
            'phone' => ['nullable', 'regex:/^(0|\+84)[0-9]{9,10}$/', Rule::unique('users')->ignore($user->id)],
            'role_id' => ['required', Rule::in($this->assignableRoles()->pluck('id'))],
            'password' => ['nullable', Password::min(8)->letters()->mixedCase()->numbers()],
        ]);
        if ($user->id === auth()->id() && (int) $data['role_id'] !== $user->role_id) {
            return back()->with('error', 'Bạn không thể tự đổi vai trò của chính mình.');
        }
        if (empty($data['password'])) {
            unset($data['password']);
        }
        $original = $user->getAttributes();
        $user->update($data);
        AuditService::changes('user.update', $user, $original, "Cập nhật tài khoản {$user->email}");

        return back()->with('success', 'Đã cập nhật tài khoản.');
    }

    public function toggle(User $user)
    {
        $this->guardTarget($user);
        if ($user->id === auth()->id()) {
            return back()->with('error', 'Bạn không thể tự khóa tài khoản của mình.');
        }
        $new = $user->status === 'active' ? 'locked' : 'active';
        $user->update(['status' => $new]);
        AuditService::log('user.status', $user, ($new === 'locked' ? 'Khóa' : 'Mở khóa') . " tài khoản {$user->email}", ['status' => $user->getOriginal('status')], ['status' => $new]);

        return back()->with('success', $new === 'locked' ? 'Đã khóa tài khoản.' : 'Đã mở khóa tài khoản.');
    }
}

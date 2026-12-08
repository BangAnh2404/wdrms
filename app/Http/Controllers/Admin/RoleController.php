<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Permission;
use App\Models\Role;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** FR-006, FR-007 – ma trận phân quyền cấu hình được. */
class RoleController extends Controller
{
    public function index()
    {
        $roles = Role::with('permissions')->withCount('users')->where('slug', '!=', 'customer')->orderBy('id')->get();
        $permissions = Permission::orderBy('id')->get()->groupBy('group');

        return view('admin.roles.index', compact('roles', 'permissions'));
    }

    public function store(Request $request)
    {
        $data = $request->validate(['name' => 'required|string|max:50|unique:roles,name', 'description' => 'nullable|string|max:255']);
        $slug = Str::slug($data['name'], '_');
        abort_if(Role::where('slug', $slug)->exists(), 422, 'Vai trò đã tồn tại.');
        $role = Role::create($data + ['slug' => $slug, 'is_system' => false]);
        AuditService::log('role.create', $role, "Tạo vai trò {$role->name}");

        return back()->with('success', 'Đã tạo vai trò mới. Hãy tích chọn quyền cho vai trò.');
    }

    public function update(Request $request)
    {
        $data = $request->validate(['matrix' => 'array', 'matrix.*' => 'array', 'matrix.*.*' => 'exists:permissions,id']);
        $roles = Role::where('slug', '!=', 'admin')->where('slug', '!=', 'customer')->get();
        foreach ($roles as $role) {
            $before = $role->permissions()->pluck('key')->all();
            $role->permissions()->sync($data['matrix'][$role->id] ?? []);
            $after = $role->permissions()->pluck('key')->all();
            if ($before != $after) {
                AuditService::log('role.permissions', $role, "Cập nhật quyền vai trò {$role->name}",
                    ['removed' => array_values(array_diff($before, $after))], ['added' => array_values(array_diff($after, $before))]);
            }
        }

        return back()->with('success', 'Đã lưu ma trận phân quyền.');
    }

    public function destroy(Role $role)
    {
        if ($role->is_system || $role->users()->exists()) {
            return back()->with('error', 'Không thể xóa vai trò hệ thống hoặc vai trò đang được gán cho người dùng.');
        }
        AuditService::log('role.delete', $role, "Xóa vai trò {$role->name}");
        $role->delete();

        return back()->with('success', 'Đã xóa vai trò.');
    }
}

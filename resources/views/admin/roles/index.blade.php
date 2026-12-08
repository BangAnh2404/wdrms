@extends('layouts.admin')
@section('title', 'Vai trò & phân quyền')
@section('actions')<button class="btn btn-outline-lux" data-bs-toggle="modal" data-bs-target="#newRole"><i class="bi bi-plus-lg me-1"></i>Thêm vai trò</button>@endsection

@section('content')
<div class="alert rounded-4 small" style="background:var(--champagne-soft)"><i class="bi bi-shield-lock me-1"></i>Quyền được kiểm tra ở backend trên mọi route (middleware <code>can:</code>), không chỉ ẩn giao diện. <strong>Administrator</strong> luôn có toàn quyền. Mọi thay đổi được ghi vào nhật ký hoạt động.</div>
<form method="post" action="{{ route('admin.roles.update') }}" class="card-lux">
    @csrf @method('PUT')
    <div class="card-header">Ma trận phân quyền <button class="btn btn-lux btn-sm">Lưu thay đổi</button></div>
    <div class="table-responsive">
        <table class="table table-lux table-sm align-middle">
            <thead>
                <tr>
                    <th style="min-width:260px">Chức năng</th>
                    @foreach ($roles as $role)
                        <th class="text-center" style="min-width:110px">{{ $role->name }}<br><small class="text-muted text-lowercase fw-normal">{{ $role->users_count }} người</small>
                            @if (! $role->is_system && ! $role->users_count)
                                <button form="delRole{{ $role->id }}" class="btn btn-link btn-sm text-danger p-0"><i class="bi bi-trash"></i></button>
                            @endif
                        </th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
            @foreach ($permissions as $group => $perms)
                <tr><td colspan="{{ $roles->count() + 1 }}" class="small-caps" style="background:var(--cream)">{{ $group }}</td></tr>
                @foreach ($perms as $perm)
                    <tr>
                        <td>{{ $perm->label }}<br><code class="small text-muted">{{ $perm->key }}</code></td>
                        @foreach ($roles as $role)
                            <td class="text-center">
                                @if ($role->slug === 'admin')
                                    <i class="bi bi-check-circle-fill text-success"></i>
                                @else
                                    <input type="checkbox" class="form-check-input" name="matrix[{{ $role->id }}][]" value="{{ $perm->id }}" @checked($role->permissions->contains($perm->id))>
                                @endif
                            </td>
                        @endforeach
                    </tr>
                @endforeach
            @endforeach
            </tbody>
        </table>
    </div>
    <div class="card-body border-top text-end"><button class="btn btn-lux">Lưu ma trận phân quyền</button></div>
</form>
@foreach ($roles as $role)
    @if (! $role->is_system && ! $role->users_count)
        <form id="delRole{{ $role->id }}" method="post" action="{{ route('admin.roles.destroy', $role) }}" data-confirm="Xóa vai trò {{ $role->name }}?" data-confirm-danger>@csrf @method('DELETE')</form>
    @endif
@endforeach

<div class="modal fade" id="newRole" tabindex="-1"><div class="modal-dialog modal-dialog-centered">
    <form method="post" action="{{ route('admin.roles.store') }}" class="modal-content">@csrf
        <div class="modal-header"><h5 class="modal-title serif">Thêm vai trò</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
            <div class="mb-3"><label class="form-label required">Tên vai trò</label><input name="name" class="form-control" required placeholder="VD: Stylist"></div>
            <div><label class="form-label">Mô tả</label><input name="description" class="form-control"></div>
        </div>
        <div class="modal-footer"><button class="btn btn-lux">Tạo</button></div>
    </form>
</div></div>
@endsection

@extends('layouts.admin')
@section('title', 'Tài khoản nhân viên')
@section('actions')<button class="btn btn-lux" data-bs-toggle="modal" data-bs-target="#user0"><i class="bi bi-person-plus me-1"></i>Thêm nhân viên</button>@endsection

@section('content')
<form class="filter-bar row g-2">
    <div class="col-md-6"><input name="q" value="{{ request('q') }}" class="form-control" placeholder="Tên, email, SĐT..."></div>
    <div class="col-md-4"><select name="role" class="form-select"><option value="">Tất cả vai trò</option>@foreach ($roles as $r)<option value="{{ $r->id }}" @selected(request('role') == $r->id)>{{ $r->name }}</option>@endforeach</select></div>
    <div class="col-md-2"><button class="btn btn-lux w-100">Lọc</button></div>
</form>
<div class="card-lux">
    <div class="table-responsive">
        <table class="table table-lux">
            <thead><tr><th>Nhân viên</th><th>Liên hệ</th><th>Vai trò</th><th>Đăng nhập gần nhất</th><th>Trạng thái</th><th></th></tr></thead>
            <tbody>
            @foreach ($users as $u)
                <tr>
                    <td><div class="d-flex gap-2 align-items-center"><img src="{{ $u->avatar_url }}" width="36" height="36" class="rounded-circle" alt=""><span class="fw-600">{{ $u->name }}</span>@if($u->id === auth()->id())<span class="badge-soft badge-soft-info">Bạn</span>@endif</div></td>
                    <td class="small">{{ $u->email }}<br><span class="text-muted">{{ $u->phone }}</span></td>
                    <td><span class="badge-soft badge-soft-primary">{{ $u->role->name }}</span></td>
                    <td class="small">{{ $u->last_login_at?->format('H:i d/m/Y') ?? '—' }}</td>
                    <td>{!! status_badge('user', $u->status) !!}</td>
                    <td class="text-end text-nowrap">
                        @if (! $u->hasRole('admin') || auth()->user()->hasRole('admin'))
                            <button class="btn btn-outline-lux btn-icon btn-sm" data-bs-toggle="modal" data-bs-target="#user{{ $u->id }}"><i class="bi bi-pencil"></i></button>
                            @if ($u->id !== auth()->id())
                                <form method="post" action="{{ route('admin.users.toggle', $u) }}" class="d-inline" data-confirm="{{ $u->status === 'active' ? 'Khóa tài khoản ' . $u->name . '? Người dùng sẽ bị đăng xuất và không thể thực hiện nghiệp vụ.' : 'Mở khóa tài khoản ' . $u->name . '?' }}" @if($u->status === 'active') data-confirm-danger @endif>@csrf
                                    <button class="btn btn-icon btn-sm {{ $u->status === 'active' ? 'btn-outline-danger' : 'btn-outline-success' }}" title="{{ $u->status === 'active' ? 'Khóa' : 'Mở khóa' }}"><i class="bi {{ $u->status === 'active' ? 'bi-lock' : 'bi-unlock' }}"></i></button>
                                </form>
                            @endif
                        @endif
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $users->links() }}</div>

@foreach ($users->getCollection()->prepend(new \App\Models\User()) as $u)
<div class="modal fade" id="user{{ $u->id ?? 0 }}" tabindex="-1"><div class="modal-dialog modal-dialog-centered">
    <form method="post" action="{{ $u->exists ? route('admin.users.update', $u) : route('admin.users.store') }}" class="modal-content">@csrf @if($u->exists) @method('PUT') @endif
        <div class="modal-header"><h5 class="modal-title serif">{{ $u->exists ? 'Sửa ' . $u->name : 'Thêm nhân viên' }}</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
            <div class="mb-3"><label class="form-label required">Họ tên</label><input name="name" value="{{ $u->name }}" class="form-control" required></div>
            <div class="row g-2 mb-3">
                <div class="col-6"><label class="form-label required">Email</label><input type="email" name="email" value="{{ $u->email }}" class="form-control" required></div>
                <div class="col-6"><label class="form-label">SĐT</label><input name="phone" value="{{ $u->phone }}" class="form-control"></div>
            </div>
            <div class="mb-3"><label class="form-label required">Vai trò</label><select name="role_id" class="form-select" required>@foreach ($roles as $r)<option value="{{ $r->id }}" @selected($u->role_id === $r->id)>{{ $r->name }}</option>@endforeach</select></div>
            <div><label class="form-label {{ $u->exists ? '' : 'required' }}">Mật khẩu {{ $u->exists ? '(để trống nếu không đổi)' : '' }}</label><input type="password" name="password" class="form-control" @unless($u->exists) required @endunless><div class="form-text">Tối thiểu 8 ký tự, có chữ hoa, chữ thường và số.</div></div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-outline-lux" data-bs-dismiss="modal">Đóng</button><button class="btn btn-lux">Lưu</button></div>
    </form>
</div></div>
@endforeach
@endsection

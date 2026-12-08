@extends('layouts.admin')
@section('title', 'Khách hàng')
@section('actions')
    @can('customers.manage')<a href="{{ route('admin.customers.create') }}" class="btn btn-lux"><i class="bi bi-person-plus me-1"></i>Thêm khách hàng</a>@endcan
@endsection

@section('content')
<form class="filter-bar row g-2 align-items-end">
    <div class="col-md-5"><label class="form-label small">Tìm kiếm</label><input name="q" value="{{ request('q') }}" class="form-control" placeholder="Tên, SĐT, email, mã KH..."></div>
    <div class="col-6 col-md-2"><label class="form-label small">Trạng thái</label>
        <select name="status" class="form-select"><option value="">Tất cả</option>@foreach (config('wdrms.statuses.customer') as $k => [$l])<option value="{{ $k }}" @selected(request('status') === $k)>{{ $l }}</option>@endforeach</select>
    </div>
    <div class="col-6 col-md-2"><label class="form-label small">Sắp xếp</label>
        <select name="sort" class="form-select"><option value="">Mới nhất</option><option value="oldest" @selected(request('sort') === 'oldest')>Cũ nhất</option></select>
    </div>
    <div class="col-md-3 d-flex gap-2"><button class="btn btn-lux flex-grow-1"><i class="bi bi-funnel me-1"></i>Lọc</button><a href="{{ route('admin.customers.index') }}" class="btn btn-outline-lux">Xóa</a></div>
</form>

<div class="card-lux">
    <div class="table-responsive">
        <table class="table table-lux">
            <thead><tr><th>Mã KH</th><th>Họ tên</th><th>Liên hệ</th><th class="text-center">Booking</th><th>Ngày tạo</th><th>Tài khoản</th><th>Trạng thái</th><th></th></tr></thead>
            <tbody>
            @forelse ($customers as $c)
                <tr>
                    <td><code>{{ $c->code }}</code></td>
                    <td><a href="{{ route('admin.customers.show', $c) }}" class="fw-600">{{ $c->name }}</a></td>
                    <td class="small">{{ $c->phone }}<br><span class="text-muted">{{ $c->email }}</span></td>
                    <td class="text-center">{{ $c->bookings_count }}</td>
                    <td class="small">{{ $c->created_at->format('d/m/Y') }}</td>
                    <td>@if($c->user_id)<span class="badge-soft badge-soft-info">Online</span>@else<span class="badge-soft badge-soft-secondary">Tại quầy</span>@endif</td>
                    <td>{!! status_badge('customer', $c->status) !!}</td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('admin.customers.show', $c) }}" class="btn btn-outline-lux btn-icon btn-sm" title="Chi tiết"><i class="bi bi-eye"></i></a>
                        @can('customers.manage')<a href="{{ route('admin.customers.edit', $c) }}" class="btn btn-outline-lux btn-icon btn-sm" title="Sửa"><i class="bi bi-pencil"></i></a>@endcan
                    </td>
                </tr>
            @empty
                <tr><td colspan="8"><div class="empty-state"><i class="bi bi-people"></i>Không tìm thấy khách hàng.</div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="d-flex justify-content-between align-items-center mt-3"><small class="text-muted">Tổng {{ $customers->total() }} khách hàng</small>{{ $customers->links() }}</div>
@endsection

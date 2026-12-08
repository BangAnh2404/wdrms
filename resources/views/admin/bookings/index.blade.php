@extends('layouts.admin')
@section('title', 'Booking – Đơn đặt thuê')
@section('actions')
    <a href="{{ route('admin.bookings.calendar') }}" class="btn btn-outline-lux"><i class="bi bi-calendar3 me-1"></i>Xem lịch</a>
    @can('bookings.create')<a href="{{ route('admin.bookings.create') }}" class="btn btn-lux"><i class="bi bi-plus-lg me-1"></i>Tạo booking</a>@endcan
@endsection

@section('content')
<div class="status-tabs">
    <a href="{{ route('admin.bookings.index', request()->except('status', 'page')) }}" class="{{ ! request('status') ? 'active' : '' }}">Tất cả<span>{{ $counts->sum() }}</span></a>
    @foreach (config('wdrms.statuses.booking') as $k => [$label])
        <a href="{{ route('admin.bookings.index', ['status' => $k] + request()->except('page')) }}" class="{{ request('status') === $k ? 'active' : '' }}">{{ $label }}<span>{{ $counts[$k] ?? 0 }}</span></a>
    @endforeach
</div>
<form class="filter-bar row g-2 align-items-end">
    <input type="hidden" name="status" value="{{ request('status') }}">
    <div class="col-md-3"><label class="form-label small">Tìm kiếm</label><input name="q" value="{{ request('q') }}" class="form-control" placeholder="Mã, tên, SĐT khách..."></div>
    <div class="col-6 col-md-2"><label class="form-label small">Sản phẩm</label><select name="product" class="form-select"><option value="">Tất cả</option>@foreach ($products as $p)<option value="{{ $p->id }}" @selected(request('product') == $p->id)>{{ $p->name }}</option>@endforeach</select></div>
    <div class="col-6 col-md-2"><label class="form-label small">Nhân viên tạo</label><select name="staff" class="form-select"><option value="">Tất cả</option>@foreach ($staff as $s)<option value="{{ $s->id }}" @selected(request('staff') == $s->id)>{{ $s->name }}</option>@endforeach</select></div>
    <div class="col-6 col-md-2"><label class="form-label small">Nhận từ</label><input type="date" name="from" value="{{ request('from') }}" class="form-control"></div>
    <div class="col-6 col-md-1"><label class="form-label small">đến</label><input type="date" name="to" value="{{ request('to') }}" class="form-control"></div>
    <div class="col-md-2 d-flex gap-2"><button class="btn btn-lux flex-grow-1">Lọc</button><a href="{{ route('admin.bookings.index') }}" class="btn btn-outline-lux">Xóa</a></div>
</form>

<div class="card-lux">
    <div class="table-responsive">
        <table class="table table-lux">
            <thead><tr><th>Mã booking</th><th>Khách hàng</th><th>Trang phục</th><th>Nhận → Trả</th><th class="text-end">Tổng tiền</th><th class="text-end">Cọc</th><th>Trạng thái</th><th></th></tr></thead>
            <tbody>
            @forelse ($bookings as $b)
                <tr>
                    <td><a href="{{ route('admin.bookings.show', $b) }}" class="fw-600">{{ $b->code }}</a><br><small class="text-muted">{{ $b->source === 'online' ? 'Website' : 'Tại quầy' }} · {{ $b->created_at->format('d/m H:i') }}</small></td>
                    <td>{{ $b->customer->name }}<br><small class="text-muted">{{ $b->customer->phone }}</small></td>
                    <td class="small" style="max-width:220px">{{ $b->items->pluck('product.name')->unique()->implode(', ') }} <span class="text-muted">({{ $b->items->count() }})</span></td>
                    <td class="small text-nowrap">{{ fdate($b->pickup_date) }} → {{ fdate($b->return_date) }}<br><span class="text-muted">{{ $b->rental_days }} ngày</span></td>
                    <td class="text-end fw-600">{{ money($b->total) }}</td>
                    <td class="text-end small">{{ money($b->deposit) }}</td>
                    <td>{!! status_badge('booking', $b->status) !!}</td>
                    <td class="text-end text-nowrap">
                        @if ($b->status === 'pending')
                            @can('bookings.confirm')<form method="post" action="{{ route('admin.bookings.confirm', $b) }}" class="d-inline" data-confirm="Xác nhận booking {{ $b->code }}? Tài sản sẽ được giữ chỗ.">@csrf<button class="btn btn-champagne btn-sm">Xác nhận</button></form>@endcan
                        @endif
                        <a href="{{ route('admin.bookings.show', $b) }}" class="btn btn-outline-lux btn-icon btn-sm"><i class="bi bi-eye"></i></a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="8"><div class="empty-state"><i class="bi bi-journal-x"></i>Không có booking phù hợp.</div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="d-flex justify-content-between align-items-center mt-3"><small class="text-muted">Tổng {{ $bookings->total() }} booking</small>{{ $bookings->links() }}</div>
@endsection

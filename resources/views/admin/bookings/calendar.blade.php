@extends('layouts.admin')
@section('title', 'Lịch đặt thuê')
@section('actions')
    <div class="btn-group">
        @foreach (['day' => 'Ngày', 'week' => 'Tuần', 'month' => 'Tháng'] as $v => $l)
            <a href="{{ route('admin.bookings.calendar', ['view' => $v, 'date' => $date->toDateString()] + request()->only('product', 'status')) }}" class="btn btn-sm {{ $view === $v ? 'btn-lux' : 'btn-outline-lux' }}">{{ $l }}</a>
        @endforeach
        <a href="{{ route('admin.bookings.index') }}" class="btn btn-sm btn-outline-lux">Danh sách</a>
    </div>
@endsection

@section('content')
@php
    $step = ['day' => 'addDay', 'week' => 'addWeek', 'month' => 'addMonth'][$view];
    $back = ['day' => 'subDay', 'week' => 'subWeek', 'month' => 'subMonth'][$view];
    $title = match ($view) { 'day' => $date->translatedFormat('l, d/m/Y'), 'week' => fdate($start) . ' – ' . fdate($end), default => 'Tháng ' . $date->format('m/Y') };
@endphp
<div class="filter-bar d-flex flex-wrap gap-2 align-items-center justify-content-between">
    <div class="d-flex align-items-center gap-2">
        <a href="{{ route('admin.bookings.calendar', ['view' => $view, 'date' => $date->copy()->$back()->toDateString()] + request()->only('product', 'status')) }}" class="btn btn-outline-lux btn-icon"><i class="bi bi-chevron-left"></i></a>
        <a href="{{ route('admin.bookings.calendar', ['view' => $view] + request()->only('product', 'status')) }}" class="btn btn-outline-lux btn-sm">Hôm nay</a>
        <a href="{{ route('admin.bookings.calendar', ['view' => $view, 'date' => $date->copy()->$step()->toDateString()] + request()->only('product', 'status')) }}" class="btn btn-outline-lux btn-icon"><i class="bi bi-chevron-right"></i></a>
        <h4 class="mb-0 ms-2">{{ $title }}</h4>
    </div>
    <form class="d-flex gap-2">
        <input type="hidden" name="view" value="{{ $view }}"><input type="hidden" name="date" value="{{ $date->toDateString() }}">
        <select name="product" class="form-select form-select-sm" onchange="this.form.submit()"><option value="">Tất cả sản phẩm</option>@foreach ($products as $p)<option value="{{ $p->id }}" @selected(request('product') == $p->id)>{{ $p->name }}</option>@endforeach</select>
        <select name="status" class="form-select form-select-sm" onchange="this.form.submit()"><option value="">Tất cả trạng thái</option>@foreach (config('wdrms.statuses.booking') as $k => [$l])@if($k !== 'cancelled')<option value="{{ $k }}" @selected(request('status') === $k)>{{ $l }}</option>@endif @endforeach</select>
    </form>
</div>

@if ($view === 'day')
    <div class="card-lux">
        <div class="card-header">Hoạt động trong ngày</div>
        <div class="table-responsive">
            <table class="table table-lux">
                <thead><tr><th>Booking</th><th>Khách hàng</th><th>Sự kiện hôm nay</th><th>Tài sản</th><th>Trạng thái</th></tr></thead>
                <tbody>
                @forelse ($bookings as $b)
                    <tr>
                        <td><a href="{{ route('admin.bookings.show', $b) }}" class="fw-600">{{ $b->code }}</a></td>
                        <td>{{ $b->customer->name }}<br><small class="text-muted">{{ $b->customer->phone }}</small></td>
                        <td>
                            @if ($b->pickup_date->isSameDay($date))<span class="badge-soft badge-soft-primary"><i class="bi bi-box-arrow-up-right"></i> Giao đồ</span>
                            @elseif ($b->return_date->isSameDay($date))<span class="badge-soft badge-soft-warning"><i class="bi bi-arrow-return-left"></i> Hạn trả</span>
                            @else<span class="badge-soft badge-soft-secondary">Đang thuê</span>@endif
                        </td>
                        <td class="small">{{ $b->items->map(fn ($i) => $i->inventoryItem?->code)->filter()->implode(', ') }}</td>
                        <td>{!! status_badge('booking', $b->status) !!}</td>
                    </tr>
                @empty
                    <tr><td colspan="5"><div class="empty-state"><i class="bi bi-calendar"></i>Không có lịch trong ngày.</div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
@else
    <div class="cal-grid">
        @foreach (['T2', 'T3', 'T4', 'T5', 'T6', 'T7', 'CN'] as $d)<div class="cal-h">{{ $d }}</div>@endforeach
        @for ($d = $start->copy(); $d->lte($end); $d->addDay())
            @php
                $dayBookings = $bookings->filter(fn ($b) => $d->between($b->pickup_date, $b->return_date));
                $limit = $view === 'week' ? 20 : 4;
            @endphp
            <div class="cal-d {{ $view === 'month' && $d->month !== $date->month ? 'other' : '' }} {{ $d->isToday() ? 'today' : '' }}" style="{{ $view === 'week' ? 'min-height:360px' : '' }}">
                <a href="{{ route('admin.bookings.calendar', ['view' => 'day', 'date' => $d->toDateString()]) }}" class="num text-decoration-none">{{ $d->day }}</a>
                @foreach ($dayBookings->take($limit) as $b)
                    <a href="{{ route('admin.bookings.show', $b) }}" class="cal-ev {{ $b->status }}" title="{{ $b->code }} · {{ $b->customer->name }} · {{ $b->items->pluck('product.name')->implode(', ') }}">
                        @if ($b->pickup_date->isSameDay($d))<span class="pick">▶</span>@elseif ($b->return_date->isSameDay($d))<span class="pick">◀</span>@endif
                        {{ \Illuminate\Support\Str::words($b->customer->name, 2, '') }} · {{ $b->items->first()?->product?->code }}
                    </a>
                @endforeach
                @if ($dayBookings->count() > $limit)<small class="text-muted">+{{ $dayBookings->count() - $limit }} khác</small>@endif
            </div>
        @endfor
    </div>
    <div class="d-flex gap-3 flex-wrap mt-3 small">
        <span><span class="cal-ev pending d-inline">&nbsp;</span> Chờ xác nhận</span>
        <span><span class="cal-ev confirmed d-inline">&nbsp;</span> Đã xác nhận</span>
        <span><span class="cal-ev contracted d-inline">&nbsp;</span> Đã lập hợp đồng</span>
        <span><span class="cal-ev completed d-inline">&nbsp;</span> Hoàn tất</span>
        <span class="text-muted">▶ ngày nhận · ◀ ngày trả</span>
    </div>
@endif
@endsection

@extends('layouts.admin')
@section('title', 'Dashboard')
@section('breadcrumb')<span class="text-muted">Xin chào {{ auth()->user()->name }} · {{ now()->translatedFormat('l, d/m/Y') }}</span>@endsection
@section('actions')
    @can('reports.view')<a href="{{ route('admin.reports.index') }}" class="btn btn-outline-lux btn-sm"><i class="bi bi-bar-chart me-1"></i>Báo cáo</a>@endcan
    @can('bookings.view')<a href="{{ route('admin.bookings.calendar') }}" class="btn btn-lux btn-sm"><i class="bi bi-calendar3 me-1"></i>Lịch thuê</a>@endcan
@endsection

@section('content')
<div class="row g-3 mb-4">
    @can('payments.view')
    <div class="col-sm-6 col-xl-3"><div class="stat-card tone-champ"><div class="ic"><i class="bi bi-cash-coin"></i></div><div class="label">Doanh thu tháng {{ now()->format('m') }}</div><div class="value">{{ money($stats['revenue_month']) }}</div><div class="sub">Hôm nay: {{ money($stats['revenue_today']) }}</div></div></div>
    @endcan
    <div class="col-sm-6 col-xl-3"><a href="{{ route('admin.bookings.index', ['status' => 'pending']) }}" class="text-decoration-none"><div class="stat-card tone-blush"><div class="ic"><i class="bi bi-hourglass-split"></i></div><div class="label">Booking chờ xác nhận</div><div class="value">{{ $stats['pending_bookings'] }}</div><div class="sub">Cần xử lý sớm</div></div></a></div>
    <div class="col-sm-6 col-xl-3"><div class="stat-card tone-sky"><div class="ic"><i class="bi bi-file-earmark-check"></i></div><div class="label">Hợp đồng đang thuê</div><div class="value">{{ $stats['active_contracts'] }}</div><div class="sub text-danger">{{ $stats['overdue'] }} hợp đồng quá hạn trả</div></div></div>
    <div class="col-sm-6 col-xl-3"><div class="stat-card tone-sage"><div class="ic"><i class="bi bi-box-seam"></i></div><div class="label">Tài sản sẵn sàng</div><div class="value">{{ $stats['available_items'] }}<small class="fs-6 text-muted"> / {{ $stats['total_items'] }}</small></div><div class="sub">{{ $stats['maintenance_open'] }} nhiệm vụ vệ sinh/sửa chữa</div></div></div>
</div>

@if ($stats['refunds_pending'] || $stats['fees_pending'] || $stats['overdue'])
<div class="d-flex flex-wrap gap-2 mb-4">
    @if ($stats['overdue'])<a href="{{ route('admin.debts.index', ['status' => 'overdue']) }}" class="badge-soft badge-soft-danger text-decoration-none py-2 px-3"><i class="bi bi-alarm me-1"></i>{{ $stats['overdue'] }} hợp đồng quá hạn trả đồ</a>@endif
    @if ($stats['fees_pending'])<a href="{{ route('admin.returns.index', ['fee_status' => 'pending']) }}" class="badge-soft badge-soft-warning text-decoration-none py-2 px-3">{{ $stats['fees_pending'] }} khoản phí hư hỏng chờ duyệt</a>@endif
    @if ($stats['refunds_pending'])<a href="{{ route('admin.refunds.index', ['status' => 'pending']) }}" class="badge-soft badge-soft-warning text-decoration-none py-2 px-3">{{ $stats['refunds_pending'] }} yêu cầu hoàn tiền chờ duyệt</a>@endif
</div>
@endif

<div class="row g-3 mb-4">
    <div class="col-xl-8">
        <div class="card-lux h-100">
            <div class="card-header">Doanh thu & booking 6 tháng gần nhất</div>
            <div class="card-body"><canvas id="revChart" height="120"></canvas></div>
        </div>
    </div>
    <div class="col-xl-4">
        <div class="card-lux h-100">
            <div class="card-header">Tình trạng tài sản</div>
            <div class="card-body"><canvas id="itemChart" height="200"></canvas></div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-6">
        <div class="card-lux h-100">
            <div class="card-header">Sắp giao đồ (7 ngày) <i class="bi bi-box-arrow-up-right text-champagne"></i></div>
            <ul class="list-group list-group-flush">
                @forelse ($upcomingHandovers as $c)
                    <li class="list-group-item d-flex justify-content-between align-items-center px-4">
                        <div><a href="{{ route('admin.contracts.show', $c) }}" class="fw-600">{{ $c->code }}</a> · {{ $c->customer->name }}<br><small class="text-muted"><i class="bi bi-calendar-event me-1"></i>{{ fdate($c->start_date) }} ({{ $c->start_date->diffForHumans() }})</small></div>
                        {!! status_badge('contract', $c->status) !!}
                    </li>
                @empty
                    <li class="list-group-item empty-state py-4"><i class="bi bi-calendar-check"></i>Không có lịch giao trong 7 ngày tới</li>
                @endforelse
            </ul>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card-lux h-100">
            <div class="card-header">Sắp đến hạn / quá hạn trả <i class="bi bi-arrow-return-left text-champagne"></i></div>
            <ul class="list-group list-group-flush">
                @forelse ($upcomingReturns as $c)
                    <li class="list-group-item d-flex justify-content-between align-items-center px-4">
                        <div><a href="{{ route('admin.contracts.show', $c) }}" class="fw-600">{{ $c->code }}</a> · {{ $c->customer->name }}<br><small class="{{ $c->end_date->isPast() && ! $c->end_date->isToday() ? 'text-danger' : 'text-muted' }}"><i class="bi bi-alarm me-1"></i>Hạn trả {{ fdate($c->end_date) }}</small></div>
                        @can('returns.manage')<a href="{{ route('admin.returns.create', $c) }}" class="btn btn-outline-lux btn-sm">Nhận trả</a>@endcan
                    </li>
                @empty
                    <li class="list-group-item empty-state py-4"><i class="bi bi-emoji-smile"></i>Không có đơn sắp đến hạn</li>
                @endforelse
            </ul>
        </div>
    </div>
    <div class="col-12">
        <div class="card-lux">
            <div class="card-header">Booking mới nhất <a href="{{ route('admin.bookings.index') }}" class="small text-decoration-none">Xem tất cả</a></div>
            <div class="table-responsive">
                <table class="table table-lux">
                    <thead><tr><th>Mã</th><th>Khách hàng</th><th>Thời gian thuê</th><th>Nguồn</th><th class="text-end">Tổng tiền</th><th>Trạng thái</th></tr></thead>
                    <tbody>
                    @foreach ($latestBookings as $b)
                        <tr>
                            <td><a href="{{ route('admin.bookings.show', $b) }}" class="fw-600">{{ $b->code }}</a></td>
                            <td>{{ $b->customer->name }}<br><small class="text-muted">{{ $b->customer->phone }}</small></td>
                            <td class="small">{{ fdate($b->pickup_date) }} → {{ fdate($b->return_date) }}</td>
                            <td class="small">{{ $b->source === 'online' ? 'Website' : 'Tại cửa hàng' }}</td>
                            <td class="text-end">{{ money($b->total) }}</td>
                            <td>{!! status_badge('booking', $b->status) !!}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
Chart.defaults.font.family = "'Be Vietnam Pro', sans-serif";
Chart.defaults.color = '#9A8B84';
new Chart(document.getElementById('revChart'), {
    data: {
        labels: @json($chart['labels']),
        datasets: [
            { type: 'bar', label: 'Doanh thu (₫)', data: @json($chart['revenue']), backgroundColor: '#E8C7CB', borderRadius: 8, yAxisID: 'y' },
            { type: 'line', label: 'Số booking', data: @json($chart['bookings']), borderColor: '#D6B98C', backgroundColor: '#D6B98C', tension: .4, yAxisID: 'y1' }
        ]
    },
    options: {
        plugins: { legend: { position: 'bottom' }, tooltip: { callbacks: { label: c => c.dataset.label + ': ' + Number(c.raw).toLocaleString('vi-VN') } } },
        scales: {
            y: { grid: { color: '#F1EAE4' }, ticks: { callback: v => (v / 1e6) + 'tr' } },
            y1: { position: 'right', grid: { display: false }, beginAtZero: true, ticks: { precision: 0 } },
            x: { grid: { display: false } }
        }
    }
});
@php $labels = collect(config('wdrms.statuses.item'))->map(fn ($s) => $s[0]); @endphp
new Chart(document.getElementById('itemChart'), {
    type: 'doughnut',
    data: {
        labels: @json($itemStatus->keys()->map(fn ($k) => $labels[$k] ?? $k)->values()),
        datasets: [{ data: @json($itemStatus->values()), backgroundColor: ['#55443E', '#D6B98C', '#E8C7CB', '#A9B89A', '#9DB4C8', '#E3A869', '#C0636D', '#3A2F2B', '#CFC6C0'], borderWidth: 2, borderColor: '#fff' }]
    },
    options: { cutout: '65%', plugins: { legend: { position: 'bottom', labels: { boxWidth: 10 } } } }
});
</script>
@endpush

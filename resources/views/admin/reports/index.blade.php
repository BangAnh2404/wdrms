@extends('layouts.admin')
@section('title', 'Báo cáo & thống kê')
@section('actions')
    <button onclick="window.print()" class="btn btn-outline-lux btn-sm no-print"><i class="bi bi-file-pdf me-1"></i>In / PDF</button>
    @can('reports.export')
        <div class="dropdown no-print">
            <button class="btn btn-lux btn-sm dropdown-toggle" data-bs-toggle="dropdown"><i class="bi bi-download me-1"></i>Xuất Excel (CSV)</button>
            <ul class="dropdown-menu dropdown-menu-end">
                @foreach (['revenue' => 'Doanh thu theo kỳ', 'products' => 'Doanh thu theo sản phẩm', 'categories' => 'Doanh thu theo nhóm', 'bookings' => 'Thống kê đơn thuê', 'customers' => 'Khách hàng giá trị cao'] as $t => $l)
                    <li><a class="dropdown-item" href="{{ route('admin.reports.export', ['type' => $t] + request()->only('from', 'to', 'group')) }}">{{ $l }}</a></li>
                @endforeach
            </ul>
        </div>
    @endcan
@endsection

@section('content')
<form class="filter-bar row g-2 align-items-end no-print">
    <div class="col-6 col-md-3"><label class="form-label small">Từ ngày</label><input type="date" name="from" value="{{ $from->toDateString() }}" class="form-control"></div>
    <div class="col-6 col-md-3"><label class="form-label small">Đến ngày</label><input type="date" name="to" value="{{ $to->toDateString() }}" class="form-control"></div>
    <div class="col-6 col-md-3"><label class="form-label small">Nhóm theo</label><select name="group" class="form-select">@foreach (['day' => 'Ngày', 'month' => 'Tháng', 'year' => 'Năm'] as $k => $l)<option value="{{ $k }}" @selected($group === $k)>{{ $l }}</option>@endforeach</select></div>
    <div class="col-6 col-md-3"><button class="btn btn-lux w-100"><i class="bi bi-arrow-repeat me-1"></i>Xem báo cáo</button></div>
</form>

@can('payments.view')
<div class="row g-3 mb-3">
    <div class="col-md-3"><div class="stat-card tone-champ"><div class="ic"><i class="bi bi-graph-up-arrow"></i></div><div class="label">Doanh thu kỳ</div><div class="value fs-5">{{ money($revenueTotal) }}</div></div></div>
    <div class="col-md-3"><div class="stat-card tone-blush"><div class="ic"><i class="bi bi-journal-check"></i></div><div class="label">Booking tạo mới</div><div class="value">{{ $bookingStats['total'] }}</div><div class="sub">{{ $bookingStats['confirmed'] }} đã xác nhận · {{ $bookingStats['cancelled'] }} hủy</div></div></div>
    <div class="col-md-3"><div class="stat-card tone-sky"><div class="ic"><i class="bi bi-person-plus"></i></div><div class="label">Khách hàng mới</div><div class="value">{{ $customerStats['new'] }}</div><div class="sub">{{ $customerStats['returning'] }} khách quay lại / {{ $customerStats['total'] }}</div></div></div>
    <div class="col-md-3"><div class="stat-card tone-sage"><div class="ic"><i class="bi bi-percent"></i></div><div class="label">Tỷ lệ hủy</div><div class="value">{{ $bookingStats['total'] ? round($bookingStats['cancelled'] / $bookingStats['total'] * 100, 1) : 0 }}%</div></div></div>
</div>

<div class="row g-3 mb-3">
    <div class="col-lg-8">
        <div class="card-lux h-100"><div class="card-header">Doanh thu theo {{ ['day' => 'ngày', 'month' => 'tháng', 'year' => 'năm'][$group] }}</div><div class="card-body"><canvas id="rev" height="130"></canvas></div></div>
    </div>
    <div class="col-lg-4">
        <div class="card-lux h-100"><div class="card-header">Doanh thu theo nhóm sản phẩm</div><div class="card-body"><canvas id="cat" height="220"></canvas></div></div>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-lg-7">
        <div class="card-lux h-100">
            <div class="card-header">Doanh thu theo sản phẩm (hợp đồng đã kích hoạt)</div>
            <div class="table-responsive" style="max-height:380px">
                <table class="table table-lux"><thead><tr><th>Sản phẩm</th><th class="text-center">Lượt thuê</th><th class="text-end">Doanh thu</th></tr></thead><tbody>
                @forelse ($byProduct as $r)<tr><td>{{ $r['name'] }} <small class="text-muted">{{ $r['code'] }}</small></td><td class="text-center">{{ $r['count'] }}</td><td class="text-end fw-600">{{ money($r['revenue']) }}</td></tr>
                @empty<tr><td colspan="3" class="text-center text-muted py-4">Không có dữ liệu</td></tr>@endforelse
                </tbody></table>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card-lux h-100">
            <div class="card-header">Thống kê đơn thuê</div>
            <div class="card-body"><canvas id="bk" height="220"></canvas></div>
        </div>
    </div>
</div>
@endcan

<div class="row g-3">
    <div class="col-lg-6">
        <div class="card-lux h-100">
            <div class="card-header">Sản phẩm được thuê nhiều nhất</div>
            <table class="table table-lux"><thead><tr><th>Sản phẩm</th><th class="text-center">Lượt</th><th class="text-center">Tần suất / chiếc</th></tr></thead><tbody>
                @foreach ($productStats['most'] as $p)<tr><td>{{ $p->name }}</td><td class="text-center fw-600">{{ $p->rent_count }}</td><td class="text-center">{{ $p->frequency }}</td></tr>@endforeach
            </tbody></table>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card-lux h-100">
            <div class="card-header">Sản phẩm ít được thuê</div>
            <table class="table table-lux"><thead><tr><th>Sản phẩm</th><th class="text-center">Lượt</th><th class="text-center">Số chiếc</th></tr></thead><tbody>
                @foreach ($productStats['least'] as $p)<tr><td>{{ $p->name }}</td><td class="text-center">{{ $p->rent_count }}</td><td class="text-center">{{ $p->items_count }}</td></tr>@endforeach
            </tbody></table>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card-lux h-100">
            <div class="card-header">Đang bảo trì / vệ sinh ({{ $productStats['maintenance']->count() }})</div>
            <ul class="list-group list-group-flush">@forelse ($productStats['maintenance'] as $i)<li class="list-group-item d-flex justify-content-between"><span><code>{{ $i->code }}</code> {{ $i->product->name }}</span>{!! status_badge('item', $i->status) !!}</li>@empty<li class="list-group-item text-muted small">Không có</li>@endforelse</ul>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card-lux h-100">
            <div class="card-header">Hư hỏng / thất lạc ({{ $productStats['damaged']->count() }})</div>
            <ul class="list-group list-group-flush">@forelse ($productStats['damaged'] as $i)<li class="list-group-item d-flex justify-content-between"><span><code>{{ $i->code }}</code> {{ $i->product->name }}</span>{!! status_badge('item', $i->status) !!}</li>@empty<li class="list-group-item text-muted small">Không có</li>@endforelse</ul>
        </div>
    </div>
    @can('payments.view')
    <div class="col-12">
        <div class="card-lux">
            <div class="card-header">Khách hàng có giá trị giao dịch cao</div>
            <table class="table table-lux"><thead><tr><th>#</th><th>Khách hàng</th><th>SĐT</th><th class="text-center">Hợp đồng</th><th class="text-end">Giá trị giao dịch</th></tr></thead><tbody>
                @foreach ($customerStats['top'] as $r)
                    <tr><td>{{ $loop->iteration }}</td><td>@if($r['customer'])<a href="{{ route('admin.customers.show', $r['customer']) }}">{{ $r['customer']->name }}</a>@endif</td><td class="small">{{ $r['customer']?->phone }}</td><td class="text-center">{{ $r['contracts'] }}</td><td class="text-end fw-600">{{ money($r['total']) }}</td></tr>
                @endforeach
            </tbody></table>
        </div>
    </div>
    @endcan
</div>
@endsection

@push('scripts')
@can('payments.view')
<script>
Chart.defaults.font.family = "'Be Vietnam Pro', sans-serif"; Chart.defaults.color = '#9A8B84';
var fmt = v => Number(v).toLocaleString('vi-VN') + ' ₫';
new Chart(document.getElementById('rev'), {
    type: 'bar',
    data: { labels: @json(array_keys($period)), datasets: [
        { label: 'Tiền thuê', data: @json(array_column($period, 'rental')), backgroundColor: '#E8C7CB', borderRadius: 6, stack: 's' },
        { label: 'Phí phát sinh', data: @json(array_column($period, 'fee')), backgroundColor: '#D6B98C', borderRadius: 6, stack: 's' }
    ] },
    options: { plugins: { legend: { position: 'bottom' }, tooltip: { callbacks: { label: c => c.dataset.label + ': ' + fmt(c.raw) } } }, scales: { x: { stacked: true, grid: { display: false } }, y: { stacked: true, grid: { color: '#F1EAE4' }, ticks: { callback: v => (v / 1e6) + 'tr' } } } }
});
new Chart(document.getElementById('cat'), {
    type: 'doughnut',
    data: { labels: @json($byCategory->pluck('name')), datasets: [{ data: @json($byCategory->pluck('revenue')), backgroundColor: ['#55443E', '#D6B98C', '#E8C7CB', '#A9B89A', '#9DB4C8', '#E3A869', '#C0636D', '#CFC6C0'], borderColor: '#fff', borderWidth: 2 }] },
    options: { cutout: '60%', plugins: { legend: { position: 'bottom', labels: { boxWidth: 10 } }, tooltip: { callbacks: { label: c => c.label + ': ' + fmt(c.raw) } } } }
});
new Chart(document.getElementById('bk'), {
    type: 'bar',
    data: { labels: ['Tổng đơn', 'Đã xác nhận', 'Đang thuê', 'Hoàn tất', 'Đã hủy', 'Quá hạn'], datasets: [{ data: @json(array_values($bookingStats)), backgroundColor: ['#CFC6C0', '#9DB4C8', '#D6B98C', '#A9B89A', '#E8C7CB', '#C0636D'], borderRadius: 6 }] },
    options: { indexAxis: 'y', plugins: { legend: { display: false } }, scales: { x: { grid: { color: '#F1EAE4' }, ticks: { precision: 0 } }, y: { grid: { display: false } } } }
});
</script>
@endcan
@endpush

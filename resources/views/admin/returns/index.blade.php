@extends('layouts.admin')
@section('title', 'Giao nhận & trả đồ')

@section('content')
<div class="card-lux mb-4">
    <div class="card-header">Đang cho thuê – chờ nhận trả ({{ $due->count() }})</div>
    <div class="table-responsive">
        <table class="table table-lux">
            <thead><tr><th>Hợp đồng</th><th>Khách hàng</th><th class="text-center">Số món</th><th>Hạn trả</th><th>Tình trạng</th><th></th></tr></thead>
            <tbody>
            @forelse ($due as $c)
                @php $late = $c->end_date->lt(today()); @endphp
                <tr>
                    <td><a href="{{ route('admin.contracts.show', $c) }}" class="fw-600">{{ $c->code }}</a></td>
                    <td>{{ $c->customer->name }}<br><small class="text-muted">{{ $c->customer->phone }}</small></td>
                    <td class="text-center">{{ $c->items->count() }}</td>
                    <td>{{ fdate($c->end_date) }}</td>
                    <td>@if($late)<span class="badge-soft badge-soft-danger">Quá hạn {{ $c->end_date->diffInDays(today()) }} ngày</span>@elseif($c->end_date->isToday())<span class="badge-soft badge-soft-warning">Hạn hôm nay</span>@else<span class="badge-soft badge-soft-info">Còn {{ today()->diffInDays($c->end_date) }} ngày</span>@endif</td>
                    <td class="text-end"><a href="{{ route('admin.returns.create', $c) }}" class="btn btn-lux btn-sm"><i class="bi bi-arrow-return-left me-1"></i>Nhận trả</a></td>
                </tr>
            @empty
                <tr><td colspan="6"><div class="empty-state"><i class="bi bi-check2-all"></i>Không có đơn đang chờ trả.</div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="d-flex justify-content-between align-items-center mb-2">
    <h4 class="mb-0">Phiếu trả đồ</h4>
    <div class="status-tabs mb-0">
        <a href="{{ route('admin.returns.index') }}" class="{{ ! request('fee_status') ? 'active' : '' }}">Tất cả</a>
        @foreach (config('wdrms.statuses.fee') as $k => [$l])<a href="{{ route('admin.returns.index', ['fee_status' => $k]) }}" class="{{ request('fee_status') === $k ? 'active' : '' }}">{{ $l }}</a>@endforeach
    </div>
</div>
<div class="card-lux">
    <div class="table-responsive">
        <table class="table table-lux">
            <thead><tr><th>Mã phiếu</th><th>Hợp đồng</th><th>Khách hàng</th><th>Thời gian trả</th><th class="text-center">Trễ</th><th class="text-end">Phí trễ</th><th class="text-end">Phí hư hỏng</th><th>Phí</th><th></th></tr></thead>
            <tbody>
            @forelse ($records as $r)
                <tr>
                    <td class="fw-600">{{ $r->code }}</td>
                    <td><a href="{{ route('admin.contracts.show', $r->contract) }}">{{ $r->contract->code }}</a></td>
                    <td>{{ $r->contract->customer->name }}</td>
                    <td class="small">{{ $r->returned_at->format('H:i d/m/Y') }}<br><span class="text-muted">{{ $r->staff?->name }}</span></td>
                    <td class="text-center">{{ $r->late_days }}</td>
                    <td class="text-end">{{ money($r->late_fee) }}</td>
                    <td class="text-end">{{ money($r->damage_fee) }}</td>
                    <td>{!! status_badge('fee', $r->fee_status) !!}</td>
                    <td><a href="{{ route('admin.returns.show', $r) }}" class="btn btn-outline-lux btn-icon btn-sm"><i class="bi bi-eye"></i></a></td>
                </tr>
            @empty
                <tr><td colspan="9"><div class="empty-state"><i class="bi bi-inbox"></i>Chưa có phiếu trả.</div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $records->links() }}</div>
@endsection

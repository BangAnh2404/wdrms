@extends('layouts.admin')
@section('title', 'Hợp đồng thuê')

@section('content')
<div class="status-tabs">
    <a href="{{ route('admin.contracts.index', request()->except('status', 'page')) }}" class="{{ ! request('status') ? 'active' : '' }}">Tất cả<span>{{ $counts->sum() }}</span></a>
    @foreach (config('wdrms.statuses.contract') as $k => [$label])
        <a href="{{ route('admin.contracts.index', ['status' => $k] + request()->except('page')) }}" class="{{ request('status') === $k ? 'active' : '' }}">{{ $label }}<span>{{ $counts[$k] ?? 0 }}</span></a>
    @endforeach
</div>
<form class="filter-bar row g-2 align-items-end">
    <input type="hidden" name="status" value="{{ request('status') }}">
    <div class="col-md-6"><label class="form-label small">Mã hợp đồng / khách hàng / số điện thoại</label><input name="q" value="{{ request('q') }}" class="form-control"></div>
    <div class="col-md-3"><label class="form-label small">Ngày lập</label><input type="date" name="date" value="{{ request('date') }}" class="form-control"></div>
    <div class="col-md-3 d-flex gap-2"><button class="btn btn-lux flex-grow-1">Tìm</button><a href="{{ route('admin.contracts.index') }}" class="btn btn-outline-lux">Xóa</a></div>
</form>
<div class="card-lux">
    <div class="table-responsive">
        <table class="table table-lux">
            <thead><tr><th>Mã HĐ</th><th>Khách hàng</th><th>Thời gian thuê</th><th>Giao / Trả</th><th class="text-end">Tổng thanh toán</th><th class="text-end">Còn lại</th><th class="text-end">Cọc đã nộp</th><th>Trạng thái</th></tr></thead>
            <tbody>
            @forelse ($contracts as $c)
                <tr>
                    <td><a href="{{ route('admin.contracts.show', $c) }}" class="fw-600">{{ $c->code }}</a><br><small class="text-muted">{{ $c->created_at->format('d/m/Y') }}</small></td>
                    <td>{{ $c->customer->name }}<br><small class="text-muted">{{ $c->customer->phone }}</small></td>
                    <td class="small text-nowrap">{{ fdate($c->start_date) }} → {{ fdate($c->end_date) }}</td>
                    <td class="small">
                        <i class="bi {{ $c->isHandedOver() ? 'bi-check-circle-fill text-success' : 'bi-circle text-muted' }}"></i> Giao
                        <i class="bi {{ $c->isReturned() ? 'bi-check-circle-fill text-success' : 'bi-circle text-muted' }} ms-2"></i> Trả
                    </td>
                    <td class="text-end">{{ money($c->totalPayable()) }}</td>
                    <td class="text-end {{ $c->balance() ? 'text-danger fw-600' : '' }}">{{ money($c->balance()) }}</td>
                    <td class="text-end small">{{ money($c->depositPaid()) }} / {{ money($c->deposit) }}</td>
                    <td>{!! status_badge('contract', $c->status) !!}</td>
                </tr>
            @empty
                <tr><td colspan="8"><div class="empty-state"><i class="bi bi-file-earmark"></i>Không có hợp đồng.</div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $contracts->links() }}</div>
@endsection

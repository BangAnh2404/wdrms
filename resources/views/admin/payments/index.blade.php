@extends('layouts.admin')
@section('title', 'Thanh toán')
@section('actions')
    @can('payments.create')<a href="{{ route('admin.payments.create') }}" class="btn btn-lux"><i class="bi bi-plus-lg me-1"></i>Ghi nhận thanh toán</a>@endcan
@endsection

@section('content')
<form class="filter-bar row g-2 align-items-end">
    <div class="col-md-3"><label class="form-label small">Tìm kiếm</label><input name="q" value="{{ request('q') }}" class="form-control" placeholder="Mã GD, mã HĐ, khách hàng..."></div>
    <div class="col-6 col-md-2"><label class="form-label small">Loại</label><select name="type" class="form-select"><option value="">Tất cả</option>@foreach (config('wdrms.payment_types') as $k => $l)<option value="{{ $k }}" @selected(request('type') === $k)>{{ $l }}</option>@endforeach</select></div>
    <div class="col-6 col-md-2"><label class="form-label small">Phương thức</label><select name="method" class="form-select"><option value="">Tất cả</option>@foreach (config('wdrms.payment_methods') as $k => $l)<option value="{{ $k }}" @selected(request('method') === $k)>{{ $l }}</option>@endforeach</select></div>
    <div class="col-6 col-md-1"><label class="form-label small">Trạng thái</label><select name="status" class="form-select"><option value="">—</option>@foreach (config('wdrms.statuses.payment') as $k => [$l])<option value="{{ $k }}" @selected(request('status') === $k)>{{ $l }}</option>@endforeach</select></div>
    <div class="col-6 col-md-1"><label class="form-label small">Từ</label><input type="date" name="from" value="{{ request('from') }}" class="form-control"></div>
    <div class="col-6 col-md-1"><label class="form-label small">Đến</label><input type="date" name="to" value="{{ request('to') }}" class="form-control"></div>
    <div class="col-md-2 d-flex gap-2"><button class="btn btn-lux flex-grow-1">Lọc</button><a href="{{ route('admin.payments.index') }}" class="btn btn-outline-lux">Xóa</a></div>
</form>
<div class="alert rounded-4 small" style="background:var(--champagne-soft)">Tổng giao dịch thành công theo bộ lọc: <strong>{{ money($sum) }}</strong></div>
<div class="card-lux">
    <div class="table-responsive">
        <table class="table table-lux">
            <thead><tr><th>Mã GD</th><th>Hợp đồng</th><th>Khách hàng</th><th>Loại</th><th>Phương thức</th><th>Thời gian</th><th>Người thu</th><th class="text-end">Số tiền</th><th>TT</th><th></th></tr></thead>
            <tbody>
            @forelse ($payments as $p)
                <tr>
                    <td class="fw-600">{{ $p->code }}</td>
                    <td><a href="{{ route('admin.contracts.show', $p->contract) }}">{{ $p->contract->code }}</a></td>
                    <td>{{ $p->customer->name }}</td>
                    <td>{{ config('wdrms.payment_types.' . $p->type) }}</td>
                    <td class="small">{{ config('wdrms.payment_methods.' . $p->method) }}<br><span class="text-muted">{{ $p->reference }}</span></td>
                    <td class="small">{{ $p->paid_at->format('H:i d/m/Y') }}</td>
                    <td class="small">{{ $p->user?->name }}</td>
                    <td class="text-end fw-600">{{ money($p->amount) }}</td>
                    <td>{!! status_badge('payment', $p->status) !!}</td>
                    <td><a href="{{ route('admin.payments.receipt', $p) }}" target="_blank" class="btn btn-outline-lux btn-icon btn-sm" title="Biên nhận"><i class="bi bi-receipt"></i></a></td>
                </tr>
            @empty
                <tr><td colspan="10"><div class="empty-state"><i class="bi bi-cash"></i>Không có giao dịch.</div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $payments->links() }}</div>
@endsection

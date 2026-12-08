@extends('layouts.admin')
@section('title', 'Công nợ')

@section('content')
<div class="row g-3 mb-3">
    <div class="col-6 col-md-3"><div class="stat-card tone-champ"><div class="label mt-0">Tổng phải thu</div><div class="value fs-5">{{ money($totals['due']) }}</div></div></div>
    <div class="col-6 col-md-3"><div class="stat-card tone-sage"><div class="label mt-0">Đã thu</div><div class="value fs-5">{{ money($totals['paid']) }}</div></div></div>
    <div class="col-6 col-md-3"><div class="stat-card tone-blush"><div class="label mt-0">Còn nợ</div><div class="value fs-5 text-danger">{{ money($totals['balance']) }}</div></div></div>
    <div class="col-6 col-md-3"><div class="stat-card tone-sky"><div class="label mt-0">Cọc chưa thu đủ</div><div class="value fs-5">{{ money($totals['deposit_missing']) }}</div></div></div>
</div>
<div class="status-tabs">
    <a href="{{ route('admin.debts.index') }}" class="{{ ! request('status') && ! request('all') ? 'active' : '' }}">Còn nợ</a>
    @foreach (config('wdrms.statuses.debt') as $k => [$l])<a href="{{ route('admin.debts.index', ['status' => $k, 'all' => 1]) }}" class="{{ request('status') === $k ? 'active' : '' }}">{{ $l }}</a>@endforeach
</div>
<div class="card-lux">
    <div class="table-responsive">
        <table class="table table-lux">
            <thead><tr><th>Hợp đồng</th><th>Khách hàng</th><th>Hạn thanh toán / trả</th><th class="text-end">Phải trả</th><th class="text-end">Đã trả</th><th class="text-end">Còn nợ</th><th class="text-end">Cọc thiếu</th><th>Trạng thái</th><th></th></tr></thead>
            <tbody>
            @forelse ($contracts as $c)
                <tr>
                    <td><a href="{{ route('admin.contracts.show', $c) }}" class="fw-600">{{ $c->code }}</a><br>{!! status_badge('contract', $c->status) !!}</td>
                    <td>{{ $c->customer->name }}<br><small class="text-muted">{{ $c->customer->phone }}</small></td>
                    <td class="small">{{ fdate($c->payments->whereNotNull('due_date')->first()?->due_date ?? $c->end_date) }}</td>
                    <td class="text-end">{{ money($c->totalPayable()) }}</td>
                    <td class="text-end">{{ money($c->paidAmount()) }}</td>
                    <td class="text-end fw-600 text-danger">{{ money($c->balance()) }}</td>
                    <td class="text-end small">{{ money($c->depositRemaining()) }}</td>
                    <td>{!! status_badge('debt', $c->debt_status) !!}</td>
                    <td>@can('payments.create')<a href="{{ route('admin.payments.create', ['contract' => $c->id]) }}" class="btn btn-champagne btn-sm">Thu</a>@endcan</td>
                </tr>
            @empty
                <tr><td colspan="9"><div class="empty-state"><i class="bi bi-emoji-smile"></i>Không có công nợ.</div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

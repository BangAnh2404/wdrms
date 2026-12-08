@extends('account._layout')
@section('title', 'Lịch sử thanh toán')

@section('account')
<h3 class="mb-3">Lịch sử thanh toán</h3>
<div class="card-lux mb-4">
    <div class="table-responsive">
        <table class="table table-lux">
            <thead><tr><th>Mã giao dịch</th><th>Hợp đồng</th><th>Loại</th><th>Phương thức</th><th>Thời gian</th><th class="text-end">Số tiền</th><th>Trạng thái</th></tr></thead>
            <tbody>
            @forelse ($payments as $p)
                <tr>
                    <td class="fw-600">{{ $p->code }}</td>
                    <td><a href="{{ route('account.contracts.show', $p->contract) }}">{{ $p->contract->code }}</a></td>
                    <td>{{ config('wdrms.payment_types.' . $p->type) }}</td>
                    <td class="small">{{ config('wdrms.payment_methods.' . $p->method) }}</td>
                    <td class="small">{{ $p->paid_at->format('H:i d/m/Y') }}</td>
                    <td class="text-end fw-600">{{ money($p->amount) }}</td>
                    <td>{!! status_badge('payment', $p->status) !!}</td>
                </tr>
            @empty
                <tr><td colspan="7"><div class="empty-state"><i class="bi bi-receipt"></i>Chưa có giao dịch.</div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mb-4">{{ $payments->links() }}</div>

<h5 class="serif">Hoàn tiền</h5>
<div class="card-lux">
    <div class="table-responsive">
        <table class="table table-lux">
            <thead><tr><th>Mã</th><th>Hợp đồng</th><th>Loại</th><th>Lý do</th><th class="text-end">Số tiền</th><th>Trạng thái</th></tr></thead>
            <tbody>
            @forelse ($refunds as $r)
                <tr><td>{{ $r->code }}</td><td>{{ $r->contract->code }}</td><td class="small">{{ config('wdrms.refund_types.' . $r->type) }}</td><td class="small">{{ $r->reason }}</td><td class="text-end">{{ money($r->amount) }}</td><td>{!! status_badge('refund', $r->status) !!}</td></tr>
            @empty
                <tr><td colspan="6" class="text-center text-muted small py-4">Không có khoản hoàn tiền.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

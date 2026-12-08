@extends('account._layout')
@section('title', 'Tài khoản của tôi')

@section('account')
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3"><div class="stat-card tone-blush"><div class="ic"><i class="bi bi-journal-bookmark"></i></div><div class="label">Tổng booking</div><div class="value">{{ $stats['bookings'] }}</div></div></div>
    <div class="col-6 col-md-3"><div class="stat-card tone-champ"><div class="ic"><i class="bi bi-file-earmark-text"></i></div><div class="label">Hợp đồng đang mở</div><div class="value">{{ $stats['active'] }}</div></div></div>
    <div class="col-6 col-md-3"><div class="stat-card tone-sage"><div class="ic"><i class="bi bi-check2-circle"></i></div><div class="label">Đã hoàn tất</div><div class="value">{{ $stats['completed'] }}</div></div></div>
    <div class="col-6 col-md-3"><div class="stat-card tone-sky"><div class="ic"><i class="bi bi-wallet2"></i></div><div class="label">Đã chi tiêu</div><div class="value" style="font-size:1.15rem">{{ money($stats['spent']) }}</div></div></div>
</div>

@foreach ($activeContracts as $contract)
    <div class="card-lux mb-3">
        <div class="card-header">
            <span>Hợp đồng {{ $contract->code }}</span>{!! status_badge('contract', $contract->status) !!}
        </div>
        <div class="card-body">
            <div class="row g-3 align-items-center">
                <div class="col-md-8">
                    <div class="small text-muted">Thời gian thuê</div>
                    <div class="fw-600">{{ fdate($contract->start_date) }} → {{ fdate($contract->end_date) }}</div>
                    @if ($contract->status === 'pending_confirmation' && ! $contract->customer_accepted_at)
                        <div class="alert alert-warning small mt-2 mb-0 py-2"><i class="bi bi-pen me-1"></i>Hợp đồng đang chờ bạn xác nhận điều khoản.</div>
                    @endif
                    @if ($contract->depositRemaining())
                        <div class="small text-danger mt-2">Cần đặt cọc thêm {{ money($contract->depositRemaining()) }}</div>
                    @endif
                </div>
                <div class="col-md-4 text-md-end"><a href="{{ route('account.contracts.show', $contract) }}" class="btn btn-lux btn-sm">Xem hợp đồng</a></div>
            </div>
        </div>
    </div>
@endforeach

<div class="card-lux">
    <div class="card-header">Booking gần đây <a href="{{ route('account.bookings.index') }}" class="small font-sans text-decoration-none">Xem tất cả</a></div>
    <div class="table-responsive">
        <table class="table table-lux">
            <thead><tr><th>Mã</th><th>Sản phẩm</th><th>Thời gian</th><th class="text-end">Tổng tiền</th><th>Trạng thái</th></tr></thead>
            <tbody>
            @forelse ($bookings as $b)
                <tr>
                    <td><a href="{{ route('account.bookings.show', $b) }}" class="fw-600">{{ $b->code }}</a></td>
                    <td class="small">{{ $b->items->pluck('product.name')->unique()->implode(', ') }}</td>
                    <td class="small">{{ fdate($b->pickup_date) }} → {{ fdate($b->return_date) }}</td>
                    <td class="text-end">{{ money($b->total) }}</td>
                    <td>{!! status_badge('booking', $b->status) !!}</td>
                </tr>
            @empty
                <tr><td colspan="5"><div class="empty-state"><i class="bi bi-bag-heart"></i>Bạn chưa có booking nào. <a href="{{ route('site.catalog') }}">Khám phá bộ sưu tập</a></div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

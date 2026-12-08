@extends('account._layout')
@section('title', 'Booking ' . $booking->code)

@section('account')
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div><a href="{{ route('account.bookings.index') }}" class="small text-muted text-decoration-none"><i class="bi bi-arrow-left"></i> Booking của tôi</a><h3 class="mb-0">Booking {{ $booking->code }}</h3></div>
    <div class="d-flex gap-2 align-items-center">
        {!! status_badge('booking', $booking->status) !!}
        @if ($booking->canCancel())
            <form method="post" action="{{ route('account.bookings.cancel', $booking) }}" data-confirm="Bạn chắc chắn muốn hủy booking này? Tài sản giữ chỗ sẽ được giải phóng." data-confirm-title="Hủy booking" data-confirm-input="reason" data-confirm-placeholder="Lý do hủy..." data-confirm-danger data-confirm-button="Hủy booking">@csrf
                <button class="btn btn-outline-danger btn-sm"><i class="bi bi-x-circle me-1"></i>Hủy booking</button>
            </form>
        @endif
        @if ($booking->contract)<a href="{{ route('account.contracts.show', $booking->contract) }}" class="btn btn-lux btn-sm">Xem hợp đồng</a>@endif
    </div>
</div>
@include('partials.contract-stepper', ['contract' => $booking->contract, 'booking' => $booking])
<div class="row g-3">
    <div class="col-md-7">
        <div class="card-lux">
            <div class="card-header">Trang phục đã chọn</div>
            <div class="card-body">
                @foreach ($booking->items as $it)
                    <div class="d-flex gap-3 align-items-center {{ ! $loop->last ? 'border-bottom pb-3 mb-3' : '' }}">
                        <img src="{{ $it->product->image_url }}" class="rounded-3" style="width:60px;height:78px;object-fit:cover" alt="">
                        <div class="flex-grow-1"><div class="fw-600">{{ $it->product->name }}</div><div class="small text-muted">{{ money($it->unit_price) }} × {{ $it->days }} ngày · Size {{ $it->product->size }}</div></div>
                        <div class="fw-600">{{ money($it->line_total) }}</div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
    <div class="col-md-5">
        <div class="card-lux">
            <div class="card-header">Thông tin đơn</div>
            <div class="card-body">
                <dl class="kv mb-3">
                    <dt>Ngày nhận</dt><dd>{{ fdate($booking->pickup_date) }}</dd>
                    <dt>Ngày trả</dt><dd>{{ fdate($booking->return_date) }}</dd>
                    <dt>Người liên hệ</dt><dd>{{ $booking->contact_name }} · {{ $booking->contact_phone }}</dd>
                    <dt>Ghi chú</dt><dd>{{ $booking->note ?: '—' }}</dd>
                </dl>
                <div class="money-box">
                    <div class="row-line"><span>Tiền thuê</span><span>{{ money($booking->subtotal) }}</span></div>
                    <div class="row-line"><span>Giảm giá {{ $booking->promotion ? '(' . $booking->promotion->code . ')' : '' }}</span><span class="text-success">− {{ money($booking->discount) }}</span></div>
                    <div class="row-line total"><span>Tổng tiền thuê</span><span>{{ money($booking->total) }}</span></div>
                    <div class="row-line"><span>Tiền cọc</span><span>{{ money($booking->deposit) }}</span></div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

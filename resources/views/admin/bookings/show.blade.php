@extends('layouts.admin')
@section('title', 'Booking ' . $booking->code)
@section('breadcrumb')<a href="{{ route('admin.bookings.index') }}">Booking</a> <span class="mx-1">/</span> {{ $booking->code }}@endsection
@section('actions')
    @if ($booking->canEdit())
        @can('bookings.create')<a href="{{ route('admin.bookings.edit', $booking) }}" class="btn btn-outline-lux btn-sm"><i class="bi bi-pencil me-1"></i>Sửa</a>@endcan
    @endif
    @if ($booking->canCancel())
        @can('bookings.cancel')
            <form method="post" action="{{ route('admin.bookings.cancel', $booking) }}" data-confirm="Hủy booking {{ $booking->code }}? Tài sản giữ chỗ sẽ được giải phóng." data-confirm-title="Hủy booking" data-confirm-input="reason" data-confirm-placeholder="Lý do hủy (bắt buộc)..." data-confirm-danger data-confirm-button="Hủy booking">@csrf<button class="btn btn-outline-danger btn-sm"><i class="bi bi-x-circle me-1"></i>Hủy</button></form>
        @endcan
    @endif
    @if ($booking->status === 'pending')
        @can('bookings.confirm')
            <form method="post" action="{{ route('admin.bookings.confirm', $booking) }}" data-confirm="Xác nhận booking? Khách hàng sẽ nhận được thông báo.">@csrf<button class="btn btn-champagne btn-sm"><i class="bi bi-check2-circle me-1"></i>Xác nhận booking</button></form>
        @endcan
    @endif
    @if ($booking->status === 'confirmed' && ! $booking->contract)
        @can('contracts.manage')
            <form method="post" action="{{ route('admin.contracts.store', $booking) }}" data-confirm="Sinh hợp đồng tự động từ booking này?">@csrf<button class="btn btn-lux btn-sm"><i class="bi bi-file-earmark-plus me-1"></i>Sinh hợp đồng</button></form>
        @endcan
    @endif
    @if ($booking->contract)<a href="{{ route('admin.contracts.show', $booking->contract) }}" class="btn btn-lux btn-sm"><i class="bi bi-file-earmark-text me-1"></i>Hợp đồng {{ $booking->contract->code }}</a>@endif
@endsection

@section('content')
@include('partials.contract-stepper', ['contract' => $booking->contract])
<div class="row g-3">
    <div class="col-lg-8">
        <div class="card-lux mb-3">
            <div class="card-header">Trang phục & tài sản được phân bổ {!! status_badge('booking', $booking->status) !!}</div>
            <div class="table-responsive">
                <table class="table table-lux">
                    <thead><tr><th>Sản phẩm</th><th>Mã tài sản</th><th>Tình trạng hiện tại</th><th class="text-end">Đơn giá</th><th class="text-end">Thành tiền</th></tr></thead>
                    <tbody>
                    @foreach ($booking->items as $it)
                        <tr>
                            <td><div class="d-flex gap-2 align-items-center"><img src="{{ $it->product->image_url }}" class="thumb" alt="">{{ $it->product->name }}</div></td>
                            <td>@if($it->inventoryItem)<a href="{{ route('admin.inventory.show', $it->inventoryItem) }}"><code>{{ $it->inventoryItem->code }}</code></a>@else<span class="text-danger">Chưa phân bổ</span>@endif</td>
                            <td>{!! $it->inventoryItem ? status_badge('item', $it->inventoryItem->status) : '' !!}</td>
                            <td class="text-end small">{{ money($it->unit_price) }} × {{ $it->days }}</td>
                            <td class="text-end fw-600">{{ money($it->line_total) }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @if ($booking->cancel_reason)<div class="alert alert-secondary rounded-4"><strong>Lý do hủy:</strong> {{ $booking->cancel_reason }} ({{ $booking->cancelled_at?->format('H:i d/m/Y') }})</div>@endif
    </div>
    <div class="col-lg-4">
        <div class="card-lux mb-3">
            <div class="card-header">Khách hàng</div>
            <div class="card-body">
                <a href="{{ route('admin.customers.show', $booking->customer) }}" class="fw-600 fs-6">{{ $booking->customer->name }}</a> {!! $booking->customer->isRestricted() ? status_badge('customer', 'restricted') : '' !!}
                <div class="small text-muted">{{ $booking->customer->code }} · {{ $booking->customer->phone }}</div>
                <hr>
                <dl class="kv small">
                    <dt>Liên hệ</dt><dd>{{ $booking->contact_name }} · {{ $booking->contact_phone }}</dd>
                    <dt>Ngày nhận</dt><dd>{{ fdate($booking->pickup_date) }}</dd>
                    <dt>Ngày trả</dt><dd>{{ fdate($booking->return_date) }} ({{ $booking->rental_days }} ngày)</dd>
                    <dt>Nguồn</dt><dd>{{ $booking->source === 'online' ? 'Website' : 'Tại cửa hàng' }}</dd>
                    <dt>Người tạo</dt><dd>{{ $booking->creator?->name ?? 'Khách hàng' }}</dd>
                    <dt>Xác nhận</dt><dd>{{ $booking->confirmer?->name ?? '—' }} {{ $booking->confirmed_at?->format('H:i d/m') }}</dd>
                    <dt>Ghi chú</dt><dd>{{ $booking->note ?: '—' }}</dd>
                </dl>
            </div>
        </div>
        <div class="card-lux">
            <div class="card-header">Giá đã chốt</div>
            <div class="card-body">
                <div class="money-box">
                    <div class="row-line"><span>Tiền thuê</span><span>{{ money($booking->subtotal) }}</span></div>
                    <div class="row-line"><span>Giảm giá {{ $booking->promotion ? '(' . $booking->promotion->code . ')' : '' }}</span><span class="text-success">− {{ money($booking->discount) }}</span></div>
                    <div class="row-line total"><span>Tổng tiền thuê</span><span>{{ money($booking->total) }}</span></div>
                    <div class="row-line"><span>Tiền cọc yêu cầu</span><span>{{ money($booking->deposit) }}</span></div>
                </div>
                <p class="small text-muted mt-2 mb-0"><i class="bi bi-lock me-1"></i>Giá được lưu tại thời điểm tạo/xác nhận và không đổi khi bảng giá thay đổi (BR-008).</p>
            </div>
        </div>
    </div>
</div>
@endsection

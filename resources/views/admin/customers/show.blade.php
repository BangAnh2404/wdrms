@extends('layouts.admin')
@section('title', $customer->name)
@section('breadcrumb')<a href="{{ route('admin.customers.index') }}">Khách hàng</a> <span class="mx-1">/</span> {{ $customer->code }}@endsection
@section('actions')
    @can('bookings.create')<a href="{{ route('admin.bookings.create', ['customer_id' => $customer->id]) }}" class="btn btn-champagne btn-sm"><i class="bi bi-plus-lg me-1"></i>Tạo booking</a>@endcan
    @can('customers.manage')<a href="{{ route('admin.customers.edit', $customer) }}" class="btn btn-outline-lux btn-sm"><i class="bi bi-pencil me-1"></i>Sửa</a>@endcan
    @can('customers.restrict')
        @if ($customer->isRestricted())
            <form method="post" action="{{ route('admin.customers.restrict', $customer) }}" data-confirm="Gỡ hạn chế giao dịch cho khách hàng này?">@csrf<button class="btn btn-outline-success btn-sm"><i class="bi bi-unlock me-1"></i>Gỡ hạn chế</button></form>
        @else
            <form method="post" action="{{ route('admin.customers.restrict', $customer) }}" data-confirm="Khách hàng sẽ không thể tạo giao dịch thuê mới." data-confirm-title="Hạn chế giao dịch" data-confirm-input="reason" data-confirm-danger>@csrf<button class="btn btn-outline-danger btn-sm"><i class="bi bi-slash-circle me-1"></i>Hạn chế</button></form>
        @endif
    @endcan
@endsection

@section('content')
@if ($customer->isRestricted())
    <div class="alert alert-danger rounded-4"><i class="bi bi-slash-circle me-1"></i><strong>Đang bị hạn chế giao dịch:</strong> {{ $customer->restricted_reason }} — bởi {{ $customer->restrictedBy?->name }} lúc {{ $customer->restricted_at?->format('H:i d/m/Y') }}</div>
@endif
<div class="row g-3">
    <div class="col-lg-4">
        <div class="card-lux mb-3">
            <div class="card-body text-center">
                <img src="https://ui-avatars.com/api/?background=E8C7CB&color=55443E&size=96&name={{ urlencode($customer->name) }}" class="rounded-circle mb-2" alt="">
                <h4 class="mb-0">{{ $customer->name }}</h4>
                <code>{{ $customer->code }}</code>
                <div class="mt-2">{!! status_badge('customer', $customer->status) !!} @if($customer->user_id)<span class="badge-soft badge-soft-info">Có tài khoản online</span>@endif</div>
            </div>
            <div class="card-body border-top">
                <dl class="kv">
                    <dt>Điện thoại</dt><dd>{{ $customer->phone }}</dd>
                    <dt>Email</dt><dd>{{ $customer->email ?: '—' }}</dd>
                    <dt>Địa chỉ</dt><dd>{{ $customer->address ?: '—' }}</dd>
                    <dt>Ngày sinh</dt><dd>{{ fdate($customer->birthday) }}</dd>
                    <dt>Ngày tạo</dt><dd>{{ $customer->created_at->format('d/m/Y') }}</dd>
                    <dt>Ghi chú</dt><dd>{{ $customer->note ?: '—' }}</dd>
                </dl>
            </div>
        </div>
        <div class="row g-2">
            <div class="col-6"><div class="stat-card tone-blush p-3"><div class="label mt-0">Số lần thuê</div><div class="value">{{ $stats['rentals'] }}</div></div></div>
            <div class="col-6"><div class="stat-card tone-champ p-3"><div class="label mt-0">Tổng giao dịch</div><div class="value fs-6">{{ money($stats['value']) }}</div></div></div>
        </div>
    </div>
    <div class="col-lg-8">
        <ul class="nav nav-pills mb-3 gap-1" role="tablist">
            <li class="nav-item"><button class="btn btn-sm btn-outline-lux active" data-bs-toggle="pill" data-bs-target="#t1">Hợp đồng ({{ $contracts->count() }})</button></li>
            <li class="nav-item"><button class="btn btn-sm btn-outline-lux" data-bs-toggle="pill" data-bs-target="#t2">Booking ({{ $bookings->count() }})</button></li>
            <li class="nav-item"><button class="btn btn-sm btn-outline-lux" data-bs-toggle="pill" data-bs-target="#t3">Thanh toán ({{ $payments->count() }})</button></li>
            <li class="nav-item"><button class="btn btn-sm btn-outline-lux" data-bs-toggle="pill" data-bs-target="#t4">Vi phạm / bồi thường ({{ $violations->count() }})</button></li>
        </ul>
        <div class="tab-content card-lux">
            <div class="tab-pane fade show active" id="t1">
                <table class="table table-lux"><thead><tr><th>Mã</th><th>Thời gian</th><th class="text-end">Tổng</th><th class="text-end">Còn lại</th><th>Trạng thái</th></tr></thead><tbody>
                @forelse ($contracts as $c)
                    <tr><td><a href="{{ route('admin.contracts.show', $c) }}" class="fw-600">{{ $c->code }}</a></td><td class="small">{{ fdate($c->start_date) }} → {{ fdate($c->end_date) }}</td><td class="text-end">{{ money($c->totalPayable()) }}</td><td class="text-end">{{ money($c->balance()) }}</td><td>{!! status_badge('contract', $c->status) !!}</td></tr>
                @empty <tr><td colspan="5" class="text-center text-muted py-4">Chưa có hợp đồng</td></tr> @endforelse
                </tbody></table>
            </div>
            <div class="tab-pane fade" id="t2">
                <table class="table table-lux"><thead><tr><th>Mã</th><th>Sản phẩm</th><th>Thời gian</th><th class="text-end">Tổng</th><th>Trạng thái</th></tr></thead><tbody>
                @forelse ($bookings as $b)
                    <tr><td><a href="{{ route('admin.bookings.show', $b) }}" class="fw-600">{{ $b->code }}</a></td><td class="small">{{ $b->items->pluck('product.name')->unique()->implode(', ') }}</td><td class="small">{{ fdate($b->pickup_date) }} → {{ fdate($b->return_date) }}</td><td class="text-end">{{ money($b->total) }}</td><td>{!! status_badge('booking', $b->status) !!}</td></tr>
                @empty <tr><td colspan="5" class="text-center text-muted py-4">Chưa có booking</td></tr> @endforelse
                </tbody></table>
            </div>
            <div class="tab-pane fade" id="t3">
                <table class="table table-lux"><thead><tr><th>Mã GD</th><th>Hợp đồng</th><th>Loại</th><th>Ngày</th><th class="text-end">Số tiền</th><th>TT</th></tr></thead><tbody>
                @forelse ($payments as $p)
                    <tr><td>{{ $p->code }}</td><td>{{ $p->contract->code }}</td><td class="small">{{ config('wdrms.payment_types.' . $p->type) }}</td><td class="small">{{ $p->paid_at->format('d/m/Y') }}</td><td class="text-end">{{ money($p->amount) }}</td><td>{!! status_badge('payment', $p->status) !!}</td></tr>
                @empty <tr><td colspan="6" class="text-center text-muted py-4">Chưa có giao dịch</td></tr> @endforelse
                </tbody></table>
            </div>
            <div class="tab-pane fade" id="t4">
                <table class="table table-lux"><thead><tr><th>Hợp đồng</th><th class="text-end">Phí trả trễ</th><th class="text-end">Phí hư hỏng</th><th>Ghi chú</th></tr></thead><tbody>
                @forelse ($violations as $c)
                    <tr><td><a href="{{ route('admin.contracts.show', $c) }}">{{ $c->code }}</a></td><td class="text-end">{{ money($c->late_fee) }}</td><td class="text-end">{{ money($c->damage_fee) }}</td><td class="small">{{ $c->returnRecord?->note }}</td></tr>
                @empty <tr><td colspan="4" class="text-center text-muted py-4">Không có vi phạm</td></tr> @endforelse
                </tbody></table>
            </div>
        </div>
    </div>
</div>
@endsection

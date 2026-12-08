@extends('layouts.site')
@section('title', 'Giỏ thuê')

@section('content')
<div class="container py-5">
    <h1 class="mb-1">Giỏ thuê của bạn</h1>
    <p class="text-muted mb-4">Kiểm tra ngày thuê, số lượng và gửi yêu cầu đặt thuê</p>

    @if (empty($cart['items']))
        <div class="card-lux empty-state">
            <i class="bi bi-bag-heart"></i>
            <h5 class="serif">Giỏ thuê đang trống</h5>
            <p>Hãy khám phá bộ sưu tập và chọn trang phục cho ngày trọng đại.</p>
            <a href="{{ route('site.catalog') }}" class="btn btn-lux">Xem bộ sưu tập</a>
        </div>
    @else
        <div class="row g-4">
            <div class="col-lg-7">
                <form method="post" action="{{ route('cart.update') }}" class="card-lux">
                    @csrf
                    <div class="card-header">Thời gian thuê</div>
                    <div class="card-body">
                        <div class="row g-2 mb-3">
                            <div class="col-6"><label class="form-label required">Ngày nhận</label><input type="date" name="pickup" class="form-control" value="{{ $cart['pickup'] }}" min="{{ now()->addDay()->toDateString() }}" required></div>
                            <div class="col-6"><label class="form-label required">Ngày trả</label><input type="date" name="return" class="form-control" value="{{ $cart['return'] }}" required></div>
                        </div>
                        @if ($dateError)<div class="alert alert-warning py-2 small">{{ $dateError }}</div>@endif

                        @foreach ($cart['items'] as $id => $qty)
                            @continue(! $products->has($id))
                            @php $p = $products[$id]; $free = $lines[$id] ?? null; @endphp
                            <div class="d-flex gap-3 align-items-center py-3 border-top">
                                <img src="{{ $p->image_url }}" class="rounded-3" style="width:70px;height:90px;object-fit:cover" alt="">
                                <div class="flex-grow-1">
                                    <div class="small-caps" style="font-size:.62rem">{{ $p->category->name }}</div>
                                    <a href="{{ route('site.product', $p) }}" class="serif fw-600 text-decoration-none">{{ $p->name }}</a>
                                    <div class="small text-muted">{{ money($p->rental_price) }}/ngày · Cọc {{ money($p->deposit_amount) }}</div>
                                    @if ($free !== null)
                                        @if ($free >= $qty)<span class="badge-soft badge-soft-success mt-1">Còn {{ $free }} chiếc trống</span>
                                        @else<span class="badge-soft badge-soft-danger mt-1">Chỉ còn {{ $free }} chiếc – vui lòng đổi ngày/số lượng</span>@endif
                                    @endif
                                </div>
                                <input type="number" name="qty[{{ $id }}]" value="{{ $qty }}" min="1" max="5" class="form-control" style="width:76px">
                                <button form="rm{{ $id }}" class="btn btn-link text-danger p-1" title="Xóa"><i class="bi bi-x-lg"></i></button>
                            </div>
                        @endforeach
                        <div class="row g-2 align-items-end border-top pt-3">
                            <div class="col-sm-7">
                                <label class="form-label">Mã khuyến mãi</label>
                                <input name="promo" class="form-control text-uppercase" value="{{ $cart['promo'] ?? '' }}" placeholder="VD: CUOI2027">
                                @if ($promoError)<div class="small text-danger mt-1">{{ $promoError }}</div>@elseif($promo)<div class="small text-success mt-1"><i class="bi bi-check-circle me-1"></i>Đã áp dụng: {{ $promo->name }}</div>@endif
                            </div>
                            <div class="col-sm-5"><button class="btn btn-outline-lux w-100"><i class="bi bi-arrow-repeat me-1"></i>Cập nhật & tính lại</button></div>
                        </div>
                    </div>
                </form>
                @foreach ($cart['items'] as $id => $qty)
                    <form id="rm{{ $id }}" method="post" action="{{ route('cart.remove', $id) }}">@csrf</form>
                @endforeach
            </div>
            <div class="col-lg-5">
                <div class="card-lux position-sticky" style="top:96px">
                    <div class="card-header">Tóm tắt đơn thuê</div>
                    <div class="card-body">
                        @if ($quote)
                            <div class="money-box mb-3">
                                <div class="row-line"><span>Số ngày thuê</span><span>{{ $quote['days'] }} ngày</span></div>
                                <div class="row-line"><span>Tiền thuê</span><span>{{ money($quote['subtotal']) }}</span></div>
                                <div class="row-line"><span>Giảm giá</span><span class="text-success">− {{ money($quote['discount']) }}</span></div>
                                <div class="row-line total"><span>Tổng tiền thuê</span><span>{{ money($quote['total']) }}</span></div>
                                <div class="row-line"><span>Tiền cọc (hoàn lại)</span><span>{{ money($quote['deposit']) }}</span></div>
                            </div>
                            @auth
                                @if (auth()->user()->isCustomer())
                                    <form method="post" action="{{ route('cart.checkout') }}">
                                        @csrf
                                        <div class="mb-2"><label class="form-label required">Người liên hệ</label><input name="contact_name" class="form-control" value="{{ old('contact_name', auth()->user()->name) }}" required></div>
                                        <div class="mb-2"><label class="form-label required">Số điện thoại</label><input name="contact_phone" class="form-control" value="{{ old('contact_phone', auth()->user()->phone) }}" required></div>
                                        <div class="mb-3"><label class="form-label">Ghi chú</label><textarea name="note" class="form-control" rows="2" placeholder="Số đo, yêu cầu chỉnh sửa, giờ nhận...">{{ old('note') }}</textarea></div>
                                        <div class="form-check mb-3 small">
                                            <input class="form-check-input" type="checkbox" name="agree" value="1" id="agree" required>
                                            <label class="form-check-label" for="agree">Tôi đồng ý với chính sách đặt cọc, hủy đơn (hoàn {{ setting('cancel_refund_percent') }}% cọc) và phí trả trễ/hư hỏng.</label>
                                        </div>
                                        <button class="btn btn-lux w-100 btn-lg" @disabled($dateError || collect($lines)->contains(fn ($f, $id) => $f < ($cart['items'][$id] ?? 0)))><i class="bi bi-send-check me-1"></i>Gửi yêu cầu đặt thuê</button>
                                    </form>
                                @else
                                    <div class="alert alert-info small mb-0">Tài khoản nhân viên vui lòng tạo booking tại trang quản trị.</div>
                                @endif
                            @else
                                <a href="{{ route('login') }}" class="btn btn-lux w-100">Đăng nhập để đặt thuê</a>
                                <p class="small text-muted text-center mt-2 mb-0">Chưa có tài khoản? <a href="{{ route('register') }}">Đăng ký</a></p>
                            @endauth
                        @else
                            <p class="text-muted small mb-0">Chọn ngày nhận và ngày trả, sau đó bấm “Cập nhật & tính lại” để xem báo giá.</p>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
@endsection

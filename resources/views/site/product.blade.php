@extends('layouts.site')
@section('title', $product->name)

@section('content')
<div class="container py-5">
    <nav class="breadcrumb small mb-4">
        <a href="{{ route('site.home') }}" class="text-muted text-decoration-none">Trang chủ</a><span class="mx-2 text-muted">/</span>
        <a href="{{ route('site.catalog', ['category' => $product->category->slug]) }}" class="text-muted text-decoration-none">{{ $product->category->name }}</a><span class="mx-2 text-muted">/</span>
        <span>{{ $product->name }}</span>
    </nav>
    <div class="row g-5">
        <div class="col-lg-6">
            <div class="gallery-main mb-3"><img src="{{ $product->image_url }}" alt="{{ $product->name }}"></div>
            @if ($product->images->count() > 1)
                <div class="gallery-thumbs d-flex gap-2 flex-wrap">
                    @foreach ($product->images as $img)<img src="{{ $img->url }}" class="{{ $img->path === $product->image ? 'active' : '' }}" alt="">@endforeach
                </div>
            @endif
        </div>
        <div class="col-lg-6">
            <span class="small-caps">{{ $product->category->name }} · {{ $product->code }}</span>
            <h1 class="mt-2 mb-3" style="font-size:2.3rem">{{ $product->name }}</h1>
            <div class="d-flex align-items-baseline gap-3 mb-3">
                <span class="serif fs-2 text-cocoa">{{ money($product->rental_price) }}</span><span class="text-muted">/ ngày thuê</span>
            </div>
            <p class="text-muted">{{ $product->description }}</p>
            <ul class="spec-list my-4">
                <li><span>Size</span>{{ $product->size ?: 'Free size' }}</li>
                <li><span>Màu sắc</span>{{ $product->color ?: '—' }}</li>
                <li><span>Chất liệu</span>{{ $product->material ?: '—' }}</li>
                <li><span>Thương hiệu</span>{{ $product->brand ?: '—' }}</li>
                <li><span>Tiền cọc</span>{{ money($product->deposit_amount) }}</li>
                <li><span>Số chiếc trong kho</span>{{ $product->rentable_count }}</li>
            </ul>

            <div class="card-lux p-4" id="bookBox">
                <h5 class="serif mb-3"><i class="bi bi-calendar-heart me-1 text-champagne"></i> Kiểm tra lịch & đặt thuê</h5>
                <form method="post" action="{{ route('cart.add', $product) }}" id="bookForm">
                    @csrf
                    <div class="row g-2">
                        <div class="col-6"><label class="form-label required">Ngày nhận</label><input type="date" name="pickup" class="form-control" value="{{ request('pickup', session('cart.pickup')) }}" min="{{ now()->addDay()->toDateString() }}" required></div>
                        <div class="col-6"><label class="form-label required">Ngày trả</label><input type="date" name="return" class="form-control" value="{{ request('return', session('cart.return')) }}" min="{{ now()->addDays(2)->toDateString() }}" required></div>
                    </div>
                    <div id="availResult" class="mt-3"></div>
                    <div class="d-flex gap-2 mt-3">
                        <input type="number" name="qty" value="1" min="1" max="5" class="form-control" style="width:90px">
                        <button type="button" class="btn btn-outline-lux" id="checkBtn"><i class="bi bi-search me-1"></i>Kiểm tra</button>
                        <button class="btn btn-lux flex-grow-1" id="addBtn"><i class="bi bi-bag-plus me-1"></i>Thêm vào giỏ thuê</button>
                    </div>
                    <p class="small text-muted mt-3 mb-0"><i class="bi bi-info-circle me-1"></i>Thời gian vệ sinh {{ setting('cleaning_buffer_days') }} ngày giữa hai lần thuê đã được tính khi kiểm tra lịch.</p>
                </form>
            </div>
        </div>
    </div>

    @if ($related->isNotEmpty())
        <div class="mt-5 pt-4">
            <h3 class="mb-4">Có thể bạn cũng thích</h3>
            <div class="row g-4">
                @foreach ($related as $rp)<div class="col-6 col-lg-3">@include('partials.product-card', ['product' => $rp])</div>@endforeach
            </div>
        </div>
    @endif
</div>
@endsection

@push('scripts')
<script>
(function () {
    var form = document.getElementById('bookForm'), out = document.getElementById('availResult');
    function check() {
        var p = form.pickup.value, r = form.return.value;
        if (!p || !r) { return; }
        out.innerHTML = '<div class="small text-muted"><span class="spinner-border spinner-border-sm me-1"></span>Đang kiểm tra lịch...</div>';
        fetch('{{ route('site.availability', $product->id) }}?pickup=' + p + '&return=' + r, { headers: { 'Accept': 'application/json' } })
            .then(function (res) { return res.json(); })
            .then(function (d) {
                if (!d.ok) { out.innerHTML = '<div class="alert alert-warning py-2 mb-0 small">' + d.message + '</div>'; return; }
                var ok = d.available > 0;
                out.innerHTML = '<div class="money-box"><div class="d-flex align-items-center gap-2 mb-2"><span class="badge-soft badge-soft-' + (ok ? 'success' : 'danger') + '">' + d.message + '</span></div>' +
                    '<div class="row-line"><span>Đơn giá áp dụng</span><span>' + d.unit_price + ' × ' + d.days + ' ngày</span></div>' +
                    '<div class="row-line"><span>Tiền cọc</span><span>' + d.deposit + '</span></div>' +
                    '<div class="row-line total"><span>Tạm tính</span><span>' + d.total + '</span></div></div>';
                document.getElementById('addBtn').disabled = !ok;
            });
    }
    document.getElementById('checkBtn').addEventListener('click', check);
    form.pickup.addEventListener('change', check);
    form.return.addEventListener('change', check);
    check();
})();
</script>
@endpush

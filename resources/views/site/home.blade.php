@extends('layouts.site')
@section('title', 'Cho thuê váy cưới cao cấp')

@section('content')
<section class="hero">
    <div class="container py-5">
        <div class="row align-items-center g-5">
            <div class="col-lg-6">
                <span class="small-caps">Bộ sưu tập Xuân – Hè {{ date('Y') + 1 }}</span>
                <h1 class="mt-3 mb-4">Khoảnh khắc <em>trọn vẹn</em><br>trong chiếc váy hoàn hảo</h1>
                <p class="lead mb-4">Hơn 100 thiết kế váy cưới, áo dài và vest được tuyển chọn, giặt hấp chuyên nghiệp và kiểm tra kỹ trước mỗi lần trao tay. Kiểm tra lịch trống & đặt thuê online chỉ trong vài phút.</p>
                <form action="{{ route('site.catalog') }}" class="search-panel">
                    <div class="row g-2 align-items-end">
                        <div class="col-sm-6 col-md-4">
                            <label class="form-label small mb-1">Loại trang phục</label>
                            <select name="category" class="form-select">
                                <option value="">Tất cả</option>
                                @foreach ($categories as $c)<option value="{{ $c->slug }}">{{ $c->name }}</option>@endforeach
                            </select>
                        </div>
                        <div class="col-6 col-md-3">
                            <label class="form-label small mb-1">Ngày nhận</label>
                            <input type="date" name="pickup" class="form-control" min="{{ now()->addDay()->toDateString() }}">
                        </div>
                        <div class="col-6 col-md-3">
                            <label class="form-label small mb-1">Ngày trả</label>
                            <input type="date" name="return" class="form-control" min="{{ now()->addDays(2)->toDateString() }}">
                        </div>
                        <div class="col-sm-6 col-md-2"><button class="btn btn-lux w-100"><i class="bi bi-search"></i></button></div>
                    </div>
                </form>
                <div class="d-flex gap-4 mt-4 small text-muted">
                    <span><i class="bi bi-patch-check text-champagne me-1"></i>Vệ sinh chuẩn spa</span>
                    <span><i class="bi bi-shield-check text-champagne me-1"></i>Hợp đồng minh bạch</span>
                    <span><i class="bi bi-arrow-repeat text-champagne me-1"></i>Hoàn cọc nhanh</span>
                </div>
            </div>
            <div class="col-lg-6 d-none d-lg-block">
                <div class="hero-art">
                    <div class="frame f1"><img src="{{ asset('images/products/vay-ballgown-ivory.svg') }}" alt=""></div>
                    <div class="frame f2"><img src="{{ asset('images/products/aodai-do.svg') }}" alt=""></div>
                    <div class="badge-float"><i class="bi bi-gem"></i><div><strong>4.9/5</strong> từ 1.200+ cô dâu<br><span class="text-muted">đã thuê tại boutique</span></div></div>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section-title">
            <div class="divider-orn"><i class="bi bi-flower1"></i></div>
            <h2>Danh mục trang phục</h2>
            <p class="text-muted">Từ váy cưới lộng lẫy đến áo dài truyền thống và phụ kiện tinh tế</p>
        </div>
        @php $icons = ['vay-cuoi' => 'cat-vay-cuoi', 'ao-dai-cuoi' => 'cat-ao-dai', 'vest-chu-re' => 'cat-vest', 'vay-phu-dau' => 'cat-phu-dau', 'trang-phuc-me' => 'cat-me', 'phu-kien-cuoi' => 'cat-phu-kien', 'giay-cuoi' => 'cat-giay']; @endphp
        <div class="row g-3 row-cols-2 row-cols-md-4 row-cols-xl-8">
            @foreach ($categories as $c)
                <div class="col">
                    <a href="{{ route('site.catalog', ['category' => $c->slug]) }}" class="cat-card">
                        <div class="art"><img src="{{ asset('images/' . ($icons[$c->slug] ?? 'cat-khac') . '.svg') }}" alt=""></div>
                        <h6>{{ $c->name }}</h6>
                        <small>{{ $c->products_count }} mẫu</small>
                    </a>
                </div>
            @endforeach
        </div>
    </div>
</section>

<section class="section bg-blush-soft">
    <div class="container">
        <div class="d-flex justify-content-between align-items-end mb-4 flex-wrap gap-2">
            <div><span class="small-caps">Được yêu thích</span><h2 class="mb-0 mt-2">Thiết kế nổi bật</h2></div>
            <a href="{{ route('site.catalog') }}" class="btn btn-outline-lux">Xem tất cả <i class="bi bi-arrow-right ms-1"></i></a>
        </div>
        <div class="row g-4">
            @foreach ($featured as $product)
                <div class="col-6 col-lg-3">@include('partials.product-card')</div>
            @endforeach
        </div>
    </div>
</section>

<section class="section" id="quy-trinh">
    <div class="container">
        <div class="section-title">
            <span class="small-caps">Đơn giản & minh bạch</span>
            <h2>Quy trình thuê đồ cưới</h2>
        </div>
        <div class="row g-4 process">
            <div class="col-md-6 col-lg-3"><div class="p-step"><h5 class="serif">Chọn mẫu & kiểm tra lịch</h5><p class="text-muted small mb-0">Lọc theo loại, size, màu và ngày cưới. Hệ thống chỉ hiển thị mẫu còn trống thật sự.</p></div></div>
            <div class="col-md-6 col-lg-3"><div class="p-step"><h5 class="serif">Đặt thuê online</h5><p class="text-muted small mb-0">Gửi booking, áp mã khuyến mãi. Cửa hàng xác nhận và gửi hợp đồng điện tử cho bạn.</p></div></div>
            <div class="col-md-6 col-lg-3"><div class="p-step"><h5 class="serif">Đặt cọc & nhận đồ</h5><p class="text-muted small mb-0">Đặt cọc, đồng ý điều khoản và nhận trang phục với biên bản giao nhận kèm hình ảnh.</p></div></div>
            <div class="col-md-6 col-lg-3"><div class="p-step"><h5 class="serif">Trả đồ & hoàn cọc</h5><p class="text-muted small mb-0">Trả đúng hạn, kiểm tra tình trạng và nhận lại tiền cọc sau khi trừ phí phát sinh (nếu có).</p></div></div>
        </div>
    </div>
</section>

<section class="section pt-0">
    <div class="container">
        <div class="row g-4 align-items-center">
            <div class="col-lg-5">
                <span class="small-caps">Mới về</span>
                <h2 class="mt-2">Những thiết kế mới nhất</h2>
                <p class="text-muted">Bộ sưu tập liên tục được cập nhật với chất liệu ren Pháp, lụa satin và kim sa thủ công. Mỗi chiếc váy đều có mã tài sản riêng và lịch sử bảo trì đầy đủ.</p>
                <div class="row g-3 mt-2" id="chinh-sach">
                    <div class="col-6"><div class="feature p-0 text-start"><div class="ic mx-0 mb-2" style="width:52px;height:52px;font-size:1.2rem"><i class="bi bi-cash-stack"></i></div><strong>Đặt cọc linh hoạt</strong><p class="small text-muted mb-0">Cọc theo từng mẫu, hoàn lại sau khi trả đồ.</p></div></div>
                    <div class="col-6"><div class="feature p-0 text-start"><div class="ic mx-0 mb-2" style="width:52px;height:52px;font-size:1.2rem"><i class="bi bi-calendar-x"></i></div><strong>Hủy đơn rõ ràng</strong><p class="small text-muted mb-0">Hoàn {{ setting('cancel_refund_percent') }}% cọc khi hủy trước ngày nhận.</p></div></div>
                </div>
            </div>
            <div class="col-lg-7">
                <div class="row g-3">
                    @foreach ($newest as $product)
                        <div class="col-6">@include('partials.product-card')</div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</section>

<section class="pb-5">
    <div class="container">
        <div class="banner-cta">
            <div class="row align-items-center g-3 position-relative" style="z-index:1">
                <div class="col-lg-8">
                    <h2 class="mb-2">Hẹn thử váy tại boutique</h2>
                    <p class="mb-0" style="color:#EADBD0">Đội ngũ stylist sẵn sàng tư vấn dáng váy phù hợp. Gọi {{ setting('store_phone') }} hoặc tạo tài khoản để theo dõi đơn thuê dễ dàng.</p>
                </div>
                <div class="col-lg-4 text-lg-end">
                    @guest<a href="{{ route('register') }}" class="btn btn-champagne btn-lg">Tạo tài khoản</a>@else<a href="{{ route('site.catalog') }}" class="btn btn-champagne btn-lg">Khám phá ngay</a>@endguest
                </div>
            </div>
        </div>
    </div>
</section>
@endsection

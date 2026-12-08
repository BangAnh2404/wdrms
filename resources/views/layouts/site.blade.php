<!doctype html>
<html lang="vi">
<head>
    @include('partials.head')
</head>
<body>
@php $cartCount = array_sum(session('cart.items', [])); @endphp
<div class="topline d-none d-md-block">
    <div class="container d-flex justify-content-between">
        <span><i class="bi bi-geo-alt me-1"></i>{{ setting('store_address') }}</span>
        <span><i class="bi bi-telephone me-1"></i>{{ setting('store_phone') }} <span class="mx-2">·</span> <i class="bi bi-clock me-1"></i>8:30 – 21:00 mỗi ngày</span>
    </div>
</div>
<nav class="navbar navbar-expand-lg site-nav sticky-top">
    <div class="container">
        <a class="navbar-brand" href="{{ route('site.home') }}">{{ setting('store_name') }}<small>Wedding Dress Rental</small></a>
        <button class="navbar-toggler border-0" data-bs-toggle="collapse" data-bs-target="#nav"><i class="bi bi-list fs-3"></i></button>
        <div class="collapse navbar-collapse" id="nav">
            <ul class="navbar-nav mx-auto">
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('site.home') ? 'active' : '' }}" href="{{ route('site.home') }}">Trang chủ</a></li>
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('site.catalog') && ! request('category') ? 'active' : '' }}" href="{{ route('site.catalog') }}">Bộ sưu tập</a></li>
                <li class="nav-item"><a class="nav-link {{ request('category') === 'vay-cuoi' ? 'active' : '' }}" href="{{ route('site.catalog', ['category' => 'vay-cuoi']) }}">Váy cưới</a></li>
                <li class="nav-item"><a class="nav-link {{ request('category') === 'ao-dai-cuoi' ? 'active' : '' }}" href="{{ route('site.catalog', ['category' => 'ao-dai-cuoi']) }}">Áo dài</a></li>
                <li class="nav-item"><a class="nav-link {{ request('category') === 'vest-chu-re' ? 'active' : '' }}" href="{{ route('site.catalog', ['category' => 'vest-chu-re']) }}">Vest chú rể</a></li>
                <li class="nav-item"><a class="nav-link {{ request('category') === 'phu-kien-cuoi' ? 'active' : '' }}" href="{{ route('site.catalog', ['category' => 'phu-kien-cuoi']) }}">Phụ kiện</a></li>
            </ul>
            <div class="d-flex align-items-center gap-2">
                <a href="{{ route('cart.index') }}" class="btn btn-outline-lux btn-icon cart-pill" title="Giỏ thuê">
                    <i class="bi bi-bag-heart"></i>@if ($cartCount)<span class="n">{{ $cartCount }}</span>@endif
                </a>
                @auth
                    @if (auth()->user()->isCustomer())
                        <a href="{{ route('notifications.index') }}" class="btn btn-outline-lux btn-icon cart-pill" title="Thông báo">
                            <i class="bi bi-bell"></i>@if ($unreadCount)<span class="n">{{ $unreadCount }}</span>@endif
                        </a>
                    @endif
                    <div class="dropdown">
                        <button class="btn btn-lux btn-sm dropdown-toggle" data-bs-toggle="dropdown"><i class="bi bi-person me-1"></i>{{ \Illuminate\Support\Str::words(auth()->user()->name, 2, '') }}</button>
                        <ul class="dropdown-menu dropdown-menu-end shadow border-0 rounded-4">
                            @if (auth()->user()->isCustomer())
                                <li><a class="dropdown-item" href="{{ route('account.dashboard') }}"><i class="bi bi-grid me-2"></i>Tài khoản của tôi</a></li>
                                <li><a class="dropdown-item" href="{{ route('account.bookings.index') }}"><i class="bi bi-journal-bookmark me-2"></i>Booking</a></li>
                                <li><a class="dropdown-item" href="{{ route('account.contracts.index') }}"><i class="bi bi-file-earmark-text me-2"></i>Hợp đồng</a></li>
                            @else
                                <li><a class="dropdown-item" href="{{ route('admin.dashboard') }}"><i class="bi bi-speedometer2 me-2"></i>Trang quản trị</a></li>
                            @endif
                            <li><hr class="dropdown-divider"></li>
                            <li><form method="post" action="{{ route('logout') }}">@csrf<button class="dropdown-item text-danger"><i class="bi bi-box-arrow-right me-2"></i>Đăng xuất</button></form></li>
                        </ul>
                    </div>
                @else
                    <a href="{{ route('login') }}" class="btn btn-outline-lux btn-sm">Đăng nhập</a>
                    <a href="{{ route('register') }}" class="btn btn-lux btn-sm">Đăng ký</a>
                @endauth
            </div>
        </div>
    </div>
</nav>

@yield('content')

<footer class="site-footer mt-5">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-4">
                <h5 class="serif mb-3">{{ setting('store_name') }}</h5>
                <p>Boutique cho thuê váy cưới, áo dài, vest và phụ kiện cưới cao cấp. Mỗi thiết kế được chăm chút, vệ sinh và kiểm tra kỹ trước mỗi lần trao tay cô dâu.</p>
            </div>
            <div class="col-6 col-lg-2">
                <h6 class="mb-3">Bộ sưu tập</h6>
                <ul class="list-unstyled d-grid gap-2">
                    <li><a href="{{ route('site.catalog', ['category' => 'vay-cuoi']) }}">Váy cưới</a></li>
                    <li><a href="{{ route('site.catalog', ['category' => 'ao-dai-cuoi']) }}">Áo dài cưới</a></li>
                    <li><a href="{{ route('site.catalog', ['category' => 'vest-chu-re']) }}">Vest chú rể</a></li>
                    <li><a href="{{ route('site.catalog', ['category' => 'phu-kien-cuoi']) }}">Phụ kiện</a></li>
                </ul>
            </div>
            <div class="col-6 col-lg-2">
                <h6 class="mb-3">Hỗ trợ</h6>
                <ul class="list-unstyled d-grid gap-2">
                    <li><a href="{{ route('site.home') }}#quy-trinh">Quy trình thuê</a></li>
                    <li><a href="{{ route('site.home') }}#chinh-sach">Chính sách cọc & hủy</a></li>
                    <li><a href="{{ route('login') }}">Đăng nhập</a></li>
                </ul>
            </div>
            <div class="col-lg-4">
                <h6 class="mb-3">Liên hệ</h6>
                <p class="mb-1"><i class="bi bi-geo-alt me-2"></i>{{ setting('store_address') }}</p>
                <p class="mb-1"><i class="bi bi-telephone me-2"></i>{{ setting('store_phone') }}</p>
                <p><i class="bi bi-envelope me-2"></i>{{ setting('store_email') }}</p>
            </div>
        </div>
        <hr style="border-color:rgba(255,255,255,.1)">
        <div class="small d-flex justify-content-between flex-wrap gap-2"><span>© {{ date('Y') }} {{ setting('store_name') }}. All rights reserved.</span><span>Powered by WDRMS</span></div>
    </div>
</footer>

@include('partials.feedback')
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="{{ asset('js/wdrms.js') }}?v=1"></script>
@stack('scripts')
</body>
</html>

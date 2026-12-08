<!doctype html>
<html lang="vi">
<head>
    @include('partials.head')
</head>
<body class="admin-body">
@php
    $u = auth()->user();
    $menu = [
        ['section' => 'Tổng quan'],
        ['route' => 'admin.dashboard', 'icon' => 'bi-grid-1x2', 'label' => 'Dashboard', 'can' => 'dashboard.view'],
        ['route' => 'admin.bookings.calendar', 'icon' => 'bi-calendar3', 'label' => 'Lịch đặt thuê', 'can' => 'bookings.view'],
        ['section' => 'Nghiệp vụ cho thuê'],
        ['route' => 'admin.bookings.index', 'icon' => 'bi-journal-bookmark', 'label' => 'Booking', 'can' => 'bookings.view', 'match' => 'admin.bookings.*', 'except' => 'admin.bookings.calendar', 'count' => \App\Models\Booking::where('status', 'pending')->count()],
        ['route' => 'admin.contracts.index', 'icon' => 'bi-file-earmark-text', 'label' => 'Hợp đồng', 'can' => 'contracts.view', 'match' => 'admin.contracts.*|admin.handovers.*'],
        ['route' => 'admin.returns.index', 'icon' => 'bi-arrow-return-left', 'label' => 'Giao nhận & trả đồ', 'can' => 'returns.manage', 'match' => 'admin.returns.*'],
        ['route' => 'admin.customers.index', 'icon' => 'bi-people', 'label' => 'Khách hàng', 'can' => 'customers.view', 'match' => 'admin.customers.*'],
        ['section' => 'Tài chính'],
        ['route' => 'admin.payments.index', 'icon' => 'bi-cash-coin', 'label' => 'Thanh toán', 'can' => 'payments.view', 'match' => 'admin.payments.*'],
        ['route' => 'admin.debts.index', 'icon' => 'bi-wallet2', 'label' => 'Công nợ', 'can' => 'payments.view'],
        ['route' => 'admin.refunds.index', 'icon' => 'bi-arrow-counterclockwise', 'label' => 'Hoàn tiền', 'can' => 'payments.view', 'count' => \App\Models\Refund::where('status', 'pending')->count()],
        ['section' => 'Sản phẩm & kho'],
        ['route' => 'admin.products.index', 'icon' => 'bi-handbag', 'label' => 'Sản phẩm', 'can' => 'products.view', 'match' => 'admin.products.*'],
        ['route' => 'admin.categories.index', 'icon' => 'bi-tags', 'label' => 'Danh mục', 'can' => 'categories.manage'],
        ['route' => 'admin.inventory.index', 'icon' => 'bi-box-seam', 'label' => 'Kho & tài sản', 'can' => 'inventory.view', 'match' => 'admin.inventory.*'],
        ['route' => 'admin.maintenance.index', 'icon' => 'bi-stars', 'label' => 'Vệ sinh & bảo trì', 'can' => 'maintenance.view', 'count' => \App\Models\MaintenanceTask::whereIn('status', ['pending', 'in_progress'])->count()],
        ['section' => 'Kinh doanh'],
        ['route' => 'admin.pricing.index', 'icon' => 'bi-currency-exchange', 'label' => 'Bảng giá', 'can' => 'pricing.manage'],
        ['route' => 'admin.promotions.index', 'icon' => 'bi-gift', 'label' => 'Khuyến mãi', 'can' => 'promotions.manage'],
        ['route' => 'admin.reports.index', 'icon' => 'bi-bar-chart-line', 'label' => 'Báo cáo & thống kê', 'can' => 'reports.view'],
        ['section' => 'Quản trị hệ thống'],
        ['route' => 'admin.users.index', 'icon' => 'bi-person-badge', 'label' => 'Nhân viên', 'can' => 'users.manage'],
        ['route' => 'admin.roles.index', 'icon' => 'bi-shield-lock', 'label' => 'Phân quyền', 'can' => 'roles.manage'],
        ['route' => 'admin.audit.index', 'icon' => 'bi-clock-history', 'label' => 'Nhật ký hoạt động', 'can' => 'audit.view'],
        ['route' => 'admin.settings.index', 'icon' => 'bi-gear', 'label' => 'Cấu hình', 'can' => 'settings.manage'],
    ];
    // Ẩn tiêu đề nhóm nếu không có mục nào được phép
    $visible = [];
    $pendingSection = null;
    foreach ($menu as $m) {
        if (isset($m['section'])) { $pendingSection = $m; continue; }
        if (! $u->can($m['can'])) continue;
        if ($pendingSection) { $visible[] = $pendingSection; $pendingSection = null; }
        $visible[] = $m;
    }
@endphp

<aside class="sidebar">
    <div class="brand">
        <a href="{{ route('admin.dashboard') }}" class="text-decoration-none">
            <div class="logo"><i class="bi bi-gem me-1"></i> {{ setting('store_name') }}</div>
            <small>Rental Management</small>
        </a>
    </div>
    <nav>
        @foreach ($visible as $m)
            @if (isset($m['section']))
                <div class="nav-section">{{ $m['section'] }}</div>
            @else
                @php
                    $active = false;
                    foreach (explode('|', $m['match'] ?? $m['route']) as $pattern) { $active = $active || request()->routeIs($pattern); }
                    if (! empty($m['except']) && request()->routeIs($m['except'])) $active = false;
                @endphp
                <a href="{{ route($m['route']) }}" class="nav-link {{ $active ? 'active' : '' }}">
                    <i class="bi {{ $m['icon'] }}"></i> {{ $m['label'] }}
                    @if (! empty($m['count']))<span class="count">{{ $m['count'] }}</span>@endif
                </a>
            @endif
        @endforeach
        <div class="nav-section">Khác</div>
        <a href="{{ route('site.home') }}" target="_blank" class="nav-link"><i class="bi bi-shop"></i> Xem website</a>
    </nav>
    <div class="user-mini">
        <img src="{{ $u->avatar_url }}" alt="">
        <div class="lh-sm">
            <div class="text-white fw-600">{{ $u->name }}</div>
            <small style="color:var(--champagne)">{{ $u->role->name }}</small>
        </div>
    </div>
</aside>
<div class="sidebar-backdrop"></div>

<div class="admin-main">
    <header class="topbar">
        <button class="icon-btn d-lg-none" data-toggle-sidebar><i class="bi bi-list"></i></button>
        <form class="search d-none d-md-block" action="{{ $u->can('bookings.view') ? route('admin.bookings.index') : route('admin.products.index') }}">
            <i class="bi bi-search"></i>
            <input type="search" name="q" class="form-control" placeholder="Tìm mã booking, tên / SĐT khách hàng..." value="{{ request('q') }}">
        </form>
        <div class="ms-auto d-flex align-items-center gap-2">
            @can('bookings.create')
                <a href="{{ route('admin.bookings.create') }}" class="btn btn-champagne btn-sm d-none d-sm-inline-flex"><i class="bi bi-plus-lg me-1"></i> Tạo booking</a>
            @endcan
            <div class="dropdown">
                <button class="icon-btn" data-bs-toggle="dropdown" aria-label="Thông báo">
                    <i class="bi bi-bell"></i>
                    @if ($unreadCount)<span class="dot">{{ $unreadCount > 9 ? '9+' : $unreadCount }}</span>@endif
                </button>
                <div class="dropdown-menu dropdown-menu-end notif-menu">
                    <div class="d-flex justify-content-between align-items-center px-3 py-2 border-bottom">
                        <strong class="serif">Thông báo</strong>
                        @if ($unreadCount)
                            <form method="post" action="{{ route('notifications.readAll') }}">@csrf<button class="btn btn-link btn-sm p-0 text-decoration-none">Đánh dấu đã đọc</button></form>
                        @endif
                    </div>
                    @forelse ($unreadNotifications as $n)
                        <form method="post" action="{{ route('notifications.read', $n) }}">@csrf
                            <button class="item w-100 text-start border-0 bg-transparent">
                                <span class="ic"><i class="bi bi-bell"></i></span>
                                <span><strong class="d-block">{{ $n->title }}</strong><span class="text-muted">{{ $n->message }}</span><br><small class="text-muted">{{ $n->created_at->diffForHumans() }}</small></span>
                            </button>
                        </form>
                    @empty
                        <div class="p-4 text-center text-muted small">Không có thông báo mới</div>
                    @endforelse
                    <a href="{{ route('notifications.index') }}" class="d-block text-center py-2 small text-decoration-none">Xem tất cả</a>
                </div>
            </div>
            <div class="dropdown">
                <button class="btn d-flex align-items-center gap-2 p-1 pe-2 bg-white border" data-bs-toggle="dropdown">
                    <img src="{{ $u->avatar_url }}" width="32" height="32" class="rounded-circle" alt="">
                    <span class="d-none d-md-inline small fw-600">{{ $u->name }}</span><i class="bi bi-chevron-down small"></i>
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow border-0 rounded-4">
                    <li><span class="dropdown-item-text small text-muted">{{ $u->email }}<br>Vai trò: <b>{{ $u->role->name }}</b></span></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item" href="{{ route('notifications.index') }}"><i class="bi bi-bell me-2"></i>Thông báo</a></li>
                    <li>
                        <form method="post" action="{{ route('logout') }}">@csrf
                            <button class="dropdown-item text-danger"><i class="bi bi-box-arrow-right me-2"></i>Đăng xuất</button>
                        </form>
                    </li>
                </ul>
            </div>
        </div>
    </header>

    <main class="content">
        <div class="page-head">
            <div>
                @hasSection('breadcrumb')
                    <nav class="breadcrumb">@yield('breadcrumb')</nav>
                @endif
                <h1>@yield('title')</h1>
            </div>
            <div class="d-flex flex-wrap gap-2">@yield('actions')</div>
        </div>
        @yield('content')
    </main>
    <footer class="px-4 py-3 small text-muted border-top no-print">© {{ date('Y') }} {{ setting('store_name') }} · WDRMS v1.0</footer>
</div>

@include('partials.feedback')
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script src="{{ asset('js/wdrms.js') }}?v=1"></script>
@stack('scripts')
</body>
</html>

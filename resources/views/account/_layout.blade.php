@extends('layouts.site')

@section('content')
<section class="bg-blush-soft py-4">
    <div class="container d-flex align-items-center gap-3">
        <img src="{{ auth()->user()->avatar_url }}" class="rounded-circle" width="56" height="56" alt="">
        <div>
            <div class="small-caps">Tài khoản khách hàng · {{ auth()->user()->customer->code }}</div>
            <h3 class="mb-0">Xin chào, {{ auth()->user()->name }}</h3>
        </div>
    </div>
</section>
<div class="container py-4">
    <div class="row g-4">
        <div class="col-lg-3">
            <div class="list-group account-nav card-lux p-2">
                <a href="{{ route('account.dashboard') }}" class="list-group-item list-group-item-action {{ request()->routeIs('account.dashboard') ? 'active' : '' }}"><i class="bi bi-grid"></i> Tổng quan</a>
                <a href="{{ route('account.bookings.index') }}" class="list-group-item list-group-item-action {{ request()->routeIs('account.bookings.*') ? 'active' : '' }}"><i class="bi bi-journal-bookmark"></i> Booking của tôi</a>
                <a href="{{ route('account.contracts.index') }}" class="list-group-item list-group-item-action {{ request()->routeIs('account.contracts.*') ? 'active' : '' }}"><i class="bi bi-file-earmark-text"></i> Hợp đồng</a>
                <a href="{{ route('account.payments') }}" class="list-group-item list-group-item-action {{ request()->routeIs('account.payments') ? 'active' : '' }}"><i class="bi bi-receipt"></i> Lịch sử thanh toán</a>
                <a href="{{ route('notifications.index') }}" class="list-group-item list-group-item-action"><i class="bi bi-bell"></i> Thông báo @if($unreadCount)<span class="badge-soft badge-soft-danger ms-1">{{ $unreadCount }}</span>@endif</a>
                <a href="{{ route('account.profile') }}" class="list-group-item list-group-item-action {{ request()->routeIs('account.profile') ? 'active' : '' }}"><i class="bi bi-person"></i> Hồ sơ cá nhân</a>
                <a href="{{ route('site.catalog') }}" class="list-group-item list-group-item-action"><i class="bi bi-plus-circle"></i> Đặt thuê mới</a>
            </div>
        </div>
        <div class="col-lg-9">
            @yield('account')
        </div>
    </div>
</div>
@endsection

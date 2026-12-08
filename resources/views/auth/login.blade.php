@extends('layouts.site')
@section('title', 'Đăng nhập')

@section('content')
<div class="auth-wrap">
    <div class="container">
        <div class="auth-card row g-0 mx-auto" style="max-width:960px">
            <div class="col-md-6 d-none d-md-block">
                <div class="auth-side">
                    <img src="{{ asset('images/products/vay-mermaid-champagne.svg') }}" alt="" class="rounded-4">
                    <h3>Chào mừng trở lại</h3>
                    <p class="text-muted mb-0">Theo dõi booking, hợp đồng và lịch sử thanh toán của bạn mọi lúc.</p>
                </div>
            </div>
            <div class="col-md-6 p-4 p-lg-5">
                <span class="small-caps">Tài khoản</span>
                <h2 class="mt-2 mb-4">Đăng nhập</h2>
                <form method="post" action="{{ route('login') }}" novalidate>
                    @csrf
                    <div class="mb-3">
                        <label class="form-label required">Email hoặc số điện thoại</label>
                        <input name="login" value="{{ old('login') }}" class="form-control @error('login') is-invalid @enderror" autofocus required>
                        @error('login')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label required">Mật khẩu</label>
                        <input type="password" name="password" class="form-control @error('password') is-invalid @enderror" required>
                        @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <div class="form-check"><input class="form-check-input" type="checkbox" name="remember" id="remember"><label class="form-check-label small" for="remember">Ghi nhớ đăng nhập</label></div>
                        <a href="{{ route('password.request') }}" class="small">Quên mật khẩu?</a>
                    </div>
                    <button class="btn btn-lux w-100 btn-lg">Đăng nhập</button>
                </form>
                <p class="text-center small text-muted mt-4 mb-0">Chưa có tài khoản? <a href="{{ route('register') }}">Đăng ký ngay</a></p>
                @if (app()->environment('local'))
                    <div class="mt-4 p-3 rounded-4 small" style="background:var(--cream)">
                        <strong class="d-block mb-1"><i class="bi bi-key me-1"></i>Tài khoản demo (mật khẩu: <code>Password@123</code>)</strong>
                        admin@wdrms.vn · manager@wdrms.vn · staff@wdrms.vn · rental@wdrms.vn · cashier@wdrms.vn · inventory@wdrms.vn · customer@wdrms.vn
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection

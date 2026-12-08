@extends('layouts.site')
@section('title', 'Đăng ký')

@section('content')
<div class="auth-wrap">
    <div class="container">
        <div class="auth-card row g-0 mx-auto" style="max-width:1000px">
            <div class="col-md-5 d-none d-md-block">
                <div class="auth-side">
                    <img src="{{ asset('images/products/vay-ballgown-blush.svg') }}" alt="" class="rounded-4">
                    <h3>Bắt đầu hành trình</h3>
                    <p class="text-muted mb-0">Đặt thuê online, nhận hợp đồng điện tử và thông báo nhắc lịch nhận – trả đồ.</p>
                </div>
            </div>
            <div class="col-md-7 p-4 p-lg-5">
                <span class="small-caps">Khách hàng mới</span>
                <h2 class="mt-2 mb-4">Tạo tài khoản</h2>
                <form method="post" action="{{ route('register') }}" novalidate>
                    @csrf
                    <div class="mb-3">
                        <label class="form-label required">Họ và tên</label>
                        <input name="name" value="{{ old('name') }}" class="form-control @error('name') is-invalid @enderror" required>
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-sm-6">
                            <label class="form-label required">Email</label>
                            <input type="email" name="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" required>
                            @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label required">Số điện thoại</label>
                            <input name="phone" value="{{ old('phone') }}" class="form-control @error('phone') is-invalid @enderror" placeholder="09xxxxxxxx" required>
                            @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-sm-6">
                            <label class="form-label required">Mật khẩu</label>
                            <input type="password" name="password" class="form-control @error('password') is-invalid @enderror" required>
                            @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label required">Xác nhận mật khẩu</label>
                            <input type="password" name="password_confirmation" class="form-control" required>
                        </div>
                        <div class="form-text mt-1">Tối thiểu 8 ký tự, gồm chữ hoa, chữ thường và chữ số.</div>
                    </div>
                    <div class="form-check mb-4">
                        <input class="form-check-input @error('terms') is-invalid @enderror" type="checkbox" name="terms" value="1" id="terms" @checked(old('terms'))>
                        <label class="form-check-label small" for="terms">Tôi đồng ý với <a href="#">Điều khoản sử dụng</a> và <a href="#">Chính sách quyền riêng tư</a>.</label>
                        @error('terms')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <button class="btn btn-lux w-100 btn-lg">Đăng ký</button>
                </form>
                <p class="text-center small text-muted mt-4 mb-0">Đã có tài khoản? <a href="{{ route('login') }}">Đăng nhập</a></p>
            </div>
        </div>
    </div>
</div>
@endsection

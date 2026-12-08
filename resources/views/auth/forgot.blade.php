@extends('layouts.site')
@section('title', 'Quên mật khẩu')

@section('content')
<div class="auth-wrap">
    <div class="container">
        <div class="auth-card mx-auto p-4 p-lg-5" style="max-width:480px">
            <span class="small-caps">Khôi phục tài khoản</span>
            <h2 class="mt-2 mb-2">Quên mật khẩu</h2>
            <p class="text-muted small mb-4">Nhập email đã đăng ký, chúng tôi sẽ gửi liên kết đặt lại mật khẩu (hiệu lực 60 phút, chỉ dùng một lần).</p>
            <form method="post" action="{{ route('password.email') }}">
                @csrf
                <div class="mb-3">
                    <label class="form-label required">Email</label>
                    <input type="email" name="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" required>
                    @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <button class="btn btn-lux w-100">Gửi liên kết đặt lại</button>
            </form>
            <p class="text-center small mt-4 mb-0"><a href="{{ route('login') }}"><i class="bi bi-arrow-left me-1"></i>Quay lại đăng nhập</a></p>
        </div>
    </div>
</div>
@endsection

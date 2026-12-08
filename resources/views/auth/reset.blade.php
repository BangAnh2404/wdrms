@extends('layouts.site')
@section('title', 'Đặt lại mật khẩu')

@section('content')
<div class="auth-wrap">
    <div class="container">
        <div class="auth-card mx-auto p-4 p-lg-5" style="max-width:480px">
            <h2 class="mb-4">Đặt lại mật khẩu</h2>
            <form method="post" action="{{ route('password.update') }}">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">
                <div class="mb-3"><label class="form-label required">Email</label><input type="email" name="email" value="{{ old('email', $email) }}" class="form-control @error('email') is-invalid @enderror" required>@error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                <div class="mb-3"><label class="form-label required">Mật khẩu mới</label><input type="password" name="password" class="form-control @error('password') is-invalid @enderror" required>@error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                <div class="mb-4"><label class="form-label required">Xác nhận mật khẩu</label><input type="password" name="password_confirmation" class="form-control" required></div>
                <button class="btn btn-lux w-100">Cập nhật mật khẩu</button>
            </form>
        </div>
    </div>
</div>
@endsection

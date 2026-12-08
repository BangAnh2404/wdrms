@extends('account._layout')
@section('title', 'Hồ sơ cá nhân')

@section('account')
<div class="row g-3">
    <div class="col-md-7">
        <form method="post" action="{{ route('account.profile.update') }}" enctype="multipart/form-data" class="card-lux">
            @csrf @method('PUT')
            <div class="card-header">Thông tin cá nhân</div>
            <div class="card-body">
                <div class="d-flex align-items-center gap-3 mb-3">
                    <img src="{{ $user->avatar_url }}" width="72" height="72" class="rounded-circle" alt="">
                    <div><label class="form-label">Ảnh đại diện</label><input type="file" name="avatar" accept="image/*" class="form-control form-control-sm"></div>
                </div>
                <div class="mb-3"><label class="form-label required">Họ tên</label><input name="name" value="{{ old('name', $user->name) }}" class="form-control @error('name') is-invalid @enderror" required></div>
                <div class="row g-3 mb-3">
                    <div class="col-sm-6"><label class="form-label required">Email</label><input type="email" name="email" value="{{ old('email', $user->email) }}" class="form-control @error('email') is-invalid @enderror" required>@error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                    <div class="col-sm-6"><label class="form-label required">Số điện thoại</label><input name="phone" value="{{ old('phone', $user->phone) }}" class="form-control @error('phone') is-invalid @enderror" required>@error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-sm-8"><label class="form-label">Địa chỉ</label><input name="address" value="{{ old('address', $customer->address) }}" class="form-control"></div>
                    <div class="col-sm-4"><label class="form-label">Ngày sinh</label><input type="date" name="birthday" value="{{ old('birthday', $customer->birthday?->toDateString()) }}" class="form-control"></div>
                </div>
                <div class="mb-3">
                    <label class="form-label">Mật khẩu hiện tại <span class="text-muted">(bắt buộc nếu đổi email / SĐT)</span></label>
                    <input type="password" name="current_password" class="form-control @error('current_password') is-invalid @enderror">
                    @error('current_password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <button class="btn btn-lux">Lưu thay đổi</button>
            </div>
        </form>
    </div>
    <div class="col-md-5">
        <form method="post" action="{{ route('account.password.update') }}" class="card-lux">
            @csrf @method('PUT')
            <div class="card-header">Đổi mật khẩu</div>
            <div class="card-body">
                <div class="mb-3"><label class="form-label required">Mật khẩu hiện tại</label><input type="password" name="current_password" class="form-control" required></div>
                <div class="mb-3"><label class="form-label required">Mật khẩu mới</label><input type="password" name="password" class="form-control @error('password') is-invalid @enderror" required>@error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                <div class="mb-3"><label class="form-label required">Nhập lại mật khẩu mới</label><input type="password" name="password_confirmation" class="form-control" required></div>
                <button class="btn btn-outline-lux">Đổi mật khẩu</button>
            </div>
        </form>
    </div>
</div>
@endsection

@extends('layouts.admin')
@section('title', $customer->exists ? 'Sửa khách hàng' : 'Thêm khách hàng')
@section('breadcrumb')<a href="{{ route('admin.customers.index') }}">Khách hàng</a> <span class="mx-1">/</span> {{ $customer->exists ? $customer->code : 'Tạo mới' }}@endsection

@section('content')
<form method="post" action="{{ $customer->exists ? route('admin.customers.update', $customer) : route('admin.customers.store') }}" class="card-lux" style="max-width:860px">
    @csrf
    @if ($customer->exists) @method('PUT') @endif
    <div class="card-header">Thông tin khách hàng @if($customer->exists)<code>{{ $customer->code }}</code>@endif</div>
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-6"><label class="form-label required">Họ tên</label><input name="name" value="{{ old('name', $customer->name) }}" class="form-control @error('name') is-invalid @enderror" required>@error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
            <div class="col-md-6"><label class="form-label required">Số điện thoại</label><input name="phone" value="{{ old('phone', $customer->phone) }}" class="form-control @error('phone') is-invalid @enderror" required>@error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
            <div class="col-md-6"><label class="form-label">Email</label><input type="email" name="email" value="{{ old('email', $customer->email) }}" class="form-control @error('email') is-invalid @enderror">@error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
            <div class="col-md-3"><label class="form-label">Ngày sinh</label><input type="date" name="birthday" value="{{ old('birthday', $customer->birthday?->toDateString()) }}" class="form-control"></div>
            <div class="col-md-3"><label class="form-label">Giới tính</label>
                <select name="gender" class="form-select"><option value="">—</option>@foreach (['female' => 'Nữ', 'male' => 'Nam', 'other' => 'Khác'] as $k => $v)<option value="{{ $k }}" @selected(old('gender', $customer->gender) === $k)>{{ $v }}</option>@endforeach</select>
            </div>
            <div class="col-12"><label class="form-label">Địa chỉ</label><input name="address" value="{{ old('address', $customer->address) }}" class="form-control"></div>
            <div class="col-12"><label class="form-label">Ghi chú</label><textarea name="note" rows="3" class="form-control" placeholder="Số đo, sở thích, ngày cưới...">{{ old('note', $customer->note) }}</textarea></div>
        </div>
    </div>
    <div class="card-body border-top d-flex gap-2 justify-content-end">
        <a href="{{ url()->previous() }}" class="btn btn-outline-lux">Hủy</a>
        <button class="btn btn-lux"><i class="bi bi-check2 me-1"></i>Lưu</button>
    </div>
</form>
@endsection

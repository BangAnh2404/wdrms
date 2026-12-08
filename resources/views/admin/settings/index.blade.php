@extends('layouts.admin')
@section('title', 'Cấu hình hệ thống')

@section('content')
<form method="post" action="{{ route('admin.settings.update') }}" class="row g-3">
    @csrf @method('PUT')
    <div class="col-lg-6">
        <div class="card-lux mb-3">
            <div class="card-header">Thông tin cửa hàng</div>
            <div class="card-body">
                <div class="mb-3"><label class="form-label required">Tên cửa hàng</label><input name="store_name" value="{{ old('store_name', $settings['store_name']) }}" class="form-control" required></div>
                <div class="mb-3"><label class="form-label required">Địa chỉ</label><input name="store_address" value="{{ old('store_address', $settings['store_address']) }}" class="form-control" required></div>
                <div class="row g-2">
                    <div class="col-6"><label class="form-label required">Điện thoại</label><input name="store_phone" value="{{ old('store_phone', $settings['store_phone']) }}" class="form-control" required></div>
                    <div class="col-6"><label class="form-label required">Email</label><input name="store_email" value="{{ old('store_email', $settings['store_email']) }}" class="form-control" required></div>
                </div>
            </div>
        </div>
        <div class="card-lux">
            <div class="card-header">Tham số nghiệp vụ</div>
            <div class="card-body row g-3">
                <div class="col-6"><label class="form-label required">Thời gian vệ sinh giữa 2 lần thuê (ngày)</label><input type="number" name="cleaning_buffer_days" value="{{ old('cleaning_buffer_days', $settings['cleaning_buffer_days']) }}" class="form-control" min="0" max="14" required></div>
                <div class="col-6"><label class="form-label required">Phí trễ mặc định / ngày (₫)</label><input type="number" name="default_late_fee_per_day" value="{{ old('default_late_fee_per_day', $settings['default_late_fee_per_day']) }}" class="form-control" required data-money></div>
                <div class="col-6"><label class="form-label required">% hoàn cọc khi hủy</label><input type="number" name="cancel_refund_percent" value="{{ old('cancel_refund_percent', $settings['cancel_refund_percent']) }}" class="form-control" min="0" max="100" required></div>
                <div class="col-6"><label class="form-label required">Số ngày thuê tối đa</label><input type="number" name="max_rental_days" value="{{ old('max_rental_days', $settings['max_rental_days']) }}" class="form-control" required></div>
                <div class="col-6"><label class="form-label required">Đặt trước tối thiểu (ngày)</label><input type="number" name="min_booking_lead_days" value="{{ old('min_booking_lead_days', $settings['min_booking_lead_days']) }}" class="form-control" required></div>
                <div class="col-6 d-flex align-items-end"><div class="small text-muted"><i class="bi bi-globe me-1"></i>Múi giờ: Asia/Ho_Chi_Minh · Tiền tệ: VND</div></div>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card-lux">
            <div class="card-header">Điều khoản & chính sách hợp đồng</div>
            <div class="card-body">
                <div class="mb-3"><label class="form-label required">Điều khoản chung</label><textarea name="contract_terms" class="form-control" rows="7" required>{{ old('contract_terms', $settings['contract_terms']) }}</textarea></div>
                <div class="mb-3"><label class="form-label required">Chính sách trả trễ</label><textarea name="late_policy" class="form-control" rows="3" required>{{ old('late_policy', $settings['late_policy']) }}</textarea></div>
                <div class="mb-3"><label class="form-label required">Chính sách hư hỏng</label><textarea name="damage_policy" class="form-control" rows="3" required>{{ old('damage_policy', $settings['damage_policy']) }}</textarea></div>
                <p class="small text-muted mb-0"><i class="bi bi-info-circle me-1"></i>Điều khoản được sao chép vào hợp đồng tại thời điểm sinh – thay đổi không ảnh hưởng hợp đồng cũ (BR-013).</p>
            </div>
        </div>
    </div>
    <div class="col-12 text-end"><button class="btn btn-lux btn-lg"><i class="bi bi-check2 me-1"></i>Lưu cấu hình</button></div>
</form>
@endsection

@extends('layouts.print')
@section('title', 'Hợp đồng ' . $contract->code)
@section('meta')Số: <strong>{{ $contract->code }}</strong><br>Ngày lập: {{ $contract->created_at->format('d/m/Y') }}@endsection

@section('doc')
<h1 class="mb-1">HỢP ĐỒNG THUÊ TRANG PHỤC CƯỚI</h1>
<p class="text-center text-muted small mb-4">Trạng thái: {{ status_label('contract', $contract->status) }}</p>
<div class="row mb-3">
    <div class="col-6">
        <h6 class="serif">BÊN CHO THUÊ (Bên A)</h6>
        <div class="small">{{ $contract->lessor_info['name'] ?? '' }}<br>{{ $contract->lessor_info['address'] ?? '' }}<br>ĐT: {{ $contract->lessor_info['phone'] ?? '' }}</div>
    </div>
    <div class="col-6">
        <h6 class="serif">BÊN THUÊ (Bên B)</h6>
        <div class="small">{{ $contract->customer_info['name'] ?? '' }} ({{ $contract->customer_info['code'] ?? '' }})<br>ĐT: {{ $contract->customer_info['phone'] ?? '' }}<br>{{ $contract->customer_info['address'] ?? '' }}</div>
    </div>
</div>
<p class="small"><strong>Thời gian thuê:</strong> từ {{ fdate($contract->start_date) }} đến {{ fdate($contract->end_date) }}.</p>
<table class="small mb-3">
    <thead><tr><th>#</th><th>Trang phục</th><th>Mã tài sản</th><th class="text-end">Đơn giá/ngày</th><th class="text-center">Số ngày</th><th class="text-end">Thành tiền</th></tr></thead>
    <tbody>
    @foreach ($contract->items as $it)
        <tr><td>{{ $loop->iteration }}</td><td>{{ $it->product_name }}</td><td>{{ $it->inventoryItem->code }}</td><td class="text-end">{{ money($it->unit_price) }}</td><td class="text-center">{{ $it->days }}</td><td class="text-end">{{ money($it->line_total) }}</td></tr>
    @endforeach
    <tr><td colspan="5" class="text-end">Giảm giá</td><td class="text-end">− {{ money($contract->discount) }}</td></tr>
    <tr><td colspan="5" class="text-end fw-bold">Tổng tiền thuê</td><td class="text-end fw-bold">{{ money($contract->rental_total) }}</td></tr>
    <tr><td colspan="5" class="text-end">Tiền đặt cọc</td><td class="text-end">{{ money($contract->deposit) }}</td></tr>
    @if ($contract->fees())<tr><td colspan="5" class="text-end">Phí phát sinh (trễ + hư hỏng)</td><td class="text-end">{{ money($contract->fees()) }}</td></tr>@endif
    </tbody>
</table>
<h6 class="serif">Điều khoản</h6>
<p class="small" style="white-space:pre-line">{{ $contract->terms }}</p>
<p class="small"><strong>Chính sách trả trễ:</strong> {{ $contract->late_policy }}</p>
<p class="small"><strong>Chính sách hư hỏng:</strong> {{ $contract->damage_policy }}</p>
<div class="row text-center mt-5 small">
    <div class="col-6"><strong>ĐẠI DIỆN BÊN A</strong><div class="sign"></div>{{ $contract->confirmer?->name }}<br><span class="text-muted">{{ $contract->confirmed_at?->format('d/m/Y H:i') }}</span></div>
    <div class="col-6"><strong>BÊN B</strong><div class="sign"></div>{{ $contract->customer_info['name'] ?? '' }}<br><span class="text-muted">{{ $contract->customer_accepted_at ? 'Đã xác nhận điện tử ' . $contract->customer_accepted_at->format('d/m/Y H:i') : '' }}</span></div>
</div>
@endsection

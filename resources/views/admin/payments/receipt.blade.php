@extends('layouts.print')
@section('title', 'Biên nhận ' . $payment->code)
@section('meta')Số: <strong>{{ $payment->code }}</strong><br>{{ $payment->paid_at->format('H:i d/m/Y') }}@endsection

@section('doc')
<h1 class="mb-4">BIÊN NHẬN THANH TOÁN</h1>
<table class="small mb-4">
    <tr><th style="width:220px">Khách hàng</th><td>{{ $payment->customer->name }} ({{ $payment->customer->code }}) – {{ $payment->customer->phone }}</td></tr>
    <tr><th>Hợp đồng</th><td>{{ $payment->contract->code }}</td></tr>
    <tr><th>Nội dung</th><td>{{ config('wdrms.payment_types.' . $payment->type) }} {{ $payment->note ? '– ' . $payment->note : '' }}</td></tr>
    <tr><th>Phương thức</th><td>{{ config('wdrms.payment_methods.' . $payment->method) }} {{ $payment->reference ? '(Mã tham chiếu: ' . $payment->reference . ')' : '' }}</td></tr>
    <tr><th>Trạng thái</th><td>{{ status_label('payment', $payment->status) }}</td></tr>
    <tr><th>Số tiền</th><td class="fs-5 fw-bold">{{ money($payment->amount) }}</td></tr>
</table>
<p class="small text-muted">Biên nhận nội bộ, không thay thế hóa đơn điện tử theo quy định (FR-051).</p>
<div class="row text-center mt-5 small">
    <div class="col-6"><strong>NGƯỜI NỘP TIỀN</strong><div class="sign"></div>{{ $payment->customer->name }}</div>
    <div class="col-6"><strong>NGƯỜI THU</strong><div class="sign"></div>{{ $payment->user?->name }}</div>
</div>
@endsection

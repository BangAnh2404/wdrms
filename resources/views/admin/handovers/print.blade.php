@extends('layouts.print')
@section('title', 'Biên bản giao nhận ' . $handover->code)
@section('meta')Số: <strong>{{ $handover->code }}</strong><br>Hợp đồng: {{ $handover->contract->code }}@endsection

@section('doc')
<h1 class="mb-4">BIÊN BẢN GIAO NHẬN TRANG PHỤC</h1>
<p class="small">Hôm nay, lúc <strong>{{ $handover->handed_at->format('H:i \n\g\à\y d/m/Y') }}</strong>, nhân viên <strong>{{ $handover->staff?->name }}</strong> đã bàn giao cho
    <strong>{{ $handover->receiver_name }}</strong> ({{ $handover->receiver_phone }}) các tài sản theo hợp đồng <strong>{{ $handover->contract->code }}</strong>:</p>
<table class="small mb-3">
    <thead><tr><th>#</th><th>Trang phục</th><th>Mã tài sản</th></tr></thead>
    <tbody>@foreach ($handover->contract->items as $it)<tr><td>{{ $loop->iteration }}</td><td>{{ $it->product_name }}</td><td>{{ $it->inventoryItem->code }}</td></tr>@endforeach</tbody>
</table>
<p class="small"><strong>Tình trạng khi giao:</strong> {{ $handover->condition_note }}</p>
<p class="small"><strong>Phụ kiện đi kèm:</strong> {{ $handover->accessories ?: 'Không' }}</p>
<p class="small"><strong>Hạn trả:</strong> {{ fdate($handover->contract->end_date) }}</p>
@if ($handover->images)<div class="d-flex gap-2 flex-wrap mb-3">@foreach ($handover->images as $img)<img src="{{ media_url($img) }}" style="width:120px;height:120px;object-fit:cover" class="rounded">@endforeach</div>@endif
<div class="row text-center mt-5 small">
    <div class="col-6"><strong>BÊN GIAO</strong><div class="sign"></div>{{ $handover->staff?->name }}</div>
    <div class="col-6"><strong>BÊN NHẬN</strong><div class="sign"></div>{{ $handover->receiver_name }}<br><span class="text-muted">{{ $handover->customer_confirmed ? 'Đã xác nhận nhận đủ' : '' }}</span></div>
</div>
@endsection

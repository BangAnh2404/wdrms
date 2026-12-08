@extends('layouts.admin')
@section('title', 'Giao trang phục – ' . $contract->code)
@section('breadcrumb')<a href="{{ route('admin.contracts.index') }}">Hợp đồng</a> <span class="mx-1">/</span> <a href="{{ route('admin.contracts.show', $contract) }}">{{ $contract->code }}</a> <span class="mx-1">/</span> Giao đồ@endsection

@section('content')
<form method="post" action="{{ route('admin.handovers.store', $contract) }}" enctype="multipart/form-data" class="row g-3">
    @csrf
    <div class="col-lg-7">
        <div class="card-lux mb-3">
            <div class="card-header">Danh sách tài sản giao</div>
            <table class="table table-lux">
                <thead><tr><th>Trang phục</th><th>Mã tài sản</th><th>Tình trạng</th></tr></thead>
                <tbody>
                @foreach ($contract->items as $it)
                    <tr><td>{{ $it->product_name }}</td><td><code>{{ $it->inventoryItem->code }}</code></td><td>{!! status_badge('item', $it->inventoryItem->status) !!}</td></tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <div class="card-lux">
            <div class="card-header">Kiểm tra tình trạng trước khi giao</div>
            <div class="card-body">
                <div class="mb-3"><label class="form-label required">Tình trạng trước khi giao</label><textarea name="condition_note" class="form-control" rows="3" required placeholder="VD: Váy sạch, không rách, đủ khuy và dây đai...">{{ old('condition_note') }}</textarea></div>
                <div class="mb-3"><label class="form-label">Phụ kiện đi kèm</label><input name="accessories" value="{{ old('accessories') }}" class="form-control" placeholder="Khăn voan, kẹp tóc, túi bảo quản..."></div>
                <label class="form-label">Hình ảnh hiện trạng</label>
                <input type="file" name="images[]" multiple accept="image/*" class="form-control" data-preview="#hvPreview">
                <div id="hvPreview" class="d-flex gap-2 flex-wrap mt-2"></div>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card-lux">
            <div class="card-header">Thông tin giao nhận</div>
            <div class="card-body">
                <div class="mb-3"><label class="form-label required">Thời gian giao</label><input type="datetime-local" name="handed_at" value="{{ old('handed_at', now()->format('Y-m-d\TH:i')) }}" class="form-control" required></div>
                <div class="mb-3"><label class="form-label">Nhân viên giao</label><input class="form-control" value="{{ auth()->user()->name }}" disabled></div>
                <div class="mb-3"><label class="form-label required">Người nhận</label><input name="receiver_name" value="{{ old('receiver_name', $contract->customer_info['name'] ?? $contract->customer->name) }}" class="form-control" required></div>
                <div class="mb-3"><label class="form-label">SĐT người nhận</label><input name="receiver_phone" value="{{ old('receiver_phone', $contract->customer_info['phone'] ?? '') }}" class="form-control"></div>
                @if ($contract->balance() > 0)<div class="alert alert-warning small py-2"><i class="bi bi-exclamation-triangle me-1"></i>Khách còn {{ money($contract->balance()) }} tiền thuê chưa thanh toán.</div>@endif
                <div class="form-check mb-3 p-3 rounded-3" style="background:var(--cream)">
                    <input class="form-check-input ms-0 me-2" type="checkbox" name="customer_confirmed" value="1" id="cc" required>
                    <label class="form-check-label" for="cc">Khách hàng xác nhận đã nhận đủ tài sản và phụ kiện như mô tả.</label>
                </div>
                <button class="btn btn-lux w-100"><i class="bi bi-box-arrow-up-right me-1"></i>Xác nhận giao đồ</button>
            </div>
        </div>
    </div>
</form>
@endsection

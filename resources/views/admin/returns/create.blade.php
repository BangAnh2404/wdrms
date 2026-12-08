@extends('layouts.admin')
@section('title', 'Nhận trả đồ – ' . $contract->code)
@section('breadcrumb')<a href="{{ route('admin.contracts.show', $contract) }}">{{ $contract->code }}</a> <span class="mx-1">/</span> Nhận trả@endsection

@section('content')
@php
    $lateDays = max(0, (int) $contract->end_date->diffInDays(today(), false));
    $latePerDay = $contract->items->sum('late_fee_per_day');
@endphp
<form method="post" action="{{ route('admin.returns.store', $contract) }}" enctype="multipart/form-data" class="row g-3">
    @csrf
    <div class="col-lg-8">
        <div class="card-lux mb-3">
            <div class="card-header">Kiểm tra tình trạng từng tài sản</div>
            <div class="card-body">
                @foreach ($contract->items as $it)
                    @php $iid = $it->inventory_item_id; @endphp
                    <div class="p-3 rounded-4 mb-3" style="background:var(--cream)">
                        <div class="d-flex justify-content-between mb-2"><div><strong>{{ $it->product_name }}</strong> <code>{{ $it->inventoryItem->code }}</code></div><small class="text-muted">Giá trị tham chiếu: {{ money($it->product?->asset_value) }}</small></div>
                        <div class="row g-2">
                            <div class="col-md-4">
                                <label class="form-label small">Tình trạng</label>
                                <select name="items[{{ $iid }}][condition]" class="form-select cond" data-target="fee{{ $iid }}">
                                    @foreach (config('wdrms.conditions') as $k => $l)<option value="{{ $k }}" @selected(old("items.$iid.condition") === $k)>{{ $l }}</option>@endforeach
                                </select>
                            </div>
                            <div class="col-md-3"><label class="form-label small">Loại hư hỏng</label><input name="items[{{ $iid }}][damage_type]" value="{{ old("items.$iid.damage_type") }}" class="form-control" placeholder="Rách, ố, mất khuy..."></div>
                            <div class="col-md-3"><label class="form-label small">Phí đề xuất (₫)</label><input type="number" min="0" step="1000" name="items[{{ $iid }}][fee]" id="fee{{ $iid }}" value="{{ old("items.$iid.fee", 0) }}" class="form-control"></div>
                            <div class="col-md-2"><label class="form-label small">Ghi chú</label><input name="items[{{ $iid }}][note]" value="{{ old("items.$iid.note") }}" class="form-control"></div>
                        </div>
                    </div>
                @endforeach
                <label class="form-label">Hình ảnh bằng chứng <span class="text-muted">(bắt buộc nếu có phí hư hỏng – BR-014)</span></label>
                <input type="file" name="images[]" multiple accept="image/*" class="form-control" data-preview="#rtPreview">
                <div id="rtPreview" class="d-flex gap-2 flex-wrap mt-2"></div>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card-lux">
            <div class="card-header">Thông tin trả</div>
            <div class="card-body">
                <dl class="kv small mb-3"><dt>Khách hàng</dt><dd>{{ $contract->customer->name }}</dd><dt>Hạn trả</dt><dd>{{ fdate($contract->end_date) }}</dd></dl>
                <div class="mb-3"><label class="form-label required">Thời gian trả thực tế</label><input type="datetime-local" name="returned_at" value="{{ old('returned_at', now()->format('Y-m-d\TH:i')) }}" class="form-control" required></div>
                <div class="mb-3"><label class="form-label required">Người trả</label><input name="returned_by" value="{{ old('returned_by', $contract->customer->name) }}" class="form-control" required></div>
                <div class="mb-3"><label class="form-label">Ghi chú</label><textarea name="note" class="form-control" rows="2">{{ old('note') }}</textarea></div>
                <div class="money-box mb-3">
                    <div class="row-line"><span>Số ngày trễ (dự kiến)</span><span class="{{ $lateDays ? 'text-danger' : '' }}">{{ $lateDays }}</span></div>
                    <div class="row-line"><span>Đơn giá phạt / ngày</span><span>{{ money($latePerDay) }}</span></div>
                    <div class="row-line total"><span>Phí trả trễ</span><span>{{ money($lateDays * $latePerDay) }}</span></div>
                </div>
                <p class="small text-muted"><i class="bi bi-info-circle me-1"></i>Phí trễ = số ngày trễ × đơn giá phạt (FR-043). Phí hư hỏng sẽ chờ quản lý duyệt. Tài sản sẽ chuyển sang Vệ sinh / Sửa chữa, không tự động về Sẵn sàng (BR-015).</p>
                <button class="btn btn-lux w-100" data-confirm-skip><i class="bi bi-check2-circle me-1"></i>Xác nhận nhận trả</button>
            </div>
        </div>
    </div>
</form>
@endsection

@push('scripts')
<script>
document.querySelectorAll('.cond').forEach(function (s) {
    var f = function () { var i = document.getElementById(s.dataset.target); var free = ['normal', 'dirty'].includes(s.value); i.disabled = free; if (free) i.value = 0; };
    s.addEventListener('change', f); f();
});
</script>
@endpush

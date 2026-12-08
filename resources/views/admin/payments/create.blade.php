@extends('layouts.admin')
@section('title', 'Ghi nhận thanh toán')
@section('breadcrumb')<a href="{{ route('admin.payments.index') }}">Thanh toán</a> <span class="mx-1">/</span> Ghi nhận@endsection

@section('content')
<div class="row g-3">
    <div class="col-lg-7">
        <form method="get" class="filter-bar">
            <label class="form-label small">Chọn hợp đồng</label>
            <select name="contract" class="form-select" onchange="this.form.submit()">
                <option value="">— Chọn hợp đồng cần thu tiền —</option>
                @foreach ($contracts as $c)<option value="{{ $c->id }}" @selected($contract?->id === $c->id)>{{ $c->code }} – {{ $c->customer->name }} ({{ status_label('contract', $c->status) }})</option>@endforeach
            </select>
        </form>
        @if ($contract)
            @php
                $rentalPaid = (int) $contract->payments->where('status', 'success')->where('type', 'rental')->sum('amount');
                $feePaid = (int) $contract->payments->where('status', 'success')->where('type', 'fee')->sum('amount');
                $suggest = $contract->depositRemaining() > 0 ? 'deposit' : ($contract->rental_total > $rentalPaid ? 'rental' : 'fee');
                $limits = ['deposit' => $contract->depositRemaining(), 'rental' => max(0, $contract->rental_total - $rentalPaid), 'fee' => max(0, $contract->fees() - $feePaid)];
            @endphp
            <form method="post" action="{{ route('admin.payments.store') }}" class="card-lux">
                @csrf
                <input type="hidden" name="contract_id" value="{{ $contract->id }}">
                <div class="card-header">Thông tin giao dịch</div>
                <div class="card-body row g-3">
                    <div class="col-md-6"><label class="form-label required">Loại khoản thu</label>
                        <select name="type" class="form-select" id="ptype">@foreach (config('wdrms.payment_types') as $k => $l)<option value="{{ $k }}" data-limit="{{ $limits[$k] }}" @selected(old('type', $suggest) === $k)>{{ $l }} (còn {{ money($limits[$k]) }})</option>@endforeach</select>
                    </div>
                    <div class="col-md-6"><label class="form-label required">Số tiền (₫)</label><input type="number" name="amount" id="pamount" value="{{ old('amount', $limits[$suggest]) }}" min="1000" step="1000" class="form-control @error('amount') is-invalid @enderror" data-money required>@error('amount')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                    <div class="col-md-6"><label class="form-label required">Phương thức</label><select name="method" class="form-select">@foreach (config('wdrms.payment_methods') as $k => $l)<option value="{{ $k }}" @selected(old('method') === $k)>{{ $l }}</option>@endforeach</select></div>
                    <div class="col-md-6"><label class="form-label">Mã tham chiếu ngân hàng / cổng TT</label><input name="reference" value="{{ old('reference') }}" class="form-control @error('reference') is-invalid @enderror">@error('reference')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                    <div class="col-md-6"><label class="form-label required">Kết quả</label><select name="status" class="form-select">@foreach (config('wdrms.statuses.payment') as $k => [$l])<option value="{{ $k }}" @selected(old('status', 'success') === $k)>{{ $l }}</option>@endforeach</select></div>
                    <div class="col-md-6"><label class="form-label">Hạn thanh toán phần còn lại</label><input type="date" name="due_date" value="{{ old('due_date') }}" class="form-control"></div>
                    <div class="col-12"><label class="form-label">Ghi chú</label><input name="note" value="{{ old('note') }}" class="form-control"></div>
                </div>
                <div class="card-body border-top d-flex justify-content-end gap-2">
                    <a href="{{ route('admin.contracts.show', $contract) }}" class="btn btn-outline-lux">Hủy</a>
                    <button class="btn btn-lux"><i class="bi bi-check2 me-1"></i>Ghi nhận</button>
                </div>
            </form>
        @else
            <div class="card-lux empty-state"><i class="bi bi-file-earmark-text"></i>Chọn hợp đồng để ghi nhận thanh toán.</div>
        @endif
    </div>
    @if ($contract)
        <div class="col-lg-5">
            <div class="card-lux">
                <div class="card-header">{{ $contract->code }} · {{ $contract->customer->name }}</div>
                <div class="card-body">@include('partials.contract-money')</div>
            </div>
        </div>
    @endif
</div>
@endsection

@push('scripts')
<script>
var pt = document.getElementById('ptype');
pt && pt.addEventListener('change', function () { document.getElementById('pamount').value = pt.selectedOptions[0].dataset.limit; document.getElementById('pamount').dispatchEvent(new Event('input')); });
</script>
@endpush

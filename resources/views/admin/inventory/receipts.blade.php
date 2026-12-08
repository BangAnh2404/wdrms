@extends('layouts.admin')
@section('title', 'Phiếu nhập kho')
@section('breadcrumb')<a href="{{ route('admin.inventory.index') }}">Kho & tài sản</a> <span class="mx-1">/</span> Nhập kho@endsection

@section('content')
<div class="row g-3">
    @can('inventory.manage')
    <div class="col-lg-4">
        <form method="post" action="{{ route('admin.inventory.receipts.store') }}" class="card-lux">
            @csrf
            <div class="card-header">Lập phiếu nhập</div>
            <div class="card-body">
                <div class="mb-3"><label class="form-label required">Sản phẩm</label><select name="product_id" class="form-select" required><option value="">— Chọn —</option>@foreach ($products as $p)<option value="{{ $p->id }}" @selected(old('product_id') == $p->id)>{{ $p->code }} – {{ $p->name }}</option>@endforeach</select></div>
                <div class="row g-2 mb-3">
                    <div class="col-6"><label class="form-label required">Ngày nhập</label><input type="date" name="received_at" value="{{ old('received_at', now()->toDateString()) }}" class="form-control" required></div>
                    <div class="col-6"><label class="form-label required">Số lượng</label><input type="number" name="quantity" value="{{ old('quantity', 1) }}" min="1" max="100" class="form-control" required></div>
                </div>
                <div class="mb-3"><label class="form-label">Nhà cung cấp</label><input name="supplier" value="{{ old('supplier') }}" class="form-control"></div>
                <div class="mb-3"><label class="form-label">Giá trị / chiếc (₫)</label><input type="number" name="unit_value" value="{{ old('unit_value') }}" class="form-control" data-money></div>
                <div class="mb-3"><label class="form-label">Ghi chú</label><textarea name="note" class="form-control" rows="2">{{ old('note') }}</textarea></div>
                <button class="btn btn-lux w-100">Nhập kho & tạo mã tài sản</button>
            </div>
        </form>
    </div>
    @endcan
    <div class="col">
        <div class="card-lux">
            <div class="table-responsive">
                <table class="table table-lux">
                    <thead><tr><th>Mã phiếu</th><th>Ngày</th><th>Sản phẩm</th><th>NCC</th><th class="text-center">SL</th><th class="text-end">Giá trị</th><th>Người nhập</th></tr></thead>
                    <tbody>
                    @forelse ($receipts as $r)
                        <tr><td class="fw-600">{{ $r->code }}</td><td class="small">{{ fdate($r->received_at) }}</td><td>{{ $r->product->name }}</td><td class="small">{{ $r->supplier ?: '—' }}</td><td class="text-center">{{ $r->quantity }}</td><td class="text-end">{{ money($r->unit_value * $r->quantity) }}</td><td class="small">{{ $r->user?->name }}</td></tr>
                    @empty
                        <tr><td colspan="7"><div class="empty-state"><i class="bi bi-inbox"></i>Chưa có phiếu nhập.</div></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        <div class="mt-3">{{ $receipts->links() }}</div>
    </div>
</div>
@endsection

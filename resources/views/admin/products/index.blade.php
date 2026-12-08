@extends('layouts.admin')
@section('title', 'Sản phẩm')
@section('actions')
    @can('products.manage')<a href="{{ route('admin.products.create') }}" class="btn btn-lux"><i class="bi bi-plus-lg me-1"></i>Thêm sản phẩm</a>@endcan
@endsection

@section('content')
<form class="filter-bar row g-2 align-items-end">
    <div class="col-md-3"><label class="form-label small">Tìm kiếm</label><input name="q" value="{{ request('q') }}" class="form-control" placeholder="Tên, mã, SKU..."></div>
    <div class="col-6 col-md-2"><label class="form-label small">Danh mục</label><select name="category" class="form-select"><option value="">Tất cả</option>@foreach ($categories as $c)<option value="{{ $c->id }}" @selected(request('category') == $c->id)>{{ $c->name }}</option>@endforeach</select></div>
    <div class="col-6 col-md-1"><label class="form-label small">Size</label><select name="size" class="form-select"><option value="">—</option>@foreach ($sizes as $s)<option @selected(request('size') === $s)>{{ $s }}</option>@endforeach</select></div>
    <div class="col-6 col-md-2"><label class="form-label small">Giá từ</label><input type="number" name="min" value="{{ request('min') }}" class="form-control" step="100000"></div>
    <div class="col-6 col-md-2"><label class="form-label small">Trạng thái</label><select name="status" class="form-select"><option value="">Tất cả</option>@foreach (config('wdrms.statuses.product') as $k => [$l])<option value="{{ $k }}" @selected(request('status') === $k)>{{ $l }}</option>@endforeach</select></div>
    <div class="col-md-2 d-flex gap-2"><button class="btn btn-lux flex-grow-1">Lọc</button><a href="{{ route('admin.products.index') }}" class="btn btn-outline-lux">Xóa</a></div>
</form>

<div class="card-lux">
    <div class="table-responsive">
        <table class="table table-lux">
            <thead><tr><th>Sản phẩm</th><th>Danh mục</th><th>Size / Màu</th><th class="text-end">Giá thuê/ngày</th><th class="text-end">Cọc</th><th class="text-center">Tài sản</th><th class="text-center">Lượt thuê</th><th>Trạng thái</th><th></th></tr></thead>
            <tbody>
            @forelse ($products as $p)
                <tr>
                    <td><div class="d-flex gap-2 align-items-center"><img src="{{ $p->image_url }}" class="thumb" alt=""><div><a href="{{ route('admin.products.show', $p) }}" class="fw-600">{{ $p->name }}</a><br><small class="text-muted">{{ $p->code }} · {{ $p->sku }}</small></div></div></td>
                    <td class="small">{{ $p->category->name }}</td>
                    <td class="small">{{ $p->size ?: '—' }} / {{ $p->color ?: '—' }}</td>
                    <td class="text-end fw-600">{{ money($p->rental_price) }}</td>
                    <td class="text-end small">{{ money($p->deposit_amount) }}</td>
                    <td class="text-center"><span class="text-success fw-600">{{ $p->available_count }}</span><span class="text-muted">/{{ $p->items_count }}</span></td>
                    <td class="text-center">{{ $p->booking_items_count }}</td>
                    <td>{!! status_badge('product', $p->status) !!}</td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('admin.products.show', $p) }}" class="btn btn-outline-lux btn-icon btn-sm"><i class="bi bi-eye"></i></a>
                        @can('products.manage')<a href="{{ route('admin.products.edit', $p) }}" class="btn btn-outline-lux btn-icon btn-sm"><i class="bi bi-pencil"></i></a>@endcan
                    </td>
                </tr>
            @empty
                <tr><td colspan="9"><div class="empty-state"><i class="bi bi-handbag"></i>Không có sản phẩm.</div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="d-flex justify-content-between align-items-center mt-3"><small class="text-muted">Tổng {{ $products->total() }} sản phẩm</small>{{ $products->links() }}</div>
@endsection

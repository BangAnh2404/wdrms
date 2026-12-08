@extends('layouts.admin')
@section('title', $product->name)
@section('breadcrumb')<a href="{{ route('admin.products.index') }}">Sản phẩm</a> <span class="mx-1">/</span> {{ $product->code }}@endsection
@section('actions')
    <a href="{{ route('site.product', $product) }}" target="_blank" class="btn btn-outline-lux btn-sm"><i class="bi bi-box-arrow-up-right me-1"></i>Xem trên web</a>
    @can('products.manage')
        <form method="post" action="{{ route('admin.products.toggle', $product) }}" data-confirm="{{ $product->status === 'active' ? 'Ngừng kinh doanh: sản phẩm không xuất hiện cho thuê mới nhưng vẫn giữ lịch sử.' : 'Mở lại kinh doanh sản phẩm này?' }}">@csrf
            <button class="btn btn-outline-lux btn-sm">{{ $product->status === 'active' ? 'Ngừng kinh doanh' : 'Mở lại kinh doanh' }}</button>
        </form>
        <a href="{{ route('admin.products.edit', $product) }}" class="btn btn-lux btn-sm"><i class="bi bi-pencil me-1"></i>Sửa</a>
    @endcan
@endsection

@section('content')
<div class="row g-3">
    <div class="col-lg-4">
        <div class="card-lux overflow-hidden">
            <img src="{{ $product->image_url }}" class="w-100" style="aspect-ratio:3/4;object-fit:cover" alt="">
            @if ($product->images->count() > 1)
                <div class="d-flex gap-2 p-2 flex-wrap">@foreach ($product->images as $img)<img src="{{ $img->url }}" style="width:52px;height:66px;object-fit:cover" class="rounded-2" alt="">@endforeach</div>
            @endif
        </div>
    </div>
    <div class="col-lg-8">
        <div class="row g-3 mb-3">
            <div class="col-md-4"><div class="stat-card tone-champ p-3"><div class="label mt-0">Giá thuê / ngày</div><div class="value fs-5">{{ money($product->rental_price) }}</div></div></div>
            <div class="col-md-4"><div class="stat-card tone-blush p-3"><div class="label mt-0">Số lượt thuê</div><div class="value fs-5">{{ $stats['rentals'] }}</div></div></div>
            <div class="col-md-4"><div class="stat-card tone-sage p-3"><div class="label mt-0">Doanh thu tích lũy</div><div class="value fs-5">{{ money($stats['revenue']) }}</div></div></div>
        </div>
        <div class="card-lux mb-3">
            <div class="card-header">Thông tin {!! status_badge('product', $product->status) !!}</div>
            <div class="card-body">
                <dl class="kv">
                    <dt>Mã / SKU</dt><dd>{{ $product->code }} / {{ $product->sku }}</dd>
                    <dt>Danh mục</dt><dd>{{ $product->category->name }}</dd>
                    <dt>Size · Màu</dt><dd>{{ $product->size ?: '—' }} · {{ $product->color ?: '—' }}</dd>
                    <dt>Chất liệu</dt><dd>{{ $product->material ?: '—' }}</dd>
                    <dt>Thương hiệu</dt><dd>{{ $product->brand ?: '—' }}</dd>
                    <dt>Tiền cọc</dt><dd>{{ money($product->deposit_amount) }}</dd>
                    <dt>Phí trễ / ngày</dt><dd>{{ $product->late_fee_per_day ? money($product->late_fee_per_day) : 'Theo cấu hình mặc định' }}</dd>
                    <dt>Giá trị tài sản</dt><dd>{{ money($product->asset_value) }}</dd>
                    <dt>Mô tả</dt><dd class="fw-normal">{{ $product->description }}</dd>
                </dl>
            </div>
        </div>
        <div class="card-lux">
            <div class="card-header">Đơn vị tài sản vật lý ({{ $product->items->count() }}) @can('inventory.manage')<a href="{{ route('admin.inventory.receipts') }}" class="btn btn-outline-lux btn-sm">Nhập thêm</a>@endcan</div>
            <table class="table table-lux">
                <thead><tr><th>Mã tài sản</th><th>Tình trạng</th><th>Ghi chú</th><th>Ngày nhập</th><th></th></tr></thead>
                <tbody>
                @forelse ($product->items as $it)
                    <tr><td><code>{{ $it->code }}</code></td><td>{!! status_badge('item', $it->status) !!}</td><td class="small">{{ $it->condition_note ?: '—' }}</td><td class="small">{{ fdate($it->acquired_at) }}</td><td class="text-end">@can('inventory.view')<a href="{{ route('admin.inventory.show', $it) }}" class="btn btn-outline-lux btn-sm">Lịch sử</a>@endcan</td></tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-4">Chưa có tài sản vật lý – hãy nhập kho.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

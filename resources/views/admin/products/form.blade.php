@extends('layouts.admin')
@section('title', $product->exists ? 'Sửa sản phẩm' : 'Thêm sản phẩm')
@section('breadcrumb')<a href="{{ route('admin.products.index') }}">Sản phẩm</a> <span class="mx-1">/</span> {{ $product->exists ? $product->code : 'Tạo mới' }}@endsection

@section('content')
<form method="post" enctype="multipart/form-data" action="{{ $product->exists ? route('admin.products.update', $product) : route('admin.products.store') }}">
    @csrf
    @if ($product->exists) @method('PUT') @endif
    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card-lux mb-3">
                <div class="card-header">Thông tin cơ bản</div>
                <div class="card-body row g-3">
                    <div class="col-md-4"><label class="form-label required">Mã sản phẩm</label><input name="code" value="{{ old('code', $product->code) }}" class="form-control text-uppercase @error('code') is-invalid @enderror" required placeholder="WD001">@error('code')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                    <div class="col-md-4"><label class="form-label required">SKU</label><input name="sku" value="{{ old('sku', $product->sku) }}" class="form-control @error('sku') is-invalid @enderror" required>@error('sku')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                    <div class="col-md-4"><label class="form-label required">Danh mục</label><select name="category_id" class="form-select" required>@foreach ($categories as $c)<option value="{{ $c->id }}" @selected(old('category_id', $product->category_id) == $c->id)>{{ $c->name }}</option>@endforeach</select></div>
                    <div class="col-12"><label class="form-label required">Tên sản phẩm</label><input name="name" value="{{ old('name', $product->name) }}" class="form-control @error('name') is-invalid @enderror" required>@error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                    <div class="col-12"><label class="form-label">Mô tả</label><textarea name="description" rows="4" class="form-control">{{ old('description', $product->description) }}</textarea></div>
                    <div class="col-md-3"><label class="form-label">Thương hiệu</label><input name="brand" value="{{ old('brand', $product->brand) }}" class="form-control"></div>
                    <div class="col-md-3"><label class="form-label">Kích thước</label><input name="size" value="{{ old('size', $product->size) }}" class="form-control" placeholder="S, M, L, Free"></div>
                    <div class="col-md-3"><label class="form-label">Màu sắc</label><input name="color" value="{{ old('color', $product->color) }}" class="form-control"></div>
                    <div class="col-md-3"><label class="form-label">Chất liệu</label><input name="material" value="{{ old('material', $product->material) }}" class="form-control"></div>
                </div>
            </div>
            <div class="card-lux">
                <div class="card-header">Hình ảnh</div>
                <div class="card-body">
                    @if ($product->exists && $product->images->isNotEmpty())
                        <div class="d-flex flex-wrap gap-3 mb-3">
                            @foreach ($product->images as $img)
                                <div class="text-center">
                                    <img src="{{ $img->url }}" class="img-preview {{ $img->is_primary ? 'border-2' : '' }}" style="{{ $img->is_primary ? 'border-color:var(--champagne)!important' : '' }}" alt="">
                                    <div class="d-flex gap-1 justify-content-center mt-1">
                                        @unless($img->is_primary)<button form="primary{{ $img->id }}" class="btn btn-link btn-sm p-0 small" title="Đặt làm ảnh đại diện"><i class="bi bi-star"></i></button>@else<i class="bi bi-star-fill text-champagne small"></i>@endunless
                                        <button form="del{{ $img->id }}" class="btn btn-link btn-sm p-0 text-danger" title="Xóa"><i class="bi bi-trash"></i></button>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                    <input type="file" name="images[]" multiple accept="image/jpeg,image/png,image/webp" class="form-control" data-preview="#preview">
                    <div class="form-text">JPG/PNG/WebP, tối đa 4MB mỗi ảnh, tối đa 10 ảnh. Ảnh đầu tiên sẽ là ảnh đại diện nếu chưa có.</div>
                    <div id="preview" class="d-flex flex-wrap gap-2 mt-2"></div>
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card-lux mb-3">
                <div class="card-header">Giá & chính sách</div>
                <div class="card-body">
                    <div class="mb-3"><label class="form-label required">Giá thuê / ngày (₫)</label><input type="number" name="rental_price" value="{{ old('rental_price', $product->rental_price) }}" class="form-control" min="0" step="1000" data-money required></div>
                    <div class="mb-3"><label class="form-label required">Tiền cọc (₫)</label><input type="number" name="deposit_amount" value="{{ old('deposit_amount', $product->deposit_amount ?? 0) }}" class="form-control" min="0" step="1000" data-money required></div>
                    <div class="mb-3"><label class="form-label">Phí trả trễ / ngày (₫)</label><input type="number" name="late_fee_per_day" value="{{ old('late_fee_per_day', $product->late_fee_per_day) }}" class="form-control" min="0" step="1000" data-money><div class="form-text">Để trống = dùng mức mặc định trong cấu hình.</div></div>
                    <div class="mb-3"><label class="form-label">Giá trị tài sản tham chiếu (₫)</label><input type="number" name="asset_value" value="{{ old('asset_value', $product->asset_value) }}" class="form-control" min="0" step="1000" data-money></div>
                    @if ($product->exists)<div class="alert alert-light small border mb-0"><i class="bi bi-shield-check me-1"></i>Đổi giá không ảnh hưởng booking/hợp đồng đã xác nhận (BR-008, BR-009).</div>@endif
                </div>
            </div>
            <div class="card-lux mb-3">
                <div class="card-header">Trạng thái</div>
                <div class="card-body">
                    <select name="status" class="form-select mb-3">@foreach (config('wdrms.statuses.product') as $k => [$l])<option value="{{ $k }}" @selected(old('status', $product->status) === $k)>{{ $l }}</option>@endforeach</select>
                    <div class="form-check form-switch mb-3"><input class="form-check-input" type="checkbox" name="is_featured" value="1" id="ft" @checked(old('is_featured', $product->is_featured))><label class="form-check-label" for="ft">Hiển thị mục Nổi bật</label></div>
                    @unless ($product->exists)
                        <label class="form-label">Số đơn vị tài sản tạo sẵn</label>
                        <input type="number" name="initial_units" value="{{ old('initial_units', 2) }}" min="0" max="50" class="form-control">
                        <div class="form-text">Mỗi chiếc vật lý có mã riêng: MÃ-01, MÃ-02…</div>
                    @endunless
                </div>
            </div>
            <div class="d-flex gap-2"><a href="{{ route('admin.products.index') }}" class="btn btn-outline-lux flex-grow-1">Hủy</a><button class="btn btn-lux flex-grow-1"><i class="bi bi-check2 me-1"></i>Lưu sản phẩm</button></div>
        </div>
    </div>
</form>
@if ($product->exists)
    @foreach ($product->images as $img)
        <form id="primary{{ $img->id }}" method="post" action="{{ route('admin.products.images.primary', $img) }}">@csrf</form>
        <form id="del{{ $img->id }}" method="post" action="{{ route('admin.products.images.destroy', $img) }}" data-confirm="Xóa ảnh này?" data-confirm-danger>@csrf @method('DELETE')</form>
    @endforeach
@endif
@endsection

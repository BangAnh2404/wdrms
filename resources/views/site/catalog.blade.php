@extends('layouts.site')
@section('title', 'Bộ sưu tập')

@section('content')
<section class="bg-blush-soft py-5">
    <div class="container text-center">
        <span class="small-caps">Wedding Collection</span>
        <h1 class="mt-2 mb-1">Bộ sưu tập trang phục cưới</h1>
        <p class="text-muted mb-0">Chọn ngày nhận – trả để xem những mẫu còn trống lịch</p>
    </div>
</section>

<div class="container py-5">
    <div class="row g-4">
        <aside class="col-lg-3">
            <form class="card-lux p-3 position-sticky" style="top:96px">
                <h6 class="serif mb-3"><i class="bi bi-funnel me-1"></i> Bộ lọc</h6>
                <div class="mb-3">
                    <label class="form-label">Từ khóa</label>
                    <input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="Tên, mã, màu...">
                </div>
                <div class="mb-3">
                    <label class="form-label">Danh mục</label>
                    <select name="category" class="form-select">
                        <option value="">Tất cả</option>
                        @foreach ($categories as $c)
                            <option value="{{ $c->slug }}" @selected(request('category') === $c->slug)>{{ $c->name }}</option>
                            @foreach ($c->children as $child)
                                <option value="{{ $child->slug }}" @selected(request('category') === $child->slug)>— {{ $child->name }}</option>
                            @endforeach
                        @endforeach
                    </select>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6"><label class="form-label">Ngày nhận</label><input type="date" name="pickup" value="{{ request('pickup') }}" class="form-control"></div>
                    <div class="col-6"><label class="form-label">Ngày trả</label><input type="date" name="return" value="{{ request('return') }}" class="form-control"></div>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label">Size</label>
                        <select name="size" class="form-select">
                            <option value="">Tất cả</option>
                            @foreach ($sizes as $s)<option @selected(request('size') === $s)>{{ $s }}</option>@endforeach
                        </select>
                    </div>
                    <div class="col-6"><label class="form-label">Màu sắc</label><input name="color" value="{{ request('color') }}" class="form-control" placeholder="Trắng..."></div>
                </div>
                <label class="form-label">Giá thuê / ngày</label>
                <div class="row g-2 mb-3">
                    <div class="col-6"><input type="number" name="min" value="{{ request('min') }}" class="form-control" placeholder="Từ" step="100000"></div>
                    <div class="col-6"><input type="number" name="max" value="{{ request('max') }}" class="form-control" placeholder="Đến" step="100000"></div>
                </div>
                <button class="btn btn-lux w-100">Áp dụng</button>
                <a href="{{ route('site.catalog') }}" class="btn btn-link w-100 text-muted small mt-1">Xóa bộ lọc</a>
            </form>
        </aside>
        <div class="col-lg-9">
            <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                <div class="text-muted small">
                    Tìm thấy <strong class="text-cocoa">{{ $products->total() }}</strong> mẫu
                    @if ($availableIds !== null)<span class="badge-soft badge-soft-success ms-2">Còn trống {{ fdate(request('pickup')) }} → {{ fdate(request('return')) }}</span>@endif
                </div>
                <form class="d-flex gap-2 align-items-center">
                    @foreach (request()->except('sort', 'page') as $k => $v)<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endforeach
                    <select name="sort" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">Nổi bật</option>
                        <option value="price_asc" @selected(request('sort') === 'price_asc')>Giá tăng dần</option>
                        <option value="price_desc" @selected(request('sort') === 'price_desc')>Giá giảm dần</option>
                    </select>
                </form>
            </div>
            @if ($dateError)
                <div class="alert alert-warning rounded-4"><i class="bi bi-exclamation-triangle me-1"></i>{{ $dateError }}</div>
            @endif
            <div class="row g-4">
                @forelse ($products as $product)
                    <div class="col-6 col-xl-4">@include('partials.product-card')</div>
                @empty
                    <div class="col-12">
                        <div class="card-lux empty-state">
                            <i class="bi bi-search-heart"></i>
                            <h5 class="serif">Không có mẫu phù hợp</h5>
                            <p>Hãy thử chọn ngày khác, mở rộng khoảng giá hoặc xem danh mục tương tự.</p>
                            <a href="{{ route('site.catalog') }}" class="btn btn-outline-lux">Xem tất cả mẫu</a>
                        </div>
                    </div>
                @endforelse
            </div>
            <div class="mt-4 d-flex justify-content-center">{{ $products->links() }}</div>
        </div>
    </div>
</div>
@endsection

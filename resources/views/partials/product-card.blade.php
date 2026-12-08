<div class="product-card">
    <a href="{{ route('site.product', $product) }}" class="img d-block">
        <img src="{{ $product->image_url }}" alt="{{ $product->name }}" loading="lazy">
        @if ($product->is_featured)<span class="tag"><i class="bi bi-star-fill text-champagne me-1"></i>Nổi bật</span>@endif
    </a>
    <div class="body">
        <div class="cat">{{ $product->category->name }}</div>
        <h5><a href="{{ route('site.product', $product) }}">{{ $product->name }}</a></h5>
        <div class="meta mb-3">
            @if ($product->size)<span class="me-2"><i class="bi bi-rulers me-1"></i>Size {{ $product->size }}</span>@endif
            @if ($product->color)<span><i class="bi bi-palette me-1"></i>{{ $product->color }}</span>@endif
        </div>
        <div class="mt-auto d-flex justify-content-between align-items-end">
            <div class="price">{{ money($product->rental_price) }} <small>/ ngày</small></div>
            <a href="{{ route('site.product', $product) }}{{ request('pickup') ? '?pickup=' . request('pickup') . '&return=' . request('return') : '' }}" class="btn btn-outline-lux btn-icon" title="Xem & đặt"><i class="bi bi-arrow-right"></i></a>
        </div>
    </div>
</div>

@extends('layouts.admin')
@section('title', 'Khuyến mãi')
@section('actions')<button class="btn btn-lux" data-bs-toggle="modal" data-bs-target="#promo0"><i class="bi bi-plus-lg me-1"></i>Tạo mã khuyến mãi</button>@endsection

@section('content')
<div class="row g-3">
    @forelse ($promotions as $p)
        @php $expired = $p->ends_at && $p->ends_at->lt(today()); @endphp
        <div class="col-md-6 col-xl-4">
            <div class="card-lux h-100 position-relative overflow-hidden">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start">
                        <div><code class="fs-5 fw-bold text-cocoa">{{ $p->code }}</code><div class="serif fs-6 mt-1">{{ $p->name }}</div></div>
                        <div class="serif fs-3 text-champagne">-{{ $p->label() }}</div>
                    </div>
                    <div class="small text-muted mt-3">
                        <div><i class="bi bi-calendar-range me-1"></i>{{ fdate($p->starts_at) }} → {{ fdate($p->ends_at) }}</div>
                        <div><i class="bi bi-basket me-1"></i>Đơn tối thiểu {{ money($p->min_order) }}{{ $p->max_discount ? ' · Giảm tối đa ' . money($p->max_discount) : '' }}</div>
                        <div><i class="bi bi-tag me-1"></i>Áp dụng: {{ $p->category?->name ?? 'Tất cả sản phẩm' }}</div>
                        <div><i class="bi bi-people me-1"></i>Đã dùng {{ $p->used_count }}{{ $p->usage_limit ? ' / ' . $p->usage_limit : '' }} lượt</div>
                    </div>
                    @if ($p->usage_limit)<div class="progress mt-2" style="height:6px"><div class="progress-bar" style="width:{{ min(100, $p->used_count / $p->usage_limit * 100) }}%;background:var(--champagne)"></div></div>@endif
                </div>
                <div class="card-body border-top d-flex justify-content-between align-items-center py-2">
                    @if (! $p->is_active)<span class="badge-soft badge-soft-secondary">Ngưng</span>@elseif($expired)<span class="badge-soft badge-soft-danger">Hết hạn</span>@else<span class="badge-soft badge-soft-success">Đang hoạt động</span>@endif
                    <div>
                        <button class="btn btn-outline-lux btn-icon btn-sm" data-bs-toggle="modal" data-bs-target="#promo{{ $p->id }}"><i class="bi bi-pencil"></i></button>
                        <form method="post" action="{{ route('admin.promotions.destroy', $p) }}" class="d-inline" data-confirm="Xóa/ngưng mã {{ $p->code }}?" data-confirm-danger>@csrf @method('DELETE')<button class="btn btn-outline-danger btn-icon btn-sm"><i class="bi bi-trash"></i></button></form>
                    </div>
                </div>
            </div>
        </div>
    @empty
        <div class="col-12"><div class="card-lux empty-state"><i class="bi bi-gift"></i>Chưa có chương trình khuyến mãi.</div></div>
    @endforelse
</div>
<div class="mt-3">{{ $promotions->links() }}</div>

@foreach ($promotions->prepend(new \App\Models\Promotion(['type' => 'percent', 'is_active' => true])) as $p)
<div class="modal fade" id="promo{{ $p->id ?? 0 }}" tabindex="-1"><div class="modal-dialog modal-dialog-centered modal-lg">
    <form method="post" action="{{ $p->exists ? route('admin.promotions.update', $p) : route('admin.promotions.store') }}" class="modal-content">@csrf @if($p->exists) @method('PUT') @endif
        <div class="modal-header"><h5 class="modal-title serif">{{ $p->exists ? 'Sửa ' . $p->code : 'Tạo mã khuyến mãi' }}</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body row g-3">
            <div class="col-md-4"><label class="form-label required">Mã</label><input name="code" value="{{ $p->code }}" class="form-control text-uppercase" required></div>
            <div class="col-md-8"><label class="form-label required">Tên chương trình</label><input name="name" value="{{ $p->name }}" class="form-control" required></div>
            <div class="col-md-4"><label class="form-label required">Hình thức</label><select name="type" class="form-select"><option value="percent" @selected($p->type === 'percent')>Giảm theo %</option><option value="fixed" @selected($p->type === 'fixed')>Giảm số tiền cố định</option></select></div>
            <div class="col-md-4"><label class="form-label required">Giá trị</label><input type="number" name="value" value="{{ $p->value }}" class="form-control" min="1" required></div>
            <div class="col-md-4"><label class="form-label">Giảm tối đa (₫)</label><input type="number" name="max_discount" value="{{ $p->max_discount }}" class="form-control"></div>
            <div class="col-md-4"><label class="form-label">Đơn tối thiểu (₫)</label><input type="number" name="min_order" value="{{ $p->min_order }}" class="form-control"></div>
            <div class="col-md-4"><label class="form-label">Số lượt sử dụng</label><input type="number" name="usage_limit" value="{{ $p->usage_limit }}" class="form-control" placeholder="Không giới hạn"></div>
            <div class="col-md-4"><label class="form-label">Sản phẩm áp dụng</label><select name="category_id" class="form-select"><option value="">Tất cả</option>@foreach ($categories as $c)<option value="{{ $c->id }}" @selected($p->category_id === $c->id)>{{ $c->name }}</option>@endforeach</select></div>
            <div class="col-md-4"><label class="form-label">Từ ngày</label><input type="date" name="starts_at" value="{{ $p->starts_at?->toDateString() }}" class="form-control"></div>
            <div class="col-md-4"><label class="form-label">Đến ngày</label><input type="date" name="ends_at" value="{{ $p->ends_at?->toDateString() }}" class="form-control"></div>
            <div class="col-md-4 d-flex align-items-end"><div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="is_active" value="1" @checked($p->is_active)><label class="form-check-label">Kích hoạt</label></div></div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-outline-lux" data-bs-dismiss="modal">Đóng</button><button class="btn btn-lux">Lưu</button></div>
    </form>
</div></div>
@endforeach
@endsection

@extends('layouts.admin')
@section('title', 'Bảng giá')

@section('content')
<div class="row g-3 mb-4">
    <div class="col-lg-4">
        <form method="post" action="{{ route('admin.pricing.store') }}" class="card-lux">
            @csrf
            <div class="card-header">Quy tắc giá theo mùa / ngày đặc biệt</div>
            <div class="card-body">
                <div class="mb-2"><label class="form-label required">Tên quy tắc</label><input name="name" class="form-control" placeholder="Mùa cưới cuối năm" required></div>
                <div class="row g-2 mb-2">
                    <div class="col-6"><label class="form-label">Nhóm sản phẩm</label><select name="category_id" class="form-select"><option value="">Tất cả</option>@foreach ($categories as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></div>
                    <div class="col-6"><label class="form-label">Sản phẩm cụ thể</label><select name="product_id" class="form-select"><option value="">—</option>@foreach ($products as $p)<option value="{{ $p->id }}">{{ $p->code }}</option>@endforeach</select></div>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-6"><label class="form-label required">Từ ngày</label><input type="date" name="start_date" class="form-control" required></div>
                    <div class="col-6"><label class="form-label required">Đến ngày</label><input type="date" name="end_date" class="form-control" required></div>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6"><label class="form-label required">Điều chỉnh (%)</label><input type="number" name="adjust_percent" class="form-control" placeholder="+20 hoặc -10" required></div>
                    <div class="col-6"><label class="form-label">Thuê tối thiểu (ngày)</label><input type="number" name="min_days" value="1" min="1" class="form-control"></div>
                </div>
                <button class="btn btn-lux w-100">Thêm quy tắc</button>
                <p class="small text-muted mt-2 mb-0">Áp dụng theo ngày nhận. Quy tắc cụ thể (sản phẩm) được ưu tiên hơn quy tắc nhóm. Booking đã xác nhận không bị ảnh hưởng.</p>
            </div>
        </form>
    </div>
    <div class="col-lg-8">
        <div class="card-lux h-100">
            <div class="card-header">Quy tắc đang có</div>
            <div class="table-responsive">
                <table class="table table-lux">
                    <thead><tr><th>Tên</th><th>Phạm vi</th><th>Thời gian</th><th class="text-center">Điều chỉnh</th><th class="text-center">Tối thiểu</th><th></th></tr></thead>
                    <tbody>
                    @forelse ($rules as $r)
                        @php $active = $r->end_date->gte(today()) && $r->start_date->lte(today()); @endphp
                        <tr>
                            <td class="fw-600">{{ $r->name }} @if($active)<span class="badge-soft badge-soft-success ms-1">Đang áp dụng</span>@endif</td>
                            <td class="small">{{ $r->product?->name ?? $r->category?->name ?? 'Tất cả sản phẩm' }}</td>
                            <td class="small">{{ fdate($r->start_date) }} → {{ fdate($r->end_date) }}</td>
                            <td class="text-center"><span class="badge-soft badge-soft-{{ $r->adjust_percent >= 0 ? 'warning' : 'success' }}">{{ $r->adjust_percent > 0 ? '+' : '' }}{{ $r->adjust_percent }}%</span></td>
                            <td class="text-center small">{{ $r->min_days }} ngày</td>
                            <td><form method="post" action="{{ route('admin.pricing.destroy', $r) }}" data-confirm="Xóa quy tắc giá “{{ $r->name }}”?" data-confirm-danger>@csrf @method('DELETE')<button class="btn btn-outline-danger btn-icon btn-sm"><i class="bi bi-trash"></i></button></form></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">Chưa có quy tắc</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<form method="post" action="{{ route('admin.pricing.products') }}" class="card-lux">
    @csrf
    <div class="card-header">
        Giá thuê cơ bản theo sản phẩm
        <div class="d-flex gap-2">
            <select class="form-select form-select-sm" onchange="location='?category='+this.value"><option value="">Tất cả danh mục</option>@foreach ($categories as $c)<option value="{{ $c->id }}" @selected(request('category') == $c->id)>{{ $c->name }}</option>@endforeach</select>
            <button class="btn btn-lux btn-sm text-nowrap" data-confirm-skip>Lưu bảng giá</button>
        </div>
    </div>
    <div class="table-responsive">
        <table class="table table-lux">
            <thead><tr><th>Sản phẩm</th><th>Danh mục</th><th style="width:180px">Giá thuê / ngày</th><th style="width:180px">Tiền cọc</th><th style="width:170px">Phí trễ / ngày</th></tr></thead>
            <tbody>
            @foreach ($products as $p)
                <tr>
                    <td><span class="fw-600">{{ $p->name }}</span><br><small class="text-muted">{{ $p->code }}</small></td>
                    <td class="small">{{ $p->category->name }}</td>
                    <td><input type="number" name="prices[{{ $p->id }}][rental_price]" value="{{ $p->rental_price }}" class="form-control form-control-sm" step="1000" min="0"></td>
                    <td><input type="number" name="prices[{{ $p->id }}][deposit_amount]" value="{{ $p->deposit_amount }}" class="form-control form-control-sm" step="1000" min="0"></td>
                    <td><input type="number" name="prices[{{ $p->id }}][late_fee_per_day]" value="{{ $p->late_fee_per_day }}" class="form-control form-control-sm" step="1000" min="0"></td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</form>
@endsection

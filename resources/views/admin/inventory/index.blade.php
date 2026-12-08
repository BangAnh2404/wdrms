@extends('layouts.admin')
@section('title', 'Kho & tài sản')
@section('actions')
    <a href="{{ route('admin.inventory.receipts') }}" class="btn btn-lux"><i class="bi bi-box-arrow-in-down me-1"></i>Phiếu nhập kho</a>
@endsection

@section('content')
<div class="status-tabs">
    <a href="{{ route('admin.inventory.index', request()->except('status', 'page')) }}" class="{{ ! request('status') ? 'active' : '' }}">Tất cả<span>{{ $counts->sum() }}</span></a>
    @foreach (config('wdrms.statuses.item') as $k => [$label])
        <a href="{{ route('admin.inventory.index', ['status' => $k] + request()->except('page')) }}" class="{{ request('status') === $k ? 'active' : '' }}">{{ $label }}<span>{{ $counts[$k] ?? 0 }}</span></a>
    @endforeach
</div>
<form class="filter-bar row g-2 align-items-end">
    <input type="hidden" name="status" value="{{ request('status') }}">
    <div class="col-md-5"><input name="q" value="{{ request('q') }}" class="form-control" placeholder="Mã tài sản hoặc tên sản phẩm..."></div>
    <div class="col-md-4"><select name="product" class="form-select"><option value="">Tất cả sản phẩm</option>@foreach ($products as $p)<option value="{{ $p->id }}" @selected(request('product') == $p->id)>{{ $p->code }} – {{ $p->name }}</option>@endforeach</select></div>
    <div class="col-md-3 d-flex gap-2"><button class="btn btn-lux flex-grow-1">Lọc</button><a href="{{ route('admin.inventory.index') }}" class="btn btn-outline-lux">Xóa</a></div>
</form>

<div class="card-lux">
    <div class="table-responsive">
        <table class="table table-lux">
            <thead><tr><th>Mã tài sản</th><th>Sản phẩm</th><th>Danh mục</th><th>Tình trạng</th><th>Ghi chú</th><th></th></tr></thead>
            <tbody>
            @forelse ($items as $it)
                <tr>
                    <td><a href="{{ route('admin.inventory.show', $it) }}"><code class="fw-600">{{ $it->code }}</code></a></td>
                    <td><div class="d-flex gap-2 align-items-center"><img src="{{ $it->product->image_url }}" class="thumb" style="width:34px;height:44px" alt="">{{ $it->product->name }}</div></td>
                    <td class="small">{{ $it->product->category->name }}</td>
                    <td>{!! status_badge('item', $it->status) !!}</td>
                    <td class="small text-muted">{{ $it->condition_note ?: '—' }}</td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('admin.inventory.show', $it) }}" class="btn btn-outline-lux btn-icon btn-sm" title="Lịch sử"><i class="bi bi-clock-history"></i></a>
                        @can('inventory.manage')<button class="btn btn-outline-lux btn-icon btn-sm" data-bs-toggle="modal" data-bs-target="#statusModal" data-id="{{ $it->id }}" data-code="{{ $it->code }}" data-status="{{ $it->status }}" title="Điều chỉnh"><i class="bi bi-sliders"></i></button>@endcan
                    </td>
                </tr>
            @empty
                <tr><td colspan="6"><div class="empty-state"><i class="bi bi-box"></i>Không có tài sản.</div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $items->links() }}</div>

@can('inventory.manage')
<div class="modal fade" id="statusModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form method="post" class="modal-content" id="statusForm">
            @csrf
            <div class="modal-header"><h5 class="modal-title serif">Điều chỉnh tài sản <code id="smCode"></code></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-3"><label class="form-label required">Trạng thái mới</label><select name="status" id="smStatus" class="form-select">@foreach (config('wdrms.statuses.item') as $k => [$l])<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></div>
                <div class="mb-3"><label class="form-label required">Lý do điều chỉnh</label><input name="reason" class="form-control" required placeholder="VD: Kiểm kê phát hiện rách gấu váy"></div>
                <div><label class="form-label">Ghi chú tình trạng</label><input name="condition_note" class="form-control"></div>
                <div class="form-text mt-2"><i class="bi bi-info-circle"></i> Mọi thay đổi được ghi vào nhật ký tài sản & audit log.</div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-outline-lux" data-bs-dismiss="modal">Đóng</button><button class="btn btn-lux">Lưu</button></div>
        </form>
    </div>
</div>
@push('scripts')
<script>
document.getElementById('statusModal').addEventListener('show.bs.modal', function (e) {
    var b = e.relatedTarget;
    document.getElementById('statusForm').action = '{{ url('quan-tri/kho/tai-san') }}/' + b.dataset.id + '/trang-thai';
    document.getElementById('smCode').textContent = b.dataset.code;
    document.getElementById('smStatus').value = b.dataset.status;
});
</script>
@endpush
@endcan
@endsection

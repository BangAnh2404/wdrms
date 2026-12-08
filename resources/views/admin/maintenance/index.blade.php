@extends('layouts.admin')
@section('title', 'Vệ sinh & bảo trì')
@section('actions')
    @can('maintenance.manage')<button class="btn btn-lux" data-bs-toggle="modal" data-bs-target="#newTask"><i class="bi bi-plus-lg me-1"></i>Tạo nhiệm vụ</button>@endcan
@endsection

@section('content')
<div class="status-tabs">
    <a href="{{ route('admin.maintenance.index', request()->except('status', 'page')) }}" class="{{ ! request('status') ? 'active' : '' }}">Tất cả<span>{{ $counts->sum() }}</span></a>
    @foreach (config('wdrms.statuses.maintenance') as $k => [$l])<a href="{{ route('admin.maintenance.index', ['status' => $k] + request()->except('page')) }}" class="{{ request('status') === $k ? 'active' : '' }}">{{ $l }}<span>{{ $counts[$k] ?? 0 }}</span></a>@endforeach
</div>
<form class="filter-bar row g-2">
    <input type="hidden" name="status" value="{{ request('status') }}">
    <div class="col-md-5"><input name="q" value="{{ request('q') }}" class="form-control" placeholder="Mã tài sản..."></div>
    <div class="col-md-4"><select name="type" class="form-select"><option value="">Tất cả loại</option>@foreach (\App\Models\MaintenanceTask::TYPES as $k => $l)<option value="{{ $k }}" @selected(request('type') === $k)>{{ $l }}</option>@endforeach</select></div>
    <div class="col-md-3"><button class="btn btn-lux w-100">Lọc</button></div>
</form>

<div class="card-lux">
    <div class="table-responsive">
        <table class="table table-lux">
            <thead><tr><th>Mã</th><th>Tài sản</th><th>Loại</th><th>Nội dung</th><th>Phụ trách</th><th style="width:150px">Tiến độ</th><th class="text-end">Chi phí</th><th>Trạng thái</th><th></th></tr></thead>
            <tbody>
            @forelse ($tasks as $t)
                <tr>
                    <td class="fw-600">{{ $t->code }}<br><small class="text-muted">{{ fdate($t->start_date) }}</small></td>
                    <td><a href="{{ route('admin.inventory.show', $t->item) }}"><code>{{ $t->item->code }}</code></a><br><small>{{ $t->item->product->name }}</small><br>{!! status_badge('item', $t->item->status) !!}</td>
                    <td><span class="badge-soft badge-soft-{{ $t->type === 'cleaning' ? 'info' : 'warning' }}">{{ \App\Models\MaintenanceTask::TYPES[$t->type] }}</span></td>
                    <td class="small" style="max-width:220px">{{ $t->description }}@if($t->result_note)<br><em class="text-muted">KQ: {{ $t->result_note }}</em>@endif</td>
                    <td class="small">{{ $t->assignee?->name ?? '—' }}</td>
                    <td><div class="progress" style="height:8px"><div class="progress-bar" style="width:{{ $t->progress }}%;background:var(--champagne)"></div></div><small class="text-muted">{{ $t->progress }}%</small></td>
                    <td class="text-end small">{{ money($t->actual_cost ?: $t->estimated_cost) }}</td>
                    <td>{!! status_badge('maintenance', $t->status) !!}</td>
                    <td class="text-end text-nowrap">
                        @if ($t->isOpen())
                            @can('maintenance.manage')<button class="btn btn-outline-lux btn-icon btn-sm" data-bs-toggle="modal" data-bs-target="#upd{{ $t->id }}" title="Cập nhật"><i class="bi bi-pencil"></i></button>@endcan
                            @can('maintenance.approve')<button class="btn btn-champagne btn-sm" data-bs-toggle="modal" data-bs-target="#done{{ $t->id }}">Nghiệm thu</button>@endcan
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="9"><div class="empty-state"><i class="bi bi-stars"></i>Không có nhiệm vụ.</div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $tasks->links() }}</div>

@foreach ($tasks->getCollection()->filter(fn ($t) => $t->isOpen()) as $t)
    @can('maintenance.manage')
    <div class="modal fade" id="upd{{ $t->id }}" tabindex="-1"><div class="modal-dialog modal-dialog-centered">
        <form method="post" action="{{ route('admin.maintenance.update', $t) }}" class="modal-content">@csrf @method('PUT')
            <div class="modal-header"><h5 class="modal-title serif">Cập nhật {{ $t->code }}</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-3"><label class="form-label">Phụ trách</label><select name="assigned_to" class="form-select"><option value="">—</option>@foreach ($staff as $s)<option value="{{ $s->id }}" @selected($t->assigned_to === $s->id)>{{ $s->name }}</option>@endforeach</select></div>
                <div class="mb-3"><label class="form-label">Tiến độ: <span id="pv{{ $t->id }}">{{ $t->progress }}</span>%</label><input type="range" name="progress" min="0" max="100" step="10" value="{{ $t->progress }}" class="form-range" oninput="document.getElementById('pv{{ $t->id }}').textContent=this.value"></div>
                <div class="mb-3"><label class="form-label">Chi phí thực tế</label><input type="number" name="actual_cost" value="{{ $t->actual_cost }}" class="form-control" step="1000"></div>
                <div><label class="form-label">Mô tả</label><textarea name="description" class="form-control" rows="2">{{ $t->description }}</textarea></div>
            </div>
            <div class="modal-footer"><button class="btn btn-lux">Lưu</button></div>
        </form>
    </div></div>
    @endcan
    @can('maintenance.approve')
    <div class="modal fade" id="done{{ $t->id }}" tabindex="-1"><div class="modal-dialog modal-dialog-centered">
        <form method="post" action="{{ route('admin.maintenance.complete', $t) }}" class="modal-content">@csrf
            <div class="modal-header"><h5 class="modal-title serif">Nghiệm thu {{ $t->code }}</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-3">
                    <div class="form-check"><input class="form-check-input" type="radio" name="result" value="passed" id="ok{{ $t->id }}" checked><label class="form-check-label" for="ok{{ $t->id }}">Đạt – đưa tài sản về trạng thái phù hợp với lịch thuê</label></div>
                    <div class="form-check"><input class="form-check-input" type="radio" name="result" value="failed" id="ko{{ $t->id }}"><label class="form-check-label" for="ko{{ $t->id }}">Không đạt – chuyển <strong>Hư hỏng</strong></label></div>
                </div>
                <div class="mb-3"><label class="form-label">Chi phí thực tế</label><input type="number" name="actual_cost" value="{{ $t->actual_cost ?: $t->estimated_cost }}" class="form-control" step="1000"></div>
                <div><label class="form-label">Ghi chú kết quả</label><input name="result_note" class="form-control"></div>
            </div>
            <div class="modal-footer"><button class="btn btn-lux">Xác nhận nghiệm thu</button></div>
        </form>
    </div></div>
    @endcan
@endforeach

@can('maintenance.manage')
<div class="modal fade" id="newTask" tabindex="-1"><div class="modal-dialog modal-dialog-centered">
    <form method="post" action="{{ route('admin.maintenance.store') }}" class="modal-content">@csrf
        <div class="modal-header"><h5 class="modal-title serif">Tạo nhiệm vụ vệ sinh / sửa chữa</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
            <div class="mb-3"><label class="form-label required">Tài sản</label><select name="inventory_item_id" class="form-select" required>@foreach ($items as $i)<option value="{{ $i->id }}">{{ $i->code }} – {{ $i->product->name }} ({{ status_label('item', $i->status) }})</option>@endforeach</select></div>
            <div class="row g-2 mb-3">
                <div class="col-6"><label class="form-label required">Loại</label><select name="type" class="form-select">@foreach (\App\Models\MaintenanceTask::TYPES as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></div>
                <div class="col-6"><label class="form-label">Chi phí dự kiến</label><input type="number" name="estimated_cost" class="form-control" step="1000"></div>
            </div>
            <div class="mb-3"><label class="form-label required">Nội dung</label><textarea name="description" class="form-control" rows="2" required></textarea></div>
            <div class="row g-2">
                <div class="col-6"><label class="form-label">Phụ trách</label><select name="assigned_to" class="form-select"><option value="">—</option>@foreach ($staff as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</select></div>
                <div class="col-6"><label class="form-label">Ngày bắt đầu</label><input type="date" name="start_date" value="{{ now()->toDateString() }}" class="form-control"></div>
            </div>
        </div>
        <div class="modal-footer"><button class="btn btn-lux">Tạo nhiệm vụ</button></div>
    </form>
</div></div>
@endcan
@endsection

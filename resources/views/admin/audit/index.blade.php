@extends('layouts.admin')
@section('title', 'Nhật ký hoạt động')

@section('content')
<form class="filter-bar row g-2 align-items-end">
    <div class="col-md-2"><label class="form-label small">Người dùng</label><select name="user_id" class="form-select"><option value="">Tất cả</option>@foreach ($users as $u)<option value="{{ $u->id }}" @selected(request('user_id') == $u->id)>{{ $u->name }}</option>@endforeach</select></div>
    <div class="col-md-2"><label class="form-label small">Nhóm hành động</label><select name="action" class="form-select"><option value="">Tất cả</option>@foreach ($actions as $a)<option @selected(request('action') === $a)>{{ $a }}</option>@endforeach</select></div>
    <div class="col-md-2"><label class="form-label small">Đối tượng</label><select name="subject" class="form-select"><option value="">Tất cả</option>@foreach ($subjects as $s)<option @selected(request('subject') === $s)>{{ $s }}</option>@endforeach</select></div>
    <div class="col-md-1"><label class="form-label small">Kết quả</label><select name="result" class="form-select"><option value="">—</option>@foreach (['success', 'failed', 'denied'] as $r)<option @selected(request('result') === $r)>{{ $r }}</option>@endforeach</select></div>
    <div class="col-6 col-md-2"><label class="form-label small">Từ</label><input type="date" name="from" value="{{ request('from') }}" class="form-control"></div>
    <div class="col-6 col-md-2"><label class="form-label small">Đến</label><input type="date" name="to" value="{{ request('to') }}" class="form-control"></div>
    <div class="col-md-1"><button class="btn btn-lux w-100"><i class="bi bi-funnel"></i></button></div>
</form>
<div class="card-lux">
    <div class="table-responsive">
        <table class="table table-lux">
            <thead><tr><th>Thời gian</th><th>Người thực hiện</th><th>Hành động</th><th>Đối tượng</th><th>Mô tả</th><th>Kết quả</th><th>IP</th><th></th></tr></thead>
            <tbody>
            @forelse ($logs as $log)
                <tr>
                    <td class="small text-nowrap">{{ $log->created_at->format('H:i:s d/m/Y') }}</td>
                    <td class="small">{{ $log->user?->name ?? 'Hệ thống' }}<br><span class="text-muted">{{ $log->user?->role?->name }}</span></td>
                    <td><code class="small">{{ $log->action }}</code></td>
                    <td class="small">{{ $log->subject_type }}{{ $log->subject_id ? ' #' . $log->subject_id : '' }}</td>
                    <td class="small" style="max-width:320px">{{ $log->description }}</td>
                    <td><span class="badge-soft badge-soft-{{ $log->result === 'success' ? 'success' : 'danger' }}">{{ $log->result }}</span></td>
                    <td class="small text-muted">{{ $log->ip_address }}</td>
                    <td>@if ($log->old_values || $log->new_values)<button class="btn btn-outline-lux btn-icon btn-sm" data-bs-toggle="collapse" data-bs-target="#d{{ $log->id }}"><i class="bi bi-code-slash"></i></button>@endif</td>
                </tr>
                @if ($log->old_values || $log->new_values)
                    <tr class="collapse" id="d{{ $log->id }}"><td colspan="8" style="background:var(--cream)">
                        <div class="row small">
                            <div class="col-md-6"><strong>Giá trị trước</strong><pre class="mb-0 small">{{ json_encode($log->old_values, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre></div>
                            <div class="col-md-6"><strong>Giá trị sau</strong><pre class="mb-0 small">{{ json_encode($log->new_values, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre></div>
                        </div>
                    </td></tr>
                @endif
            @empty
                <tr><td colspan="8"><div class="empty-state"><i class="bi bi-clock-history"></i>Không có bản ghi.</div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="d-flex justify-content-between align-items-center mt-3"><small class="text-muted"><i class="bi bi-lock me-1"></i>Nhật ký chỉ đọc – không thể chỉnh sửa hoặc xóa (FR-070).</small>{{ $logs->links() }}</div>
@endsection

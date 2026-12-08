@extends('layouts.admin')
@section('title', 'Hoàn tiền')

@section('content')
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <div class="status-tabs mb-0">
        <a href="{{ route('admin.refunds.index') }}" class="{{ ! request('status') ? 'active' : '' }}">Tất cả</a>
        @foreach (config('wdrms.statuses.refund') as $k => [$l])<a href="{{ route('admin.refunds.index', ['status' => $k]) }}" class="{{ request('status') === $k ? 'active' : '' }}">{{ $l }}</a>@endforeach
    </div>
    <span class="badge-soft badge-soft-warning py-2 px-3">Chờ duyệt: {{ money($pendingTotal) }}</span>
</div>
<div class="card-lux">
    <div class="table-responsive">
        <table class="table table-lux">
            <thead><tr><th>Mã</th><th>Hợp đồng</th><th>Khách hàng</th><th>Loại</th><th>Lý do</th><th class="text-end">Số tiền</th><th>Người yêu cầu</th><th>Trạng thái</th><th></th></tr></thead>
            <tbody>
            @forelse ($refunds as $r)
                <tr>
                    <td class="fw-600">{{ $r->code }}<br><small class="text-muted">{{ $r->created_at->format('d/m/Y') }}</small></td>
                    <td><a href="{{ route('admin.contracts.show', $r->contract) }}">{{ $r->contract->code }}</a></td>
                    <td>{{ $r->customer->name }}</td>
                    <td class="small">{{ config('wdrms.refund_types.' . $r->type) }}</td>
                    <td class="small" style="max-width:260px">{{ $r->reason }}@if($r->reject_reason)<br><span class="text-danger">Từ chối: {{ $r->reject_reason }}</span>@endif</td>
                    <td class="text-end fw-600">{{ money($r->amount) }}</td>
                    <td class="small">{{ $r->requester?->name ?? 'Hệ thống' }}@if($r->approver)<br><span class="text-muted">Duyệt: {{ $r->approver->name }}</span>@endif</td>
                    <td>{!! status_badge('refund', $r->status) !!}</td>
                    <td class="text-end text-nowrap">
                        @if ($r->status === 'pending')
                            @can('refunds.approve')
                                <form method="post" action="{{ route('admin.refunds.approve', $r) }}" class="d-inline" data-confirm="Duyệt hoàn {{ money($r->amount) }} cho {{ $r->customer->name }}? (Hoàn bằng tiền mặt – có thể đổi trong biên nhận)">@csrf<input type="hidden" name="method" value="cash"><button class="btn btn-champagne btn-sm">Duyệt</button></form>
                                <form method="post" action="{{ route('admin.refunds.reject', $r) }}" class="d-inline" data-confirm="Từ chối yêu cầu hoàn tiền?" data-confirm-input="reject_reason" data-confirm-danger>@csrf<button class="btn btn-outline-danger btn-sm">Từ chối</button></form>
                            @endcan
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="9"><div class="empty-state"><i class="bi bi-arrow-counterclockwise"></i>Không có yêu cầu hoàn tiền.</div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $refunds->links() }}</div>
@endsection

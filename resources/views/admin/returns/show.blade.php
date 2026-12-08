@extends('layouts.admin')
@section('title', 'Phiếu trả ' . $record->code)
@section('breadcrumb')<a href="{{ route('admin.contracts.show', $record->contract) }}">{{ $record->contract->code }}</a> <span class="mx-1">/</span> {{ $record->code }}@endsection
@section('actions')<a href="{{ route('admin.contracts.show', $record->contract) }}" class="btn btn-lux btn-sm">Về hợp đồng</a>@endsection

@section('content')
<div class="row g-3">
    <div class="col-lg-8">
        <form method="post" action="{{ route('admin.returns.approve', $record) }}" class="card-lux" data-confirm="Phê duyệt các khoản phí hư hỏng? Khoản phí sẽ được cộng vào hợp đồng.">
            @csrf
            <div class="card-header">Kết quả kiểm tra sau thuê {!! status_badge('fee', $record->fee_status) !!}</div>
            <div class="table-responsive">
                <table class="table table-lux">
                    <thead><tr><th>Tài sản</th><th>Tình trạng</th><th>Hư hỏng / ghi chú</th><th class="text-end">Phí đề xuất</th><th class="text-end" style="width:170px">Phí duyệt</th></tr></thead>
                    <tbody>
                    @foreach ($record->items as $i)
                        <tr>
                            <td>{{ $i->inventoryItem->product->name }}<br><code>{{ $i->inventoryItem->code }}</code></td>
                            <td><span class="badge-soft badge-soft-{{ in_array($i->condition, ['normal', 'dirty']) ? 'success' : 'danger' }}">{{ config('wdrms.conditions.' . $i->condition) }}</span></td>
                            <td class="small">{{ $i->damage_type }} {{ $i->note }}</td>
                            <td class="text-end">{{ money($i->proposed_fee) }}</td>
                            <td class="text-end">
                                @if ($record->fee_status === 'pending' && auth()->user()->can('fees.approve'))
                                    <input type="number" name="fees[{{ $i->id }}]" value="{{ $i->proposed_fee }}" min="0" step="1000" class="form-control form-control-sm text-end">
                                @else
                                    {{ $i->approved_fee !== null ? money($i->approved_fee) : '—' }}
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            @if ($record->fee_status === 'pending')
                @can('fees.approve')
                    <div class="card-body border-top d-flex justify-content-end"><button class="btn btn-lux"><i class="bi bi-check2-circle me-1"></i>Phê duyệt phí</button></div>
                @else
                    <div class="card-body border-top small text-muted">Đang chờ quản lý phê duyệt phí.</div>
                @endcan
            @endif
        </form>
        @if ($record->images)
            <div class="card-lux mt-3"><div class="card-header">Hình ảnh bằng chứng</div><div class="card-body d-flex gap-2 flex-wrap">
                @foreach ($record->images as $img)<a href="{{ media_url($img) }}" target="_blank"><img src="{{ media_url($img) }}" class="img-preview"></a>@endforeach
            </div></div>
        @endif
    </div>
    <div class="col-lg-4">
        <div class="card-lux">
            <div class="card-header">Thông tin phiếu</div>
            <div class="card-body">
                <dl class="kv small">
                    <dt>Khách hàng</dt><dd>{{ $record->contract->customer->name }}</dd>
                    <dt>Người trả</dt><dd>{{ $record->returned_by }}</dd>
                    <dt>Thời gian trả</dt><dd>{{ $record->returned_at->format('H:i d/m/Y') }}</dd>
                    <dt>Hạn trả</dt><dd>{{ fdate($record->contract->end_date) }}</dd>
                    <dt>Nhân viên nhận</dt><dd>{{ $record->staff?->name }}</dd>
                    <dt>Duyệt phí</dt><dd>{{ $record->approver?->name ?? '—' }} {{ $record->approved_at?->format('d/m H:i') }}</dd>
                    <dt>Ghi chú</dt><dd>{{ $record->note ?: '—' }}</dd>
                </dl>
                <div class="money-box mt-3">
                    <div class="row-line"><span>Số ngày trễ</span><span>{{ $record->late_days }}</span></div>
                    <div class="row-line"><span>Phí trả trễ</span><span>{{ money($record->late_fee) }}</span></div>
                    <div class="row-line"><span>Phí hư hỏng</span><span>{{ money($record->damage_fee) }}</span></div>
                    <div class="row-line total"><span>Tổng phí phát sinh</span><span>{{ money($record->late_fee + $record->damage_fee) }}</span></div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

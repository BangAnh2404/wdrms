@extends('layouts.admin')
@section('title', 'Tài sản ' . $item->code)
@section('breadcrumb')<a href="{{ route('admin.inventory.index') }}">Kho & tài sản</a> <span class="mx-1">/</span> {{ $item->code }}@endsection

@section('content')
<div class="row g-3">
    <div class="col-lg-4">
        <div class="card-lux">
            <img src="{{ $item->product->image_url }}" class="w-100 rounded-top" style="aspect-ratio:4/3;object-fit:cover" alt="">
            <div class="card-body">
                <h5 class="mb-1">{{ $item->product->name }}</h5>
                <code>{{ $item->code }}</code>
                <div class="my-2">{!! status_badge('item', $item->status) !!}</div>
                <dl class="kv small"><dt>Ngày nhập</dt><dd>{{ fdate($item->acquired_at) }}</dd><dt>Ghi chú</dt><dd>{{ $item->condition_note ?: '—' }}</dd></dl>
            </div>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="card-lux mb-3">
            <div class="card-header">Lịch sử thay đổi tình trạng</div>
            <div class="card-body">
                <ul class="timeline">
                    @forelse ($item->statusLogs as $log)
                        <li>{!! $log->from_status ? status_badge('item', $log->from_status) . ' <i class="bi bi-arrow-right mx-1"></i>' : '' !!}{!! status_badge('item', $log->to_status) !!}
                            <div class="mt-1">{{ $log->reason }}</div><small class="text-muted">{{ $log->created_at->format('H:i d/m/Y') }} · {{ $log->user?->name ?? 'Hệ thống' }}</small></li>
                    @empty
                        <li class="text-muted">Chưa có lịch sử.</li>
                    @endforelse
                </ul>
            </div>
        </div>
        <div class="card-lux mb-3">
            <div class="card-header">Lịch sử vệ sinh & bảo trì</div>
            <table class="table table-lux"><thead><tr><th>Mã</th><th>Loại</th><th>Nội dung</th><th class="text-end">Chi phí</th><th>Trạng thái</th></tr></thead><tbody>
                @forelse ($item->maintenanceTasks as $t)
                    <tr><td>{{ $t->code }}</td><td>{{ \App\Models\MaintenanceTask::TYPES[$t->type] }}</td><td class="small">{{ $t->description }}</td><td class="text-end">{{ money($t->actual_cost ?: $t->estimated_cost) }}</td><td>{!! status_badge('maintenance', $t->status) !!}</td></tr>
                @empty <tr><td colspan="5" class="text-center text-muted py-3">Chưa có</td></tr> @endforelse
            </tbody></table>
        </div>
        <div class="card-lux">
            <div class="card-header">Lịch thuê của tài sản</div>
            <table class="table table-lux"><thead><tr><th>Booking</th><th>Khách hàng</th><th>Thời gian</th><th>Trạng thái</th></tr></thead><tbody>
                @forelse ($item->bookingItems->sortByDesc(fn ($bi) => $bi->booking->pickup_date) as $bi)
                    <tr><td><a href="{{ route('admin.bookings.show', $bi->booking) }}">{{ $bi->booking->code }}</a></td><td>{{ $bi->booking->customer->name }}</td><td class="small">{{ fdate($bi->booking->pickup_date) }} → {{ fdate($bi->booking->return_date) }}</td><td>{!! status_badge('booking', $bi->booking->status) !!}</td></tr>
                @empty <tr><td colspan="4" class="text-center text-muted py-3">Chưa có lượt thuê</td></tr> @endforelse
            </tbody></table>
        </div>
    </div>
</div>
@endsection

@extends('account._layout')
@section('title', 'Hợp đồng ' . $contract->code)

@section('account')
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div><a href="{{ route('account.contracts.index') }}" class="small text-muted text-decoration-none"><i class="bi bi-arrow-left"></i> Hợp đồng</a><h3 class="mb-0">Hợp đồng {{ $contract->code }}</h3></div>
    <div class="d-flex gap-2 align-items-center">{!! status_badge('contract', $contract->status) !!}<button onclick="window.print()" class="btn btn-outline-lux btn-sm no-print"><i class="bi bi-printer me-1"></i>In / PDF</button></div>
</div>
@include('partials.contract-stepper', ['booking' => null])

@if ($contract->status === 'pending_confirmation')
    <div class="card-lux mb-3 border-warning">
        <div class="card-body">
            @if ($contract->customer_accepted_at)
                <div class="d-flex gap-2 align-items-center text-success"><i class="bi bi-patch-check fs-4"></i><div>Bạn đã đồng ý điều khoản lúc {{ $contract->customer_accepted_at->format('H:i d/m/Y') }}. Hợp đồng sẽ có hiệu lực khi cửa hàng xác nhận và nhận đủ tiền cọc ({{ money($contract->depositPaid()) }} / {{ money($contract->deposit) }}).</div></div>
            @else
                <form method="post" action="{{ route('account.contracts.accept', $contract) }}" class="d-flex flex-wrap gap-3 align-items-center">
                    @csrf
                    <div class="form-check flex-grow-1">
                        <input class="form-check-input" type="checkbox" name="agree" value="1" id="agree" required>
                        <label class="form-check-label" for="agree">Tôi đã đọc và đồng ý toàn bộ điều khoản, chính sách trả trễ và chính sách hư hỏng dưới đây.</label>
                    </div>
                    <button class="btn btn-lux"><i class="bi bi-pen me-1"></i>Xác nhận đồng ý</button>
                </form>
            @endif
        </div>
    </div>
@endif

<div class="row g-3">
    <div class="col-md-7">
        <div class="card-lux mb-3">
            <div class="card-header">Tài sản thuê</div>
            <div class="table-responsive">
                <table class="table table-lux">
                    <thead><tr><th>Trang phục</th><th>Mã tài sản</th><th class="text-end">Đơn giá</th><th class="text-end">Thành tiền</th></tr></thead>
                    <tbody>
                    @foreach ($contract->items as $it)
                        <tr><td>{{ $it->product_name }}</td><td><code>{{ $it->inventoryItem->code }}</code></td><td class="text-end small">{{ money($it->unit_price) }} × {{ $it->days }}</td><td class="text-end">{{ money($it->line_total) }}</td></tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card-lux">
            <div class="card-header">Điều khoản hợp đồng</div>
            <div class="card-body small">
                <p style="white-space:pre-line">{{ $contract->terms }}</p>
                <h6 class="serif">Chính sách trả trễ</h6><p>{{ $contract->late_policy }}</p>
                <h6 class="serif">Chính sách hư hỏng</h6><p class="mb-0">{{ $contract->damage_policy }}</p>
            </div>
        </div>
    </div>
    <div class="col-md-5">
        <div class="card-lux mb-3">
            <div class="card-header">Thanh toán</div>
            <div class="card-body">@include('partials.contract-money')</div>
        </div>
        <div class="card-lux">
            <div class="card-header">Giao nhận</div>
            <div class="card-body">
                <ul class="timeline">
                    <li><strong>Thời gian thuê</strong><br>{{ fdate($contract->start_date) }} → {{ fdate($contract->end_date) }}</li>
                    @foreach ($contract->handovers as $h)<li><strong>Đã nhận đồ</strong> {{ $h->handed_at->format('H:i d/m/Y') }}<br><span class="text-muted">{{ $h->condition_note }}</span></li>@endforeach
                    @if ($contract->returnRecord)
                        <li><strong>Đã trả đồ</strong> {{ $contract->returnRecord->returned_at->format('H:i d/m/Y') }}
                            @if ($contract->returnRecord->late_days)<br><span class="text-danger">Trễ {{ $contract->returnRecord->late_days }} ngày</span>@endif
                        </li>
                    @endif
                </ul>
            </div>
        </div>
    </div>
</div>
@endsection

@extends('layouts.admin')
@section('title', 'Hợp đồng ' . $contract->code)
@section('breadcrumb')<a href="{{ route('admin.contracts.index') }}">Hợp đồng</a> <span class="mx-1">/</span> {{ $contract->code }}@endsection
@section('actions')
    <a href="{{ route('admin.contracts.print', $contract) }}" target="_blank" class="btn btn-outline-lux btn-sm"><i class="bi bi-file-pdf me-1"></i>In / Xuất PDF</a>
    @if (in_array($contract->status, ['pending_confirmation', 'active', 'disputed']))
        @can('payments.create')<a href="{{ route('admin.payments.create', ['contract' => $contract->id]) }}" class="btn btn-champagne btn-sm"><i class="bi bi-cash me-1"></i>Thu tiền</a>@endcan
    @endif
    @if ($contract->status === 'active' && ! $contract->isHandedOver())
        @can('handovers.manage')<a href="{{ route('admin.handovers.create', $contract) }}" class="btn btn-lux btn-sm"><i class="bi bi-box-arrow-up-right me-1"></i>Giao đồ</a>@endcan
    @endif
    @if ($contract->status === 'active' && $contract->isHandedOver() && ! $contract->isReturned())
        @can('returns.manage')<a href="{{ route('admin.returns.create', $contract) }}" class="btn btn-lux btn-sm"><i class="bi bi-arrow-return-left me-1"></i>Nhận trả đồ</a>@endcan
    @endif
    @if (in_array($contract->status, ['active', 'disputed']))
        @can('contracts.manage')
            <form method="post" action="{{ route('admin.contracts.dispute', $contract) }}" @if($contract->status === 'active') data-confirm="Đánh dấu hợp đồng đang tranh chấp?" data-confirm-input="reason" data-confirm-placeholder="Nội dung tranh chấp..." @else data-confirm="Đóng tranh chấp và đưa hợp đồng về hiệu lực?" @endif>@csrf
                <button class="btn btn-outline-lux btn-sm">{{ $contract->status === 'disputed' ? 'Đóng tranh chấp' : 'Tranh chấp' }}</button>
            </form>
        @endcan
    @endif
    @if (in_array($contract->status, ['pending_confirmation', 'active']) && ! $contract->isHandedOver())
        @can('contracts.manage')
            <form method="post" action="{{ route('admin.contracts.cancel', $contract) }}" data-confirm="Hủy hợp đồng sẽ hủy booking, giải phóng tài sản và tạo yêu cầu hoàn tiền theo chính sách ({{ setting('cancel_refund_percent') }}% cọc)." data-confirm-title="Hủy hợp đồng" data-confirm-input="reason" data-confirm-danger data-confirm-button="Hủy hợp đồng">@csrf<button class="btn btn-outline-danger btn-sm">Hủy HĐ</button></form>
        @endcan
    @endif
@endsection

@section('content')
@include('partials.contract-stepper', ['booking' => $contract->booking])

{{-- Hộp hành động theo trạng thái --}}
@if ($contract->status === 'pending_confirmation')
    <div class="card-lux mb-3" style="border-color:var(--champagne)">
        <div class="card-body d-flex flex-wrap gap-3 align-items-center justify-content-between">
            <div>
                <div class="fw-600 mb-1"><i class="bi bi-hourglass-split text-champagne me-1"></i>Chờ kích hoạt hợp đồng</div>
                <div class="small">
                    <i class="bi {{ $contract->customer_accepted_at ? 'bi-check-circle-fill text-success' : 'bi-circle' }}"></i> Khách đồng ý điều khoản {{ $contract->customer_accepted_at ? '(' . $contract->customer_accepted_at->format('H:i d/m') . ')' : '' }}
                    <span class="mx-2">·</span>
                    <i class="bi {{ $contract->depositPaid() >= $contract->deposit ? 'bi-check-circle-fill text-success' : 'bi-circle' }}"></i> Đã thu cọc {{ money($contract->depositPaid()) }} / {{ money($contract->deposit) }}
                </div>
            </div>
            @can('contracts.confirm')
                <form method="post" action="{{ route('admin.contracts.confirm', $contract) }}" class="d-flex gap-3 align-items-center" data-confirm="Kích hoạt hợp đồng {{ $contract->code }}?">
                    @csrf
                    @unless ($contract->customer_accepted_at)
                        <div class="form-check small mb-0"><input class="form-check-input" type="checkbox" name="customer_accepted" value="1" id="ca"><label class="form-check-label" for="ca">Khách đã ký xác nhận tại quầy</label></div>
                    @endunless
                    <button class="btn btn-lux"><i class="bi bi-patch-check me-1"></i>Kích hoạt hợp đồng</button>
                </form>
            @endcan
        </div>
    </div>
@endif
@if ($contract->status === 'active' && $contract->isReturned())
    <div class="card-lux mb-3" style="border-color:var(--champagne)">
        <div class="card-body d-flex flex-wrap gap-3 align-items-center justify-content-between">
            <div>
                <div class="fw-600"><i class="bi bi-calculator text-champagne me-1"></i>Quyết toán hợp đồng</div>
                <div class="small text-muted">Còn phải thu {{ money($contract->balance()) }} · Cọc đang giữ {{ money($contract->depositHeld()) }}.
                    @if ($contract->returnRecord->fee_status === 'pending')<span class="text-danger">Phí hư hỏng đang chờ duyệt.</span>@endif
                    Phần còn nợ sẽ được khấu trừ vào cọc, phần cọc dư tạo yêu cầu hoàn.</div>
            </div>
            @can('contracts.confirm')
                <form method="post" action="{{ route('admin.contracts.settle', $contract) }}" data-confirm="Quyết toán: khấu trừ {{ money(min($contract->balance(), $contract->depositHeld())) }} từ tiền cọc và hoàn {{ money(max(0, $contract->depositHeld() - $contract->balance())) }} cho khách. Tiếp tục?">@csrf
                    <button class="btn btn-lux" @disabled($contract->returnRecord->fee_status === 'pending')>Quyết toán & đóng HĐ</button>
                </form>
            @endcan
        </div>
    </div>
@endif

<div class="row g-3">
    <div class="col-lg-8">
        <div class="card-lux mb-3">
            <div class="card-header">Tài sản cho thuê {!! status_badge('contract', $contract->status) !!}</div>
            <div class="table-responsive">
                <table class="table table-lux">
                    <thead><tr><th>Trang phục</th><th>Mã tài sản</th><th>Tình trạng</th><th class="text-end">Đơn giá</th><th class="text-end">Phí trễ/ngày</th><th class="text-end">Thành tiền</th></tr></thead>
                    <tbody>
                    @foreach ($contract->items as $it)
                        <tr><td>{{ $it->product_name }}</td><td><code>{{ $it->inventoryItem->code }}</code></td><td>{!! status_badge('item', $it->inventoryItem->status) !!}</td><td class="text-end small">{{ money($it->unit_price) }} × {{ $it->days }}</td><td class="text-end small">{{ money($it->late_fee_per_day) }}</td><td class="text-end fw-600">{{ money($it->line_total) }}</td></tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card-lux mb-3">
            <div class="card-header">Giao dịch thanh toán @can('payments.create')@if(in_array($contract->status, ['pending_confirmation','active','disputed']))<a href="{{ route('admin.payments.create', ['contract' => $contract->id]) }}" class="btn btn-outline-lux btn-sm">+ Ghi nhận</a>@endif @endcan</div>
            <div class="table-responsive">
                <table class="table table-lux">
                    <thead><tr><th>Mã GD</th><th>Loại</th><th>Phương thức</th><th>Thời gian</th><th>Người thu</th><th class="text-end">Số tiền</th><th>TT</th><th></th></tr></thead>
                    <tbody>
                    @forelse ($contract->payments as $p)
                        <tr><td class="fw-600">{{ $p->code }}</td><td>{{ config('wdrms.payment_types.' . $p->type) }}</td><td class="small">{{ config('wdrms.payment_methods.' . $p->method) }}{{ $p->reference ? ' · ' . $p->reference : '' }}</td><td class="small">{{ $p->paid_at->format('H:i d/m/Y') }}</td><td class="small">{{ $p->user?->name }}</td><td class="text-end">{{ money($p->amount) }}</td><td>{!! status_badge('payment', $p->status) !!}</td><td><a href="{{ route('admin.payments.receipt', $p) }}" target="_blank" class="btn btn-link btn-sm p-0" title="Biên nhận"><i class="bi bi-receipt"></i></a></td></tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted py-3">Chưa có giao dịch</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        @if ($contract->refunds->isNotEmpty() || auth()->user()->can('refunds.request'))
        <div class="card-lux mb-3">
            <div class="card-header">Hoàn tiền
                @can('refunds.request')@if($contract->depositPaid() + $contract->paidAmount() > 0)<button class="btn btn-outline-lux btn-sm" data-bs-toggle="modal" data-bs-target="#refundModal">+ Yêu cầu hoàn</button>@endif @endcan
            </div>
            <table class="table table-lux">
                <thead><tr><th>Mã</th><th>Loại</th><th>Lý do</th><th class="text-end">Số tiền</th><th>Trạng thái</th></tr></thead>
                <tbody>
                @forelse ($contract->refunds as $r)
                    <tr><td>{{ $r->code }}</td><td class="small">{{ config('wdrms.refund_types.' . $r->type) }}</td><td class="small">{{ $r->reason }}</td><td class="text-end">{{ money($r->amount) }}</td><td>{!! status_badge('refund', $r->status) !!}</td></tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-3">Không có</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @endif

        <div class="card-lux">
            <div class="card-header">Điều khoản</div>
            <div class="card-body small">
                <p style="white-space:pre-line">{{ $contract->terms }}</p>
                <p><strong>Chính sách trả trễ:</strong> {{ $contract->late_policy }}</p>
                <p class="mb-0"><strong>Chính sách hư hỏng:</strong> {{ $contract->damage_policy }}</p>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card-lux mb-3">
            <div class="card-header">Khách hàng</div>
            <div class="card-body">
                <a href="{{ route('admin.customers.show', $contract->customer) }}" class="fw-600">{{ $contract->customer_info['name'] ?? $contract->customer->name }}</a>
                <div class="small text-muted">{{ $contract->customer_info['phone'] ?? '' }} · {{ $contract->customer_info['email'] ?? '' }}</div>
                <hr>
                <dl class="kv small">
                    <dt>Booking</dt><dd><a href="{{ route('admin.bookings.show', $contract->booking) }}">{{ $contract->booking->code }}</a></dd>
                    <dt>Thời gian thuê</dt><dd>{{ fdate($contract->start_date) }} → {{ fdate($contract->end_date) }}</dd>
                    <dt>Kích hoạt</dt><dd>{{ $contract->confirmer?->name ?? '—' }} {{ $contract->confirmed_at?->format('H:i d/m') }}</dd>
                    @if ($contract->completed_at)<dt>Hoàn tất</dt><dd>{{ $contract->completed_at->format('H:i d/m/Y') }}</dd>@endif
                </dl>
            </div>
        </div>
        <div class="card-lux mb-3">
            <div class="card-header">Tài chính</div>
            <div class="card-body">@include('partials.contract-money')</div>
        </div>
        <div class="card-lux">
            <div class="card-header">Giao nhận & trả đồ</div>
            <div class="card-body">
                <ul class="timeline">
                    @foreach ($contract->handovers as $h)
                        <li><strong>Giao đồ {{ $h->code }}</strong> · <a href="{{ route('admin.handovers.print', $h) }}" target="_blank">Biên bản</a><br>{{ $h->handed_at->format('H:i d/m/Y') }} · {{ $h->staff?->name }} → {{ $h->receiver_name }}<br><span class="text-muted">{{ $h->condition_note }}</span>
                            @if ($h->accessories)<br><small>Phụ kiện: {{ $h->accessories }}</small>@endif
                            @if ($h->images)<div class="d-flex gap-1 mt-1">@foreach ($h->images as $img)<a href="{{ media_url($img) }}" target="_blank"><img src="{{ media_url($img) }}" style="width:42px;height:42px;object-fit:cover" class="rounded"></a>@endforeach</div>@endif
                        </li>
                    @endforeach
                    @if ($rr = $contract->returnRecord)
                        <li><strong>Nhận trả {{ $rr->code }}</strong> · <a href="{{ route('admin.returns.show', $rr) }}">Chi tiết</a><br>{{ $rr->returned_at->format('H:i d/m/Y') }} · trễ {{ $rr->late_days }} ngày<br>{!! status_badge('fee', $rr->fee_status) !!}</li>
                    @endif
                    @if ($contract->handovers->isEmpty())<li class="text-muted">Chưa giao đồ</li>@endif
                </ul>
            </div>
        </div>
    </div>
</div>

@can('refunds.request')
<div class="modal fade" id="refundModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form method="post" action="{{ route('admin.refunds.store') }}" class="modal-content">
            @csrf
            <input type="hidden" name="contract_id" value="{{ $contract->id }}">
            <div class="modal-header"><h5 class="modal-title serif">Yêu cầu hoàn tiền</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-3"><label class="form-label required">Loại hoàn</label><select name="type" class="form-select">@foreach (config('wdrms.refund_types') as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></div>
                <div class="mb-3"><label class="form-label required">Số tiền</label><input type="number" name="amount" class="form-control" min="1000" step="1000" data-money required></div>
                <div class="mb-1"><label class="form-label required">Lý do</label><textarea name="reason" class="form-control" rows="2" required></textarea></div>
                <div class="form-text">Yêu cầu cần người có quyền phê duyệt (BR-017).</div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-outline-lux" data-bs-dismiss="modal">Đóng</button><button class="btn btn-lux">Gửi yêu cầu</button></div>
        </form>
    </div>
</div>
@endcan
@endsection

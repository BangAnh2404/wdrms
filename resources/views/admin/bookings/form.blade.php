@extends('layouts.admin')
@section('title', $booking->exists ? 'Sửa booking ' . $booking->code : 'Tạo booking tại cửa hàng')
@section('breadcrumb')<a href="{{ route('admin.bookings.index') }}">Booking</a> <span class="mx-1">/</span> {{ $booking->exists ? $booking->code : 'Tạo mới' }}@endsection

@section('content')
<form method="post" action="{{ $booking->exists ? route('admin.bookings.update', $booking) : route('admin.bookings.store') }}" id="bkForm">
    @csrf
    @if ($booking->exists) @method('PUT') @endif
    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card-lux mb-3">
                <div class="card-header">1. Khách hàng</div>
                <div class="card-body">
                    @if ($booking->exists)
                        <input type="hidden" name="customer_id" value="{{ $booking->customer_id }}">
                        <div class="fw-600">{{ $booking->customer->name }} · {{ $booking->customer->phone }}</div>
                    @else
                        <select name="customer_id" class="form-select mb-2" id="custSel">
                            <option value="">+ Khách hàng mới</option>
                            @foreach ($customers as $c)<option value="{{ $c->id }}" @selected(old('customer_id', $selected) == $c->id)>{{ $c->name }} – {{ $c->phone }} ({{ $c->code }})</option>@endforeach
                        </select>
                        <div class="row g-2" id="newCust">
                            <div class="col-md-6"><input name="new_name" value="{{ old('new_name') }}" class="form-control" placeholder="Họ tên khách mới"></div>
                            <div class="col-md-6"><input name="new_phone" value="{{ old('new_phone') }}" class="form-control" placeholder="Số điện thoại"></div>
                        </div>
                    @endif
                </div>
            </div>
            <div class="card-lux mb-3">
                <div class="card-header">2. Thời gian thuê</div>
                <div class="card-body row g-3">
                    <div class="col-md-6"><label class="form-label required">Ngày nhận</label><input type="date" name="pickup_date" value="{{ old('pickup_date', $booking->pickup_date?->toDateString()) }}" class="form-control" required></div>
                    <div class="col-md-6"><label class="form-label required">Ngày trả</label><input type="date" name="return_date" value="{{ old('return_date', $booking->return_date?->toDateString()) }}" class="form-control" required></div>
                </div>
            </div>
            <div class="card-lux">
                <div class="card-header">3. Trang phục <small class="text-muted font-sans">Nhập số lượng cho sản phẩm cần thuê</small></div>
                <div class="card-body pb-0"><input type="search" id="pSearch" class="form-control mb-2" placeholder="Lọc nhanh theo tên / mã..."></div>
                <div class="table-responsive" style="max-height:440px">
                    <table class="table table-lux">
                        <thead><tr><th>Sản phẩm</th><th class="text-end">Giá/ngày</th><th class="text-end">Cọc</th><th class="text-center">Còn trống</th><th style="width:100px">SL</th></tr></thead>
                        <tbody>
                        @foreach ($products as $p)
                            <tr class="prow" data-name="{{ \Illuminate\Support\Str::lower($p->name . ' ' . $p->code) }}">
                                <td><span class="fw-600">{{ $p->name }}</span><br><small class="text-muted">{{ $p->code }} · Size {{ $p->size ?: '—' }}</small></td>
                                <td class="text-end small">{{ money($p->rental_price) }}</td>
                                <td class="text-end small">{{ money($p->deposit_amount) }}</td>
                                <td class="text-center"><span class="avail" data-id="{{ $p->id }}">—</span></td>
                                <td><input type="number" min="0" max="10" name="items[{{ $p->id }}]" value="{{ old('items.' . $p->id, $lines[$p->id] ?? '') }}" class="form-control form-control-sm qty"></td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card-lux position-sticky" style="top:84px">
                <div class="card-header">Báo giá</div>
                <div class="card-body">
                    <div id="quoteMsg" class="small text-muted mb-2">Chọn ngày và sản phẩm để xem báo giá.</div>
                    <div class="money-box mb-3">
                        <div class="row-line"><span>Số ngày</span><span id="qDays">—</span></div>
                        <div class="row-line"><span>Tiền thuê</span><span id="qSub">—</span></div>
                        <div class="row-line"><span>Giảm giá</span><span id="qDisc" class="text-success">—</span></div>
                        <div class="row-line total"><span>Tổng</span><span id="qTotal">—</span></div>
                        <div class="row-line"><span>Tiền cọc</span><span id="qDep">—</span></div>
                    </div>
                    @unless ($booking->exists)
                        <div class="mb-2"><label class="form-label">Mã khuyến mãi</label><input name="promo_code" id="promo" value="{{ old('promo_code') }}" class="form-control text-uppercase"><div id="promoErr" class="small text-danger"></div></div>
                    @endunless
                    <div class="mb-2"><label class="form-label">Người liên hệ</label><input name="contact_name" value="{{ old('contact_name', $booking->contact_name) }}" class="form-control"></div>
                    <div class="mb-2"><label class="form-label">SĐT liên hệ</label><input name="contact_phone" value="{{ old('contact_phone', $booking->contact_phone) }}" class="form-control"></div>
                    <div class="mb-3"><label class="form-label">Ghi chú</label><textarea name="note" class="form-control" rows="2">{{ old('note', $booking->note) }}</textarea></div>
                    <button class="btn btn-lux w-100"><i class="bi bi-check2 me-1"></i>{{ $booking->exists ? 'Lưu thay đổi' : 'Tạo booking' }}</button>
                    <p class="small text-muted mt-2 mb-0"><i class="bi bi-shield-check me-1"></i>Hệ thống kiểm tra lại lịch trống & khóa tài sản khi lưu để chống đặt trùng.</p>
                </div>
            </div>
        </div>
    </div>
</form>
@endsection

@push('scripts')
<script>
(function () {
    var f = document.getElementById('bkForm');
    var cs = document.getElementById('custSel'), nc = document.getElementById('newCust');
    if (cs) { var t = function () { nc.style.display = cs.value ? 'none' : ''; }; cs.addEventListener('change', t); t(); }
    document.getElementById('pSearch').addEventListener('input', function () {
        var q = this.value.toLowerCase();
        document.querySelectorAll('.prow').forEach(function (r) { r.style.display = r.dataset.name.includes(q) ? '' : 'none'; });
    });
    var timer;
    function quote() {
        clearTimeout(timer);
        timer = setTimeout(function () {
            var params = new URLSearchParams();
            params.set('pickup', f.pickup_date.value); params.set('return', f.return_date.value);
            @if ($booking->exists) params.set('exclude', '{{ $booking->id }}'); @endif
            var promo = document.getElementById('promo'); if (promo && promo.value) params.set('promo', promo.value);
            document.querySelectorAll('.qty').forEach(function (i) { var id = i.name.match(/\d+/)[0]; params.set('items[' + id + ']', i.value || 0); });
            fetch('{{ route('admin.bookings.quote') }}?' + params.toString(), { headers: { Accept: 'application/json' } }).then(r => r.json()).then(function (d) {
                var msg = document.getElementById('quoteMsg');
                if (!d.ok) { msg.className = 'small text-danger mb-2'; msg.textContent = d.message; return; }
                msg.className = 'small text-muted mb-2'; msg.textContent = 'Báo giá đã tính cả quy tắc giá mùa cưới / ngày đặc biệt.';
                document.getElementById('qDays').textContent = d.days + ' ngày';
                document.getElementById('qSub').textContent = d.subtotal;
                document.getElementById('qDisc').textContent = '− ' + d.discount;
                document.getElementById('qTotal').textContent = d.total;
                document.getElementById('qDep').textContent = d.deposit;
                var pe = document.getElementById('promoErr'); if (pe) pe.textContent = d.promo_error || '';
                document.querySelectorAll('.avail').forEach(function (s) {
                    var a = d.availability[s.dataset.id];
                    if (a) { s.innerHTML = '<span class="badge-soft badge-soft-' + (a.enough ? 'success' : 'danger') + '">' + a.free + '</span>'; }
                    else { s.textContent = '—'; }
                });
            });
        }, 300);
    }
    f.addEventListener('input', quote);
    quote();
})();
</script>
@endpush

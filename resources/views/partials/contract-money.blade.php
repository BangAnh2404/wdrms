{{-- Tổng hợp tài chính hợp đồng (SRS 6.1) --}}
<div class="money-box">
    <div class="row-line"><span>Tiền thuê</span><span>{{ money($contract->rental_total + $contract->discount) }}</span></div>
    @if ($contract->discount)<div class="row-line"><span>Giảm giá</span><span class="text-success">− {{ money($contract->discount) }}</span></div>@endif
    @if ($contract->late_fee)<div class="row-line"><span>Phí trả trễ</span><span class="text-danger">+ {{ money($contract->late_fee) }}</span></div>@endif
    @if ($contract->damage_fee)<div class="row-line"><span>Phí hư hỏng / bồi thường</span><span class="text-danger">+ {{ money($contract->damage_fee) }}</span></div>@endif
    <div class="row-line total"><span>Tổng thanh toán</span><span>{{ money($contract->totalPayable()) }}</span></div>
    <div class="row-line"><span>Đã thanh toán</span><span>{{ money($contract->paidAmount()) }}</span></div>
    @if ($contract->deposit_deduction)<div class="row-line"><span>Khấu trừ từ cọc</span><span>{{ money($contract->deposit_deduction) }}</span></div>@endif
    <div class="row-line fw-600"><span>Còn phải thanh toán</span><span class="{{ $contract->balance() ? 'text-danger' : 'text-success' }}">{{ money($contract->balance()) }}</span></div>
    <hr class="my-2">
    <div class="row-line"><span>Tiền cọc theo hợp đồng</span><span>{{ money($contract->deposit) }}</span></div>
    <div class="row-line"><span>Cọc đã nộp</span><span>{{ money($contract->depositPaid()) }}</span></div>
    <div class="row-line"><span>Đã hoàn / chờ hoàn</span><span>{{ money($contract->refundedAmount()) }} / {{ money($contract->pendingRefundAmount()) }}</span></div>
</div>

@php
    $booking = $contract?->booking ?? $booking;
    $steps = [
        'Đặt thuê' => true,
        'Xác nhận' => in_array($booking->status, ['confirmed', 'contracted', 'completed']),
        'Hợp đồng' => $contract && in_array($contract->status, ['active', 'completed', 'disputed']),
        'Giao đồ' => $contract && $contract->handovers->isNotEmpty(),
        'Trả đồ' => $contract && $contract->returnRecord,
        'Hoàn tất' => $contract && $contract->status === 'completed',
    ];
    $currentSet = false;
@endphp
@if ($booking->status === 'cancelled' || $contract?->status === 'cancelled')
    <div class="alert alert-secondary rounded-4"><i class="bi bi-x-circle me-1"></i>Đơn đã hủy. {{ $booking->cancel_reason ?? $contract?->cancel_reason }}</div>
@else
    <div class="stepper">
        @foreach ($steps as $label => $done)
            @php $cls = $done ? 'done' : (! $currentSet ? 'current' : ''); if (! $done) $currentSet = true; @endphp
            <div class="step {{ $cls }}"><div class="dot">@if($done)<i class="bi bi-check"></i>@else{{ $loop->iteration }}@endif</div>{{ $label }}</div>
        @endforeach
    </div>
@endif

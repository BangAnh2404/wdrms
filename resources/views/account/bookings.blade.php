@extends('account._layout')
@section('title', 'Booking của tôi')

@section('account')
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <h3 class="mb-0">Booking của tôi</h3>
    <div class="status-tabs mb-0">
        <a href="{{ route('account.bookings.index') }}" class="{{ ! request('status') ? 'active' : '' }}">Tất cả</a>
        @foreach (config('wdrms.statuses.booking') as $k => [$label])
            <a href="{{ route('account.bookings.index', ['status' => $k]) }}" class="{{ request('status') === $k ? 'active' : '' }}">{{ $label }}</a>
        @endforeach
    </div>
</div>
<div class="row g-3">
    @forelse ($bookings as $b)
        <div class="col-12">
            <div class="card-lux p-3 d-flex gap-3 align-items-center flex-wrap">
                <div class="d-flex" style="gap:-10px">
                    @foreach ($b->items->unique('product_id')->take(3) as $it)
                        <img src="{{ $it->product->image_url }}" class="rounded-3 border border-2 border-white" style="width:54px;height:70px;object-fit:cover;margin-right:-14px" alt="">
                    @endforeach
                </div>
                <div class="flex-grow-1 ms-3">
                    <a href="{{ route('account.bookings.show', $b) }}" class="serif fw-600 fs-5 text-decoration-none">{{ $b->code }}</a>
                    <div class="small text-muted">{{ $b->items->pluck('product.name')->unique()->implode(', ') }}</div>
                    <div class="small"><i class="bi bi-calendar3 me-1"></i>{{ fdate($b->pickup_date) }} → {{ fdate($b->return_date) }} ({{ $b->rental_days }} ngày)</div>
                </div>
                <div class="text-end">
                    {!! status_badge('booking', $b->status) !!}
                    <div class="fw-600 mt-2">{{ money($b->total) }}</div>
                </div>
            </div>
        </div>
    @empty
        <div class="col-12"><div class="card-lux empty-state"><i class="bi bi-journal"></i>Không có booking.</div></div>
    @endforelse
</div>
<div class="mt-3">{{ $bookings->links() }}</div>
@endsection

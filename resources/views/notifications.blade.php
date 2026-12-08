@extends($layout)
@section('title', 'Thông báo')

@section('actions')
    <form method="post" action="{{ route('notifications.readAll') }}">@csrf<button class="btn btn-outline-lux btn-sm"><i class="bi bi-check2-all me-1"></i>Đánh dấu tất cả đã đọc</button></form>
@endsection

@section('content')
@if ($layout === 'layouts.site')<div class="container py-5"><div class="d-flex justify-content-between align-items-center mb-4"><h1 class="mb-0">Thông báo</h1><form method="post" action="{{ route('notifications.readAll') }}">@csrf<button class="btn btn-outline-lux btn-sm">Đánh dấu tất cả đã đọc</button></form></div>@endif
<div class="card-lux">
    @forelse ($notifications as $n)
        <div class="d-flex gap-3 p-3 border-bottom {{ $n->read_at ? '' : 'bg-blush-soft' }}">
            <div class="stat-card p-0 border-0 shadow-none" style="width:42px;height:42px;flex-shrink:0;background:none"><div class="ic" style="width:42px;height:42px"><i class="bi bi-bell"></i></div></div>
            <div class="flex-grow-1">
                <div class="fw-600">{{ $n->title }} @unless($n->read_at)<span class="badge-soft badge-soft-danger ms-1">Mới</span>@endunless</div>
                <div class="text-muted small">{{ $n->message }}</div>
                <small class="text-muted">{{ $n->created_at->format('H:i d/m/Y') }} · {{ $n->created_at->diffForHumans() }}</small>
            </div>
            @if ($n->link)
                <form method="post" action="{{ route('notifications.read', $n) }}">@csrf<button class="btn btn-outline-lux btn-sm">Xem</button></form>
            @endif
        </div>
    @empty
        <div class="empty-state"><i class="bi bi-bell-slash"></i>Chưa có thông báo nào.</div>
    @endforelse
</div>
<div class="mt-3">{{ $notifications->links() }}</div>
@if ($layout === 'layouts.site')</div>@endif
@endsection

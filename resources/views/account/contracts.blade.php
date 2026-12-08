@extends('account._layout')
@section('title', 'Hợp đồng')

@section('account')
<h3 class="mb-3">Hợp đồng thuê</h3>
<div class="card-lux">
    <div class="table-responsive">
        <table class="table table-lux">
            <thead><tr><th>Mã hợp đồng</th><th>Thời gian thuê</th><th class="text-end">Tổng thanh toán</th><th class="text-end">Còn lại</th><th>Trạng thái</th><th></th></tr></thead>
            <tbody>
            @forelse ($contracts as $c)
                <tr>
                    <td class="fw-600">{{ $c->code }}</td>
                    <td class="small">{{ fdate($c->start_date) }} → {{ fdate($c->end_date) }}</td>
                    <td class="text-end">{{ money($c->totalPayable()) }}</td>
                    <td class="text-end {{ $c->balance() ? 'text-danger' : '' }}">{{ money($c->balance()) }}</td>
                    <td>{!! status_badge('contract', $c->status) !!}</td>
                    <td class="text-end"><a href="{{ route('account.contracts.show', $c) }}" class="btn btn-outline-lux btn-sm">Chi tiết</a></td>
                </tr>
            @empty
                <tr><td colspan="6"><div class="empty-state"><i class="bi bi-file-earmark"></i>Chưa có hợp đồng.</div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $contracts->links() }}</div>
@endsection

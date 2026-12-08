<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Contract;
use App\Services\AuditService;
use App\Services\ContractService;
use Illuminate\Http\Request;

/** FR-033 → FR-037, UC-004 */
class ContractController extends Controller
{
    public function __construct(private ContractService $service)
    {
    }

    public function index(Request $request)
    {
        $contracts = Contract::with(['customer', 'payments', 'refunds', 'returnRecord', 'handovers'])
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('code', 'like', "%$s%")->orWhereHas('customer', fn ($c) => $c->where('name', 'like', "%$s%")->orWhere('phone', 'like', "%$s%"))))
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->when($request->date, fn ($q, $d) => $q->whereDate('created_at', $d))
            ->latest()->paginate($this->perPage())->withQueryString();
        $counts = Contract::selectRaw('status, count(*) c')->groupBy('status')->pluck('c', 'status');

        return view('admin.contracts.index', compact('contracts', 'counts'));
    }

    public function store(Booking $booking)
    {
        $contract = $this->service->generate($booking);

        return redirect()->route('admin.contracts.show', $contract)->with('success', "Đã sinh hợp đồng {$contract->code}. Thu cọc và xác nhận để kích hoạt.");
    }

    public function show(Contract $contract)
    {
        $contract->load(['customer', 'booking', 'items.inventoryItem', 'payments.user', 'refunds', 'handovers.staff', 'returnRecord.items.inventoryItem', 'confirmer']);

        return view('admin.contracts.show', compact('contract'));
    }

    /** Bản in / xuất PDF (dùng chức năng "In → Lưu PDF" của trình duyệt). */
    public function print(Contract $contract)
    {
        $contract->load(['customer', 'items.inventoryItem', 'payments']);

        return view('admin.contracts.print', compact('contract'));
    }

    public function confirm(Request $request, Contract $contract)
    {
        $this->service->confirm($contract, $request->boolean('customer_accepted'));

        return back()->with('success', "Hợp đồng {$contract->code} đã có hiệu lực.");
    }

    public function settle(Contract $contract)
    {
        $this->service->settle($contract);

        return back()->with('success', 'Đã quyết toán và đóng hợp đồng. Yêu cầu hoàn cọc (nếu có) đã được tạo.');
    }

    public function cancel(Request $request, Contract $contract)
    {
        $data = $request->validate(['reason' => 'required|string|max:255'], [], ['reason' => 'lý do']);
        $this->service->cancel($contract, $data['reason']);

        return back()->with('success', 'Đã hủy hợp đồng.');
    }

    public function dispute(Request $request, Contract $contract)
    {
        if ($contract->status === 'disputed') {
            $contract->update(['status' => 'active']);
            AuditService::log('contract.resolve', $contract, 'Giải quyết tranh chấp', ['status' => 'disputed'], ['status' => 'active']);

            return back()->with('success', 'Đã đóng tranh chấp, hợp đồng trở lại hiệu lực.');
        }
        abort_unless($contract->status === 'active', 422, 'Chỉ hợp đồng đang hiệu lực mới đánh dấu tranh chấp.');
        $data = $request->validate(['reason' => 'required|string|max:255']);
        $contract->update(['status' => 'disputed']);
        AuditService::log('contract.dispute', $contract, 'Tranh chấp: ' . $data['reason'], ['status' => 'active'], ['status' => 'disputed']);

        return back()->with('success', 'Đã đánh dấu hợp đồng đang tranh chấp.');
    }
}

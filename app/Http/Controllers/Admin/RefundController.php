<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Contract;
use App\Models\Refund;
use App\Services\AuditService;
use App\Services\ContractService;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/** FR-049, BR-017 – chỉ người có quyền mới hoàn tiền; mọi hoàn tiền cần lý do và lịch sử. */
class RefundController extends Controller
{
    public function index(Request $request)
    {
        $refunds = Refund::with(['contract', 'customer', 'requester', 'approver'])
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->latest()->paginate($this->perPage())->withQueryString();
        $pendingTotal = (int) Refund::where('status', 'pending')->sum('amount');

        return view('admin.refunds.index', compact('refunds', 'pendingTotal'));
    }

    /** Yêu cầu hoàn tiền điều chỉnh thủ công. */
    public function store(Request $request, ContractService $service)
    {
        $data = $request->validate([
            'contract_id' => 'required|exists:contracts,id',
            'type' => 'required|in:deposit,cancel,adjust',
            'amount' => 'required|integer|min:1000',
            'reason' => 'required|string|max:255',
        ], [], ['reason' => 'lý do', 'amount' => 'số tiền']);
        $contract = Contract::with('payments', 'refunds')->findOrFail($data['contract_id']);
        $max = $data['type'] === 'deposit' ? $contract->depositHeld() : $contract->depositPaid() + $contract->paidAmount() - $contract->refundedAmount() - $contract->pendingRefundAmount();
        if ($data['amount'] > $max) {
            throw ValidationException::withMessages(['amount' => 'Số tiền hoàn vượt quá số khách đã nộp còn lại (' . money(max(0, $max)) . ').']);
        }
        $service->requestRefund($contract, $data['type'], $data['amount'], $data['reason']);

        return back()->with('success', 'Đã tạo yêu cầu hoàn tiền, chờ quản lý phê duyệt.');
    }

    public function approve(Request $request, Refund $refund)
    {
        abort_unless($refund->status === 'pending', 422, 'Yêu cầu đã được xử lý.');
        $data = $request->validate(['method' => 'required|in:cash,transfer,online']);
        $refund->update(['status' => 'approved', 'method' => $data['method'], 'approved_by' => auth()->id(), 'approved_at' => now()]);
        AuditService::log('refund.approve', $refund, "Duyệt hoàn {$refund->code}: " . money($refund->amount), ['status' => 'pending'], ['status' => 'approved']);
        NotificationService::toCustomer($refund->customer, 'Hoàn tiền thành công', money($refund->amount) . " – {$refund->contract->code}", route('account.payments'), 'success');

        return back()->with('success', 'Đã phê duyệt hoàn tiền ' . money($refund->amount) . '.');
    }

    public function reject(Request $request, Refund $refund)
    {
        abort_unless($refund->status === 'pending', 422, 'Yêu cầu đã được xử lý.');
        $data = $request->validate(['reject_reason' => 'required|string|max:255']);
        $refund->update(['status' => 'rejected', 'reject_reason' => $data['reject_reason'], 'approved_by' => auth()->id(), 'approved_at' => now()]);
        AuditService::log('refund.reject', $refund, "Từ chối hoàn {$refund->code}: {$data['reject_reason']}", ['status' => 'pending'], ['status' => 'rejected']);

        return back()->with('success', 'Đã từ chối yêu cầu hoàn tiền.');
    }
}

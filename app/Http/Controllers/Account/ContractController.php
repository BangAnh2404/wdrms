<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\Contract;
use App\Models\Payment;
use App\Models\Refund;
use App\Services\ContractService;
use Illuminate\Http\Request;

class ContractController extends Controller
{
    private function own(Request $request, Contract $contract): void
    {
        abort_unless($contract->customer_id === $request->user()->customer->id, 403);
    }

    public function index(Request $request)
    {
        $contracts = $request->user()->customer->contracts()->with('payments', 'refunds', 'returnRecord')->paginate(10);

        return view('account.contracts', compact('contracts'));
    }

    public function show(Request $request, Contract $contract)
    {
        $this->own($request, $contract);
        $contract->load('items.inventoryItem', 'payments', 'refunds', 'handovers', 'returnRecord.items');

        return view('account.contract-show', compact('contract'));
    }

    public function accept(Request $request, Contract $contract, ContractService $service)
    {
        $this->own($request, $contract);
        $request->validate(['agree' => 'accepted'], ['agree.accepted' => 'Vui lòng tích chọn đồng ý điều khoản.']);
        $service->customerAccept($contract);

        return back()->with('success', 'Cảm ơn! Bạn đã xác nhận đồng ý điều khoản hợp đồng.');
    }

    public function payments(Request $request)
    {
        $customer = $request->user()->customer;
        $payments = Payment::with('contract')->where('customer_id', $customer->id)->latest('paid_at')->paginate(15);
        $refunds = Refund::with('contract')->where('customer_id', $customer->id)->latest()->get();

        return view('account.payments', compact('payments', 'refunds'));
    }
}

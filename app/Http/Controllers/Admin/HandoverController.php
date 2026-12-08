<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Contract;
use App\Models\Handover;
use App\Services\ContractService;
use Illuminate\Http\Request;

/** FR-038 → FR-040, UC-005 */
class HandoverController extends Controller
{
    public function create(Contract $contract)
    {
        $contract->load('customer', 'items.inventoryItem', 'handovers', 'payments');
        if ($contract->status !== 'active') {
            return redirect()->route('admin.contracts.show', $contract)->with('error', 'Hợp đồng chưa có hiệu lực hoặc đã đóng – không thể giao đồ.');
        }

        return view('admin.handovers.create', compact('contract'));
    }

    public function store(Request $request, Contract $contract, ContractService $service)
    {
        $data = $request->validate([
            'handed_at' => 'required|date',
            'receiver_name' => 'required|string|max:100',
            'receiver_phone' => 'nullable|string|max:20',
            'condition_note' => 'required|string|max:2000',
            'accessories' => 'nullable|string|max:255',
            'customer_confirmed' => 'accepted',
            'images' => 'nullable|array|max:8',
            'images.*' => 'image|mimes:jpg,jpeg,png,webp|max:4096',
        ], ['customer_confirmed.accepted' => 'Khách hàng cần xác nhận đã nhận đủ tài sản (FR-039).'], [
            'receiver_name' => 'người nhận', 'condition_note' => 'tình trạng trước khi giao',
        ]);
        $handover = $service->handover($contract, $data, $request->file('images', []));

        return redirect()->route('admin.contracts.show', $contract)->with('success', "Đã ghi nhận giao đồ {$handover->code}. Tài sản chuyển sang Đang thuê.");
    }

    public function print(Handover $handover)
    {
        $handover->load('contract.customer', 'contract.items.inventoryItem', 'staff');

        return view('admin.handovers.print', compact('handover'));
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Contract;
use App\Models\ReturnRecord;
use App\Services\ContractService;
use Illuminate\Http\Request;

/** FR-041 → FR-045, UC-006 */
class ReturnController extends Controller
{
    public function __construct(private ContractService $service)
    {
    }

    public function index(Request $request)
    {
        $due = Contract::with('customer', 'items')->where('status', 'active')->whereHas('handovers')->whereDoesntHave('returnRecord')
            ->orderBy('end_date')->get();
        $records = ReturnRecord::with('contract.customer', 'staff')
            ->when($request->fee_status, fn ($q, $s) => $q->where('fee_status', $s))
            ->latest('returned_at')->paginate(15)->withQueryString();

        return view('admin.returns.index', compact('due', 'records'));
    }

    public function create(Contract $contract)
    {
        $contract->load('customer', 'items.inventoryItem', 'handovers');
        if ($contract->status !== 'active' || ! $contract->isHandedOver() || $contract->isReturned()) {
            return redirect()->route('admin.contracts.show', $contract)->with('error', 'Hợp đồng không ở trạng thái chờ nhận trả.');
        }

        return view('admin.returns.create', compact('contract'));
    }

    public function store(Request $request, Contract $contract)
    {
        $conditions = implode(',', array_keys(config('wdrms.conditions')));
        $data = $request->validate([
            'returned_at' => 'required|date',
            'returned_by' => 'required|string|max:100',
            'note' => 'nullable|string|max:2000',
            'items' => 'required|array',
            'items.*.condition' => "required|in:$conditions",
            'items.*.damage_type' => 'nullable|string|max:100',
            'items.*.note' => 'nullable|string|max:255',
            'items.*.fee' => 'nullable|integer|min:0',
            'images' => 'nullable|array|max:8',
            'images.*' => 'image|mimes:jpg,jpeg,png,webp|max:4096',
        ], [], ['returned_by' => 'người trả', 'returned_at' => 'thời gian trả']);

        // BR-014: khoản phí hư hỏng/thiếu/thất lạc phải có bằng chứng hình ảnh
        $hasDamage = collect($data['items'])->contains(fn ($i) => ! in_array($i['condition'], ['normal', 'dirty'], true) && (int) ($i['fee'] ?? 0) > 0);
        if ($hasDamage && ! $request->hasFile('images')) {
            return back()->withInput()->with('error', 'Có khoản phí hư hỏng – vui lòng tải lên hình ảnh bằng chứng (BR-014).');
        }

        $record = $this->service->recordReturn($contract, $data, $request->file('images', []));

        return redirect()->route('admin.returns.show', $record)->with('success', "Đã ghi nhận trả đồ {$record->code}.");
    }

    public function show(ReturnRecord $returnRecord)
    {
        $returnRecord->load('contract.customer', 'contract.items', 'items.inventoryItem.product', 'staff', 'approver');

        return view('admin.returns.show', ['record' => $returnRecord]);
    }

    public function approve(Request $request, ReturnRecord $returnRecord)
    {
        $data = $request->validate(['fees' => 'array', 'fees.*' => 'integer|min:0']);
        $this->service->approveFees($returnRecord, $data['fees'] ?? []);

        return back()->with('success', 'Đã phê duyệt phí hư hỏng. Có thể tiến hành thu tiền và quyết toán.');
    }
}

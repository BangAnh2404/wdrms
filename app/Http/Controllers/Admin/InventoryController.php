<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\InventoryItem;
use App\Models\InventoryReceipt;
use App\Models\Product;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** FR-020 → FR-025, UC-008 */
class InventoryController extends Controller
{
    public function index(Request $request)
    {
        $items = InventoryItem::with('product.category')
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('code', 'like', "%$s%")->orWhereHas('product', fn ($p) => $p->where('name', 'like', "%$s%"))))
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->when($request->product, fn ($q, $p) => $q->where('product_id', $p))
            ->orderBy('code')->paginate(20)->withQueryString();
        $counts = InventoryItem::selectRaw('status, count(*) c')->groupBy('status')->pluck('c', 'status');
        $products = Product::orderBy('name')->get(['id', 'name', 'code']);

        return view('admin.inventory.index', compact('items', 'counts', 'products'));
    }

    public function show(InventoryItem $item)
    {
        $item->load(['product', 'statusLogs.user', 'maintenanceTasks.assignee', 'bookingItems.booking.customer']);

        return view('admin.inventory.show', compact('item'));
    }

    /** Điều chỉnh trạng thái có lý do & nhật ký (FR-024). */
    public function updateStatus(Request $request, InventoryItem $item)
    {
        $data = $request->validate([
            'status' => 'required|in:' . implode(',', array_keys(config('wdrms.statuses.item'))),
            'reason' => 'required|string|max:255',
            'condition_note' => 'nullable|string|max:255',
        ], [], ['reason' => 'lý do']);

        // BR-015 / FR-054: không đưa về Sẵn sàng khi còn nhiệm vụ vệ sinh/sửa chữa chưa nghiệm thu.
        if ($data['status'] === 'available' && $item->maintenanceTasks()->whereIn('status', ['pending', 'in_progress'])->exists()) {
            return back()->with('error', 'Tài sản còn nhiệm vụ vệ sinh/sửa chữa chưa hoàn tất – hãy nghiệm thu ở màn hình Bảo trì.');
        }
        if ($item->status === 'rented' && $data['status'] !== 'lost') {
            return back()->with('error', 'Tài sản đang cho thuê – hãy xử lý qua nghiệp vụ trả đồ.');
        }

        $old = $item->status;
        $item->changeStatus($data['status'], $data['reason']);
        if (isset($data['condition_note'])) {
            $item->update(['condition_note' => $data['condition_note']]);
        }
        AuditService::log('inventory.status', $item, "Điều chỉnh {$item->code}: {$data['reason']}", ['status' => $old], ['status' => $data['status']]);

        return back()->with('success', "Đã cập nhật trạng thái {$item->code}.");
    }

    public function receipts()
    {
        $receipts = InventoryReceipt::with('product', 'user')->latest('received_at')->paginate(15);
        $products = Product::orderBy('name')->get(['id', 'name', 'code']);

        return view('admin.inventory.receipts', compact('receipts', 'products'));
    }

    /** Nhập kho – tự sinh đơn vị tài sản với mã định danh riêng (FR-023, BR-003). */
    public function storeReceipt(Request $request)
    {
        $data = $request->validate([
            'product_id' => 'required|exists:products,id',
            'received_at' => 'required|date|before_or_equal:today',
            'supplier' => 'nullable|string|max:150',
            'quantity' => 'required|integer|min:1|max:100',
            'unit_value' => 'nullable|integer|min:0',
            'note' => 'nullable|string|max:1000',
        ], [], ['product_id' => 'sản phẩm', 'quantity' => 'số lượng']);

        $receipt = DB::transaction(function () use ($data) {
            $receipt = InventoryReceipt::create(array_merge($data, ['code' => next_code('NK', InventoryReceipt::class), 'user_id' => auth()->id(), 'unit_value' => $data['unit_value'] ?? 0]));
            $product = Product::lockForUpdate()->find($data['product_id']);
            $last = InventoryItem::where('product_id', $product->id)->count();
            for ($i = 1; $i <= $data['quantity']; $i++) {
                $code = $product->code . '-' . str_pad((string) ($last + $i), 2, '0', STR_PAD_LEFT);
                while (InventoryItem::where('code', $code)->exists()) {
                    $code .= 'B';
                }
                $item = InventoryItem::create(['product_id' => $product->id, 'code' => $code, 'status' => 'available', 'acquired_at' => $data['received_at']]);
                $item->statusLogs()->create(['to_status' => 'available', 'reason' => "Nhập kho {$receipt->code}", 'user_id' => auth()->id()]);
            }

            return $receipt;
        });
        AuditService::log('inventory.receive', $receipt, "Nhập kho {$receipt->code}: {$receipt->quantity} chiếc");

        return back()->with('success', "Đã nhập kho {$receipt->quantity} đơn vị tài sản.");
    }
}

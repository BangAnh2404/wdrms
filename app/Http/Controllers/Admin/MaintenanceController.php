<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\InventoryItem;
use App\Models\MaintenanceTask;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

use App\Models\Booking;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Auth;

/** FR-052 → FR-055, UC-009 */
class MaintenanceController extends Controller
{
    public function index(Request $request)
    {
        $tasks = MaintenanceTask::with(['item.product', 'assignee'])
            ->when($request->status, fn ($q, $s) => $q->where('status', $s), fn ($q) => $q->orderByRaw("FIELD(status,'in_progress','pending','failed','completed')"))
            ->when($request->type, fn ($q, $t) => $q->where('type', $t))
            ->when($request->q, fn ($q, $s) => $q->whereHas('item', fn ($i) => $i->where('code', 'like', "%$s%")))
            ->latest()->paginate($this->perPage())->withQueryString();
        $counts = MaintenanceTask::selectRaw('status, count(*) c')->groupBy('status')->pluck('c', 'status');
$items = InventoryItem::with('product')
    ->whereIn('status', [
        'available',
        'returned',
        'cleaning',
        'repairing',
        'damaged'
    ])
    ->whereDoesntHave('maintenanceTasks', function ($q) {
        $q->whereIn('status', ['pending', 'in_progress']);
    })
    ->whereDoesntHave('bookingItems.booking', function ($q) {
        $q->whereIn('status', Booking::HOLDING)
          ->whereDoesntHave('contract.returnRecord');
    })
    ->orderBy('code')
    ->get();

        $staff = User::whereHas('role', fn ($q) => $q->whereIn('slug', ['inventory_staff', 'manager', 'staff']))->where('status', 'active')->orderBy('name')->get();

        return view('admin.maintenance.index', compact('tasks', 'counts', 'items', 'staff'));
    }

    
public function store(Request $request)
{
    $data = $request->validate([
        'inventory_item_id' => 'required|exists:inventory_items,id',
        'type' => 'required|in:cleaning,repair,maintenance',
        'description' => 'required|string|max:1000',
        'estimated_cost' => 'nullable|integer|min:0',
        'assigned_to' => 'nullable|exists:users,id',
        'start_date' => 'nullable|date',
    ], [], [
        'inventory_item_id' => 'tài sản',
        'description' => 'nội dung'
    ]);

    $task = DB::transaction(function () use ($data) {

        $item = InventoryItem::lockForUpdate()
            ->findOrFail($data['inventory_item_id']);

        $allowed = [
            'available',
            'returned',
            'cleaning',
            'repairing',
            'damaged'
        ];

        if (! in_array($item->status, $allowed, true)) {
            throw ValidationException::withMessages([
                'inventory_item_id' =>
                    'Tài sản ở trạng thái hiện tại không thể bảo trì.'
            ]);
        }

        $hasOpenTask = $item->maintenanceTasks()
            ->whereIn('status', ['pending', 'in_progress'])
            ->exists();

        if ($hasOpenTask) {
            throw ValidationException::withMessages([
                'inventory_item_id' =>
                    'Tài sản đang có nhiệm vụ bảo trì chưa hoàn thành.'
            ]);
        }

        $hasBooking = $item->bookingItems()
            ->whereHas('booking', function ($q) {
                $q->whereIn('status', Booking::HOLDING)
                  ->whereDoesntHave('contract.returnRecord');
            })
            ->exists();

        if ($hasBooking) {
            throw ValidationException::withMessages([
                'inventory_item_id' =>
                    'Tài sản đang có lịch đặt thuê chưa hoàn tất.'
            ]);
        }

        $task = MaintenanceTask::create(
            array_merge($data, [
                'code' => next_code('MT', MaintenanceTask::class),
                'status' => 'pending',
                'created_by' => Auth::id(),
                'estimated_cost' => $data['estimated_cost'] ?? 0
            ])
        );

        $target = $data['type'] === 'cleaning'
            ? 'cleaning'
            : 'repairing';

        $item->changeStatus(
            $target,
            "Tạo nhiệm vụ {$task->code}"
        );

        return $task;
    });

    AuditService::log(
        'maintenance.create',
        $task,
        "Tạo nhiệm vụ {$task->code} cho {$task->item->code}"
    );

    return back()->with(
        'success',
        "Đã tạo nhiệm vụ {$task->code}."
    );
}


    /** Cập nhật tiến độ / phân công. */
    public function update(Request $request, MaintenanceTask $task)
    {
        abort_unless($task->isOpen(), 422, 'Nhiệm vụ đã đóng.');
        $data = $request->validate([
            'assigned_to' => 'nullable|exists:users,id',
            'progress' => 'required|integer|min:0|max:100',
            'actual_cost' => 'nullable|integer|min:0',
            'description' => 'nullable|string|max:1000',
        ]);
        $original = $task->getAttributes();
        $task->update(array_merge($data, [
            'actual_cost' => $data['actual_cost'] ?? $task->actual_cost,
            'status' => $data['progress'] > 0 ? 'in_progress' : 'pending',
            'start_date' => $task->start_date ?? now(),
        ]));
        AuditService::changes('maintenance.update', $task, $original, "Cập nhật {$task->code}");

        return back()->with('success', 'Đã cập nhật tiến độ.');
    }

    /** Nghiệm thu: chỉ tài sản đạt yêu cầu mới về Available (FR-054, BR-015). */
    
public function complete(Request $request, MaintenanceTask $task)
{
    $data = $request->validate([
        'result' => 'required|in:passed,failed',
        'actual_cost' => 'nullable|integer|min:0',
        'result_note' => 'nullable|string|max:255',
    ]);

    DB::transaction(function () use ($task, $data) {

        $item = InventoryItem::lockForUpdate()
            ->findOrFail($task->inventory_item_id);

        $task = MaintenanceTask::lockForUpdate()
            ->findOrFail($task->id);

        if (! $task->isOpen()) {
            throw ValidationException::withMessages([
                'result' => 'Nhiệm vụ đã đóng.'
            ]);
        }

        if (! in_array($item->status, [
            'returned',
            'cleaning',
            'repairing',
            'damaged'
        ], true)) {
            throw ValidationException::withMessages([
                'result' =>
                    'Trạng thái tài sản không phù hợp để nghiệm thu.'
            ]);
        }

        $passed = $data['result'] === 'passed';

        $task->update([
            'status' => $passed ? 'completed' : 'failed',
            'progress' => 100,
            'completed_date' => now(),
            'actual_cost' =>
                $data['actual_cost'] ?? $task->actual_cost,
            'result_note' => $data['result_note'] ?? null,
            'inspected_by' => Auth::id(),
        ]);

        $stillOpen = $item->maintenanceTasks()
            ->whereIn('status', ['pending', 'in_progress'])
            ->exists();

        if ($passed && ! $stillOpen) {

            $hasReservation = $item->bookingItems()
                ->whereHas('booking', function ($q) {
                    $q->whereIn('status', [
                        'confirmed',
                        'contracted'
                    ])
                    ->whereDoesntHave('contract.returnRecord');
                })
                ->exists();

            $item->changeStatus(
                $hasReservation ? 'reserved' : 'available',
                "Nghiệm thu đạt {$task->code}"
            );

        } elseif (! $passed) {

            $item->changeStatus(
                'damaged',
                "Nghiệm thu không đạt {$task->code}"
            );
        }

        AuditService::log(
            'maintenance.complete',
            $task,
            "Nghiệm thu {$task->code}: "
                . ($passed ? 'Đạt' : 'Không đạt')
        );
    });

    return back()->with(
        'success',
        'Đã nghiệm thu nhiệm vụ.'
    );
}

}

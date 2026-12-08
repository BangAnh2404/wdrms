<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Contract;
use App\Models\Handover;
use App\Models\MaintenanceTask;
use App\Models\Refund;
use App\Models\ReturnRecord;
use App\Models\Setting;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Hợp đồng, giao nhận, trả đồ và quyết toán (FR-033 → FR-045, UC-004 → UC-007). */
class ContractService
{
    public function __construct(private BookingService $bookings)
    {
    }

    /** Sinh hợp đồng tự động từ booking đã xác nhận (FR-034). */
    public function generate(Booking $booking): Contract
    {
        if ($booking->status !== 'confirmed') {
            throw ValidationException::withMessages(['booking' => 'Chỉ booking đã xác nhận mới được sinh hợp đồng.']);
        }
        if ($booking->contract) {
            throw ValidationException::withMessages(['booking' => 'Booking này đã có hợp đồng.']);
        }

        return DB::transaction(function () use ($booking) {
            $customer = $booking->customer;
            $contract = Contract::create([
                'code' => next_code('HD', Contract::class),
                'booking_id' => $booking->id,
                'customer_id' => $customer->id,
                'start_date' => $booking->pickup_date,
                'end_date' => $booking->return_date,
                'rental_total' => $booking->total,
                'discount' => $booking->discount,
                'deposit' => $booking->deposit,
                'lessor_info' => [
                    'name' => Setting::get('store_name'), 'address' => Setting::get('store_address'),
                    'phone' => Setting::get('store_phone'), 'email' => Setting::get('store_email'),
                ],
                'customer_info' => [
                    'name' => $booking->contact_name ?: $customer->name, 'phone' => $booking->contact_phone ?: $customer->phone,
                    'email' => $customer->email, 'address' => $customer->address, 'code' => $customer->code,
                ],
                'terms' => Setting::get('contract_terms'),
                'late_policy' => Setting::get('late_policy'),
                'damage_policy' => Setting::get('damage_policy'),
                'status' => 'pending_confirmation',
                'created_by' => auth()->id(),
            ]);

            $defaultLate = (int) Setting::get('default_late_fee_per_day', 200000);
            foreach ($booking->items()->with('product')->get() as $line) {
                $contract->items()->create([
                    'product_id' => $line->product_id,
                    'inventory_item_id' => $line->inventory_item_id,
                    'product_name' => $line->product->name,
                    'unit_price' => $line->unit_price,
                    'days' => $line->days,
                    'deposit' => $line->deposit,
                    'late_fee_per_day' => $line->product->late_fee_per_day ?: $defaultLate,
                    'line_total' => $line->line_total,
                ]);
            }

            AuditService::log('contract.generate', $contract, "Sinh hợp đồng {$contract->code} từ {$booking->code}");
            NotificationService::toCustomer($customer, 'Hợp đồng thuê đã sẵn sàng',
                "Vui lòng xem và xác nhận điều khoản hợp đồng {$contract->code}.", route('account.contracts.show', $contract));

            return $contract;
        });
    }

    public function customerAccept(Contract $contract): void
    {
        if ($contract->status !== 'pending_confirmation') {
            throw ValidationException::withMessages(['contract' => 'Hợp đồng không ở trạng thái chờ xác nhận.']);
        }
        $contract->update(['customer_accepted_at' => now()]);
        AuditService::log('contract.customer_accept', $contract, "Khách hàng đồng ý điều khoản {$contract->code}");
        NotificationService::toPermission('contracts.confirm', 'Khách đã đồng ý hợp đồng', $contract->code, route('admin.contracts.show', $contract));
    }

    /** Kích hoạt hợp đồng (FR-035, UC-004). */
    public function confirm(Contract $contract, bool $customerAcceptedInStore = false): void
    {
        if ($contract->status !== 'pending_confirmation') {
            throw ValidationException::withMessages(['contract' => 'Hợp đồng không ở trạng thái chờ xác nhận.']);
        }
        if (! $contract->customer_accepted_at && ! $customerAcceptedInStore) {
            throw ValidationException::withMessages(['contract' => 'Khách hàng chưa xác nhận đồng ý điều khoản (UC-004 A3).']);
        }
        $contract->load('payments');
        if ($contract->depositPaid() < $contract->deposit) {
            throw ValidationException::withMessages(['contract' => 'Chưa thu đủ tiền cọc (' . money($contract->depositPaid()) . ' / ' . money($contract->deposit) . '). Hợp đồng giữ trạng thái chờ (UC-004 A2).']);
        }

        DB::transaction(function () use ($contract) {
            $contract->update([
                'status' => 'active', 'confirmed_by' => auth()->id(), 'confirmed_at' => now(),
                'customer_accepted_at' => $contract->customer_accepted_at ?? now(),
            ]);
            $contract->booking->update(['status' => 'contracted']);
            AuditService::log('contract.confirm', $contract, "Kích hoạt hợp đồng {$contract->code}", ['status' => 'pending_confirmation'], ['status' => 'active']);
            NotificationService::toCustomer($contract->customer, 'Hợp đồng đã có hiệu lực', $contract->code, route('account.contracts.show', $contract), 'success');
        });
    }

    public function cancel(Contract $contract, string $reason): void
    {
        if (! in_array($contract->status, ['draft', 'pending_confirmation', 'active'], true) || $contract->isHandedOver()) {
            throw ValidationException::withMessages(['contract' => 'Không thể hủy hợp đồng đã giao đồ hoặc đã kết thúc.']);
        }

        DB::transaction(function () use ($contract, $reason) {
            $contract->load('payments', 'refunds');
            $old = $contract->status;
            $contract->update(['status' => 'cancelled', 'cancel_reason' => $reason]);
            $contract->booking->update(['status' => 'cancelled', 'cancel_reason' => $reason, 'cancelled_by' => auth()->id(), 'cancelled_at' => now()]);
            $this->bookings->releaseItems($contract->booking);

            // Hoàn tiền theo chính sách hủy (FR-030, FR-049): % tiền cọc + toàn bộ tiền thuê đã trả.
            $percent = (int) Setting::get('cancel_refund_percent', 70);
            $refund = (int) round($contract->depositPaid() * $percent / 100) + $contract->paidAmount();
            if ($refund > 0) {
                $this->requestRefund($contract, 'cancel', $refund, "Hủy hợp đồng – hoàn {$percent}% cọc + tiền thuê đã trả. Lý do: {$reason}");
            }
            AuditService::log('contract.cancel', $contract, "Hủy hợp đồng {$contract->code}: {$reason}", ['status' => $old], ['status' => 'cancelled']);
        });
    }

    /** Ghi nhận giao trang phục (FR-038, FR-039, UC-005). */
    public function handover(Contract $contract, array $data, array $images = []): Handover
    {
        if ($contract->status !== 'active') {
            throw ValidationException::withMessages(['contract' => 'Chỉ hợp đồng đang hiệu lực mới được giao đồ (BR-019).']);
        }
        if ($contract->isHandedOver()) {
            throw ValidationException::withMessages(['contract' => 'Hợp đồng đã được giao đồ.']);
        }
        foreach ($contract->items()->with('inventoryItem')->get() as $line) {
            if (in_array($line->inventoryItem->status, ['rented', 'repairing', 'damaged', 'lost', 'retired', 'cleaning', 'returned'], true)) {
                throw ValidationException::withMessages(['contract' => "Tài sản {$line->inventoryItem->code} đang ở trạng thái \"" . status_label('item', $line->inventoryItem->status) . '" – chưa thể giao.']);
            }
        }

        return DB::transaction(function () use ($contract, $data, $images) {
            $handover = $contract->handovers()->create([
                'code' => next_code('GN', Handover::class),
                'handed_at' => $data['handed_at'] ?? now(),
                'staff_id' => auth()->id(),
                'receiver_name' => $data['receiver_name'],
                'receiver_phone' => $data['receiver_phone'] ?? null,
                'condition_note' => $data['condition_note'] ?? null,
                'accessories' => $data['accessories'] ?? null,
                'images' => $this->storeImages($images, 'handovers'),
                'customer_confirmed' => (bool) ($data['customer_confirmed'] ?? false),
            ]);
            foreach ($contract->items()->with('inventoryItem')->get() as $line) {
                $line->inventoryItem->changeStatus('rented', "Giao theo {$contract->code}");
            }
            AuditService::log('handover.create', $handover, "Giao đồ hợp đồng {$contract->code}");

            return $handover;
        });
    }

    /** Ghi nhận trả đồ, kiểm tra tình trạng, tính phí trễ & đề xuất phí hư hỏng (FR-041 → FR-044, UC-006). */
    public function recordReturn(Contract $contract, array $data, array $images = []): ReturnRecord
    {
        if ($contract->status !== 'active' || ! $contract->isHandedOver()) {
            throw ValidationException::withMessages(['contract' => 'Hợp đồng chưa giao đồ hoặc không còn hiệu lực.']);
        }
        if ($contract->isReturned()) {
            throw ValidationException::withMessages(['contract' => 'Hợp đồng đã được ghi nhận trả đồ.']);
        }

        return DB::transaction(function () use ($contract, $data, $images) {
            $returnedAt = Carbon::parse($data['returned_at'] ?? now());
            $lateDays = max(0, (int) $contract->end_date->copy()->startOfDay()->diffInDays($returnedAt->copy()->startOfDay(), false));
            $items = $contract->items()->with('inventoryItem')->get();
            $lateFee = $lateDays * (int) $items->sum('late_fee_per_day');

            $record = ReturnRecord::create([
                'code' => next_code('TR', ReturnRecord::class),
                'contract_id' => $contract->id,
                'returned_at' => $returnedAt,
                'staff_id' => auth()->id(),
                'returned_by' => $data['returned_by'],
                'late_days' => $lateDays,
                'late_fee' => $lateFee,
                'images' => $this->storeImages($images, 'returns'),
                'note' => $data['note'] ?? null,
            ]);

            $damage = 0;
            foreach ($items as $line) {
                $input = $data['items'][$line->inventory_item_id] ?? [];
                $condition = $input['condition'] ?? 'normal';
                $fee = in_array($condition, ['normal', 'dirty'], true) ? 0 : (int) ($input['fee'] ?? 0);
                $damage += $fee;
                $record->items()->create([
                    'inventory_item_id' => $line->inventory_item_id, 'condition' => $condition,
                    'damage_type' => $input['damage_type'] ?? null, 'note' => $input['note'] ?? null, 'proposed_fee' => $fee,
                ]);

                $asset = $line->inventoryItem;
                $asset->changeStatus('returned', "Nhận trả từ {$contract->code}");
                [$status, $task] = match ($condition) {
                    'minor_damage' => ['repairing', 'repair'],
                    'major_damage' => ['damaged', 'repair'],
                    'lost' => ['lost', null],
                    default => ['cleaning', 'cleaning'], // BR-015: không tự động về Available
                };
                $asset->changeStatus($status, 'Kiểm tra sau thuê: ' . config("wdrms.conditions.$condition"));
                if ($task) {
                    MaintenanceTask::create([
                        'code' => next_code('MT', MaintenanceTask::class),
                        'inventory_item_id' => $asset->id, 'return_record_id' => $record->id, 'type' => $task,
                        'description' => trim(config("wdrms.conditions.$condition") . '. ' . ($input['note'] ?? '')),
                        'status' => 'pending', 'start_date' => now(), 'created_by' => auth()->id(),
                    ]);
                }
            }

            $record->update(['damage_fee' => $damage, 'fee_status' => $damage > 0 ? 'pending' : 'none']);
            $contract->update(['late_fee' => $lateFee]);

            AuditService::log('return.create', $record, "Nhận trả {$contract->code}: trễ {$lateDays} ngày, phí trễ " . money($lateFee) . ', phí hư hỏng đề xuất ' . money($damage));
            NotificationService::toPermission('maintenance.manage', 'Tài sản cần vệ sinh / sửa chữa', "Từ hợp đồng {$contract->code}", route('admin.maintenance.index'), 'maintenance');
            if ($damage > 0) {
                NotificationService::toPermission('fees.approve', 'Phí hư hỏng chờ phê duyệt', "{$contract->code}: " . money($damage), route('admin.returns.show', $record), 'warning');
            }

            return $record;
        });
    }

    /** Quản lý phê duyệt phí hư hỏng (FR-044, BR-014). */
    public function approveFees(ReturnRecord $record, array $approved): void
    {
        if ($record->fee_status !== 'pending') {
            throw ValidationException::withMessages(['fee' => 'Không có khoản phí chờ duyệt.']);
        }
        DB::transaction(function () use ($record, $approved) {
            $total = 0;
            foreach ($record->items as $item) {
                $fee = max(0, (int) ($approved[$item->id] ?? $item->proposed_fee));
                $item->update(['approved_fee' => $fee]);
                $total += $fee;
            }
            $record->update(['damage_fee' => $total, 'fee_status' => 'approved', 'approved_by' => auth()->id(), 'approved_at' => now()]);
            $record->contract->update(['damage_fee' => $total]);
            AuditService::log('return.approve_fee', $record, 'Phê duyệt phí hư hỏng ' . money($total), null, ['damage_fee' => $total]);
        });
    }

    /**
     * Quyết toán & đóng hợp đồng (FR-045, SRS 6.1):
     * khấu trừ số còn nợ vào tiền cọc, tạo yêu cầu hoàn phần cọc còn lại.
     */
    public function settle(Contract $contract): void
    {
        $contract->load('payments', 'refunds', 'returnRecord');
        if ($contract->status !== 'active' || ! $contract->returnRecord) {
            throw ValidationException::withMessages(['contract' => 'Chỉ quyết toán hợp đồng đang hiệu lực và đã nhận trả đồ.']);
        }
        if ($contract->returnRecord->fee_status === 'pending') {
            throw ValidationException::withMessages(['contract' => 'Phí hư hỏng đang chờ quản lý phê duyệt.']);
        }

        DB::transaction(function () use ($contract) {
            $balance = $contract->balance();
            $held = $contract->depositHeld();
            $deduction = min($balance, $held);
            if ($balance - $deduction > 0) {
                throw ValidationException::withMessages(['contract' => 'Khách còn thiếu ' . money($balance - $deduction) . ' sau khi khấu trừ cọc. Vui lòng thu thêm trước khi quyết toán.']);
            }
            $contract->update([
                'deposit_deduction' => $contract->deposit_deduction + $deduction,
                'status' => 'completed', 'completed_at' => now(),
            ]);
            $contract->booking->update(['status' => 'completed']);
            $contract->refresh()->load('payments', 'refunds');

            if (($refund = $contract->depositHeld()) > 0) {
                $this->requestRefund($contract, 'deposit', $refund, 'Hoàn cọc sau quyết toán (cọc − khấu trừ ' . money($contract->deposit_deduction) . ')');
            }
            AuditService::log('contract.settle', $contract, "Quyết toán {$contract->code}: khấu trừ cọc " . money($deduction), ['status' => 'active'], ['status' => 'completed']);
            NotificationService::toCustomer($contract->customer, 'Hợp đồng đã hoàn tất', "{$contract->code} – cảm ơn quý khách!", route('account.contracts.show', $contract), 'success');
        });
    }

    public function requestRefund(Contract $contract, string $type, int $amount, string $reason): Refund
    {
        $refund = Refund::create([
            'code' => next_code('RF', Refund::class),
            'contract_id' => $contract->id, 'customer_id' => $contract->customer_id,
            'type' => $type, 'amount' => $amount, 'reason' => $reason, 'status' => 'pending',
            'requested_by' => auth()->id(),
        ]);
        AuditService::log('refund.request', $refund, "Yêu cầu hoàn " . money($amount) . " – {$contract->code}");
        NotificationService::toPermission('refunds.approve', 'Yêu cầu hoàn tiền chờ duyệt', "{$refund->code}: " . money($amount), route('admin.refunds.index'), 'warning');

        return $refund;
    }

    /** @param UploadedFile[] $files */
    private function storeImages(array $files, string $dir): array
    {
        return collect($files)->filter()->map(fn (UploadedFile $f) => $f->store($dir, 'public'))->values()->all();
    }
}

<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Customer;
use App\Models\InventoryItem;
use App\Models\Product;
use App\Models\Promotion;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

use Illuminate\Support\Facades\Auth;

/** Nghiệp vụ đặt thuê (FR-026 → FR-031, UC-003). */
class BookingService
{
    public function __construct(private AvailabilityService $availability, private PricingService $pricing)
    {
    }

    /**
     * @param  array<int,int>  $quantities  product_id => số lượng
     */
    public function create(Customer $customer, array $quantities, string $pickup, string $return, array $extra = []): Booking
    {
        if ($customer->isRestricted()) {
            throw ValidationException::withMessages(['customer_id' => 'Khách hàng đang bị hạn chế giao dịch: ' . $customer->restricted_reason]);
        }
        $this->assertRange($pickup, $return, $extra['allow_past'] ?? false);

        return DB::transaction(function () use ($customer, $quantities, $pickup, $return, $extra) {
            $p = Carbon::parse($pickup);
            $r = Carbon::parse($return);
            [$products, $allocated] = $this->allocate($quantities, $p, $r);
            $promotion = $this->promotion($extra['promo_code'] ?? null, $products, $p, $r);
            $quote = $this->pricing->quote($products, $p, $r, $promotion);

            $booking = Booking::create([
                'code' => next_code('BK', Booking::class),
                'customer_id' => $customer->id,
                'pickup_date' => $p, 'return_date' => $r, 'rental_days' => $quote['days'],
                'subtotal' => $quote['subtotal'], 'discount' => $quote['discount'], 'total' => $quote['total'],
                'deposit' => $quote['deposit'],
                'promotion_id' => $quote['discount'] > 0 ? $promotion?->id : null,
                'contact_name' => $extra['contact_name'] ?? $customer->name,
                'contact_phone' => $extra['contact_phone'] ?? $customer->phone,
                'note' => $extra['note'] ?? null,
                'source' => $extra['source'] ?? 'online',
                'status' => 'pending',
                'created_by' => Auth::id(),
            ]);
            $this->saveLines($booking, $quote['lines'], $allocated);

            if ($booking->promotion_id) {
                $promotion->increment('used_count');
            }

            AuditService::log('booking.create', $booking, "Tạo booking {$booking->code}", null, $booking->only(['customer_id', 'pickup_date', 'return_date', 'total', 'deposit']));
            NotificationService::toPermission('bookings.confirm', 'Booking mới cần xác nhận', "{$booking->code} – {$customer->name}", route('admin.bookings.show', $booking), 'booking');

            return $booking;
        });
    }

    /** Thay đổi booking – kiểm tra lại khả năng đáp ứng trước khi lưu (FR-031). */
    public function update(Booking $booking, array $quantities, string $pickup, string $return, array $extra = []): Booking
    {
        if (! $booking->canEdit()) {
            throw ValidationException::withMessages(['status' => 'Booking ở trạng thái hiện tại không thể chỉnh sửa.']);
        }
        $this->assertRange($pickup, $return, true);

        return DB::transaction(function () use ($booking, $quantities, $pickup, $return, $extra) {
            $old = $booking->only(['pickup_date', 'return_date', 'total', 'deposit']);
            $p = Carbon::parse($pickup);
            $r = Carbon::parse($return);
            [$products, $allocated] = $this->allocate($quantities, $p, $r, $booking->id);
            $quote = $this->pricing->quote($products, $p, $r, $booking->promotion);

            $wasConfirmed = $booking->status === 'confirmed';
            if ($wasConfirmed) {
                $this->releaseItems($booking);
            }
            $booking->items()->delete();
            $booking->update([
                'pickup_date' => $p, 'return_date' => $r, 'rental_days' => $quote['days'],
                'subtotal' => $quote['subtotal'], 'discount' => $quote['discount'], 'total' => $quote['total'],
                'deposit' => $quote['deposit'],
                'contact_name' => $extra['contact_name'] ?? $booking->contact_name,
                'contact_phone' => $extra['contact_phone'] ?? $booking->contact_phone,
                'note' => $extra['note'] ?? $booking->note,
            ]);
            $this->saveLines($booking, $quote['lines'], $allocated);
            if ($wasConfirmed) {
                foreach ($booking->items()->with('inventoryItem')->get() as $line) {
                    if ($line->inventoryItem?->status === 'available') {
                        $line->inventoryItem->changeStatus('reserved', "Giữ chỗ cho {$booking->code}");
                    }
                }
            }
            AuditService::log('booking.update', $booking, "Cập nhật booking {$booking->code}", $old, $booking->only(array_keys($old)));

            return $booking;
        });
    }

    public function confirm(Booking $booking): void
    {
        if ($booking->status !== 'pending') {
            throw ValidationException::withMessages(['status' => 'Chỉ booking đang chờ mới có thể xác nhận.']);
        }
        if ($booking->customer->isRestricted()) {
            throw ValidationException::withMessages(['status' => 'Khách hàng đang bị hạn chế giao dịch.']);
        }
        if ($booking->items()->whereNull('inventory_item_id')->exists()) {
            throw ValidationException::withMessages(['status' => 'Booking chưa được phân bổ đủ tài sản.']);
        }
        DB::transaction(function () use ($booking) {
            $booking->update(['status' => 'confirmed', 'confirmed_by' => Auth::id(), 'confirmed_at' => now()]);
            foreach ($booking->items()->with('inventoryItem')->get() as $line) {
                if ($line->inventoryItem->status === 'available') {
                    $line->inventoryItem->changeStatus('reserved', "Giữ chỗ cho {$booking->code}");
                }
            }
            AuditService::log('booking.confirm', $booking, "Xác nhận booking {$booking->code}", ['status' => 'pending'], ['status' => 'confirmed']);
            NotificationService::toCustomer($booking->customer, 'Booking đã được xác nhận',
                "Đơn {$booking->code} đã được xác nhận. Ngày nhận: " . $booking->pickup_date->format('d/m/Y'),
                route('account.bookings.show', $booking), 'success');
        });
    }

    public function cancel(Booking $booking, string $reason): void
    {
        if (! $booking->canCancel()) {
            throw ValidationException::withMessages(['status' => 'Booking không thể hủy ở trạng thái hiện tại. Nếu đã có hợp đồng, hãy hủy hợp đồng.']);
        }
        DB::transaction(function () use ($booking, $reason) {
            $old = $booking->status;
            $booking->update(['status' => 'cancelled', 'cancel_reason' => $reason, 'cancelled_by' => Auth::id(), 'cancelled_at' => now()]);
            $this->releaseItems($booking);
            if ($booking->promotion_id) {
                $booking->promotion()->where('used_count', '>', 0)->decrement('used_count');
            }
            AuditService::log('booking.cancel', $booking, "Hủy booking {$booking->code}: {$reason}", ['status' => $old], ['status' => 'cancelled']);
            NotificationService::toCustomer($booking->customer, 'Booking đã bị hủy', "Đơn {$booking->code}: {$reason}", route('account.bookings.show', $booking), 'warning');
        });
    }

    /** Giải phóng tài sản đang giữ chỗ (FR-030). */
    public function releaseItems(Booking $booking): void
    {
        foreach ($booking->items()->with('inventoryItem')->get() as $line) {
            if ($line->inventoryItem && $line->inventoryItem->status === 'reserved') {
                $line->inventoryItem->changeStatus('available', "Giải phóng từ {$booking->code}");
            }
        }
    }

    // ------------------------------------------------------------------

    private function assertRange(string $pickup, string $return, bool $allowPast): void
    {
        if ($error = $this->availability->validateRange($pickup, $return, $allowPast)) {
            throw ValidationException::withMessages(['pickup_date' => $error]);
        }
    }

    /** Khóa & phân bổ đơn vị tài sản cụ thể cho từng sản phẩm (chống đặt trùng – UC-003 A1). */
    
private function allocate(
    array $quantities,
    Carbon $p,
    Carbon $r,
    ?int $excludeBookingId = null
): array
{
    $quantities = array_filter(
        array_map('intval', $quantities),
        fn ($q) => $q > 0
    );

    if (! $quantities) {
        throw ValidationException::withMessages([
            'items' => 'Vui lòng chọn ít nhất một sản phẩm.'
        ]);
    }

    // Khóa theo thứ tự ID cố định để giảm nguy cơ deadlock.
    ksort($quantities, SORT_NUMERIC);

    $products = [];
    $allocated = [];

    foreach ($quantities as $productId => $qty) {

        $product = Product::lockForUpdate()
            ->findOrFail($productId);

        if ($product->status !== 'active') {
            throw ValidationException::withMessages([
                'items' =>
                    "Sản phẩm {$product->name} đã ngừng kinh doanh."
            ]);
        }

        // Khóa tài sản trước khi kiểm tra lịch thuê.
        InventoryItem::where('product_id', $product->id)
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        // Đọc dữ liệu lịch thuê hiện tại bằng locking read.
        $free = $this->availability->freeItems(
            $product,
            $p,
            $r,
            $excludeBookingId,
            true
        );

        if ($free->count() < $qty) {
            throw ValidationException::withMessages([
                'items' =>
                    "\"{$product->name}\" chỉ còn "
                    . $free->count()
                    . " chiếc trống trong khoảng thời gian này. "
                    . "Vui lòng chọn ngày khác hoặc mẫu khác."
            ]);
        }

        foreach ($free->take($qty) as $item) {
            $products[] = $product;
            $allocated[] = $item->id;
        }
    }

    return [$products, $allocated];
}


    private function saveLines(Booking $booking, array $lines, array $allocated): void
    {
        foreach ($lines as $i => $line) {
            $booking->items()->create([
                'product_id' => $line['product']->id,
                'inventory_item_id' => $allocated[$i] ?? null,
                'unit_price' => $line['unit_price'], 'days' => $line['days'],
                'deposit' => $line['deposit'], 'line_total' => $line['line_total'],
            ]);
        }
    }

    private function promotion(?string $code, array $products, Carbon $p, Carbon $r): ?Promotion
    {
        if (! $code) {
            return null;
        }
        $promotion = Promotion::where('code', strtoupper(trim($code)))->first();
        $subtotal = $this->pricing->quote($products, $p, $r)['subtotal'];
        if ($error = $this->pricing->validatePromotion($promotion, $subtotal)) {
            throw ValidationException::withMessages(['promo_code' => $error]);
        }

        return $promotion;
    }
}

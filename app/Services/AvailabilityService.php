<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\BookingItem;
use App\Models\InventoryItem;
use App\Models\Product;
use App\Models\Setting;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Kiểm tra khả năng cho thuê (FR-022, FR-028, BR-005, BR-006).
 * Một đơn vị tài sản bị coi là bận nếu có booking còn hiệu lực trùng khoảng
 * [ngày nhận − buffer, ngày trả + buffer], trong đó buffer = thời gian vệ sinh/chuẩn bị.
 */
class AvailabilityService
{
    public function buffer(): int
    {
        return (int) Setting::get('cleaning_buffer_days', 1);
    }

    /** Id các đơn vị tài sản đang bị giữ trong khoảng thời gian. */
    
public function busyItemIds(
    Carbon $pickup,
    Carbon $return,
    ?int $excludeBookingId = null,
    bool $lock = false,
    ?int $productId = null
): array
{
    $buffer = $this->buffer();

    $query = BookingItem::query()
        ->join(
            'bookings',
            'bookings.id',
            '=',
            'booking_items.booking_id'
        )
        ->whereNotNull('booking_items.inventory_item_id')
        ->whereIn('bookings.status', Booking::HOLDING)
        ->where(
            'bookings.pickup_date',
            '<=',
            $return->copy()->addDays($buffer)->toDateString()
        )
        ->where(
            'bookings.return_date',
            '>=',
            $pickup->copy()->subDays($buffer)->toDateString()
        )
        ->when(
            $excludeBookingId,
            fn ($q) => $q->where(
                'bookings.id',
                '!=',
                $excludeBookingId
            )
        )
        ->when(
            $productId,
            fn ($q) => $q->where(
                'booking_items.product_id',
                $productId
            )
        );

    if ($lock) {
        $query->lockForUpdate();
    }

    return $query
        ->pluck('booking_items.inventory_item_id')
        ->unique()
        ->all();
}


    /** Danh sách đơn vị tài sản rảnh cho 1 sản phẩm. */
    public function freeItems(Product $product, Carbon $pickup, Carbon $return, ?int $excludeBookingId = null, bool $lock = false): Collection
    {
        $busy = $this->busyItemIds(
    $pickup,
    $return,
    $excludeBookingId,
    $lock,
    $product->id
);
        $soon = $pickup->lte(now()->startOfDay()->addDays($this->buffer()));

        $query = InventoryItem::where('product_id', $product->id)
            ->whereNotIn('status', InventoryItem::UNRENTABLE)
            ->whereNotIn('id', $busy)
            // Nếu ngày nhận quá gần, chỉ dùng tài sản đang thực sự sẵn sàng.
            ->when($soon, fn ($q) => $q->whereIn('status', ['available', 'reserved']))
            ->orderBy('code');

        if ($lock) {
            $query->lockForUpdate();
        }

        return $query->get();
    }

    public function availableCount(Product $product, Carbon $pickup, Carbon $return, ?int $excludeBookingId = null): int
    {
        if ($product->status !== 'active') {
            return 0;
        }

        return $this->freeItems($product, $pickup, $return, $excludeBookingId)->count();
    }

    /** Validate khoảng ngày (BR-004). Trả về thông báo lỗi hoặc null. */
    public function validateRange(?string $pickup, ?string $return, bool $allowPast = false): ?string
    {
        if (! $pickup || ! $return) {
            return 'Vui lòng chọn ngày nhận và ngày trả.';
        }
        try {
            $p = Carbon::parse($pickup)->startOfDay();
            $r = Carbon::parse($return)->startOfDay();
        } catch (\Throwable) {
            return 'Ngày không hợp lệ.';
        }
        if ($r->lte($p)) {
            return 'Ngày trả phải sau ngày nhận.';
        }
        if (! $allowPast && $p->lt(now()->startOfDay())) {
            return 'Ngày nhận không được ở quá khứ.';
        }
        $max = (int) Setting::get('max_rental_days', 14);
        if ($p->diffInDays($r) > $max) {
            return "Thời gian thuê tối đa {$max} ngày.";
        }

        return null;
    }
}

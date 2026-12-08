<?php

namespace App\Services;

use App\Models\PriceRule;
use App\Models\Product;
use App\Models\Promotion;
use Illuminate\Support\Carbon;

/**
 * Tính giá thuê (FR-056 → FR-058, SRS 6.1).
 * Tổng tiền thuê = Σ (đơn giá/ngày × số ngày); đơn giá có thể điều chỉnh theo mùa cưới / ngày đặc biệt.
 * Làm tròn đơn giá đến 1.000 ₫.
 */
class PricingService
{
    public function days(Carbon $pickup, Carbon $return): int
    {
        return max(1, (int) $pickup->copy()->startOfDay()->diffInDays($return->copy()->startOfDay()));
    }

    public function matchingRule(Product $product, Carbon $pickup, int $days): ?PriceRule
    {
        return PriceRule::where('is_active', true)
            ->whereDate('start_date', '<=', $pickup)->whereDate('end_date', '>=', $pickup)
            ->where('min_days', '<=', $days)
            ->where(function ($q) use ($product) {
                $q->where('product_id', $product->id)
                    ->orWhere(fn ($qq) => $qq->whereNull('product_id')->where('category_id', $product->category_id))
                    ->orWhere(fn ($qq) => $qq->whereNull('product_id')->whereNull('category_id'));
            })
            // ưu tiên quy tắc cụ thể nhất
            ->orderByRaw('product_id IS NULL, category_id IS NULL')
            ->first();
    }

    public function unitPrice(Product $product, Carbon $pickup, int $days): int
    {
        $price = $product->rental_price;
        if ($rule = $this->matchingRule($product, $pickup, $days)) {
            $price = $price * (100 + $rule->adjust_percent) / 100;
        }

        return (int) (round($price / 1000) * 1000);
    }

    /**
     * @param  array<int, Product>  $products  (mỗi phần tử = 1 đơn vị thuê)
     */
    public function quote(array $products, Carbon $pickup, Carbon $return, ?Promotion $promotion = null): array
    {
        $days = $this->days($pickup, $return);
        $lines = [];
        $subtotal = 0;
        $deposit = 0;
        foreach ($products as $product) {
            $unit = $this->unitPrice($product, $pickup, $days);
            $line = $unit * $days;
            $lines[] = ['product' => $product, 'unit_price' => $unit, 'days' => $days, 'line_total' => $line, 'deposit' => $product->deposit_amount];
            $subtotal += $line;
            $deposit += $product->deposit_amount;
        }

        $discount = $promotion ? $this->discount($promotion, $lines, $subtotal) : 0;

        return [
            'days' => $days, 'lines' => $lines, 'subtotal' => $subtotal, 'discount' => $discount,
            'total' => max(0, $subtotal - $discount), 'deposit' => $deposit,
        ];
    }

    /** Trả về lỗi nếu mã không hợp lệ, null nếu hợp lệ. */
    public function validatePromotion(?Promotion $promotion, int $subtotal): ?string
    {
        if (! $promotion || ! $promotion->is_active) {
            return 'Mã khuyến mãi không tồn tại hoặc đã ngưng.';
        }
        $today = now()->startOfDay();
        if (($promotion->starts_at && $promotion->starts_at->gt($today)) || ($promotion->ends_at && $promotion->ends_at->lt($today))) {
            return 'Mã khuyến mãi chưa đến hoặc đã hết thời gian hiệu lực.';
        }
        if ($promotion->usage_limit !== null && $promotion->used_count >= $promotion->usage_limit) {
            return 'Mã khuyến mãi đã hết lượt sử dụng.';
        }
        if ($subtotal < $promotion->min_order) {
            return 'Đơn tối thiểu để áp dụng mã là ' . money($promotion->min_order) . '.';
        }

        return null;
    }

    private function discount(Promotion $promotion, array $lines, int $subtotal): int
    {
        if ($this->validatePromotion($promotion, $subtotal)) {
            return 0;
        }
        $base = $promotion->category_id
            ? array_sum(array_map(fn ($l) => $l['product']->category_id == $promotion->category_id ? $l['line_total'] : 0, $lines))
            : $subtotal;

        $discount = $promotion->type === 'percent' ? (int) round($base * $promotion->value / 100) : $promotion->value;
        if ($promotion->max_discount) {
            $discount = min($discount, $promotion->max_discount);
        }

        return (int) min($discount, $base);
    }
}

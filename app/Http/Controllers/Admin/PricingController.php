<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\PriceRule;
use App\Models\Product;
use App\Services\AuditService;
use Illuminate\Http\Request;

/** Bảng giá theo sản phẩm, nhóm, thời gian thuê, mùa cưới, ngày đặc biệt (FR-056). */
class PricingController extends Controller
{
    public function index(Request $request)
    {
        $rules = PriceRule::with('category', 'product')->orderByDesc('start_date')->get();
        $categories = Category::orderBy('name')->get();
        $products = Product::with('category')->when($request->category, fn ($q, $c) => $q->where('category_id', $c))->orderBy('name')->get();

        return view('admin.pricing.index', compact('rules', 'categories', 'products'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'category_id' => 'nullable|exists:categories,id',
            'product_id' => 'nullable|exists:products,id',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'adjust_percent' => 'required|integer|min:-90|max:300',
            'min_days' => 'nullable|integer|min:1|max:30',
        ]);
        $rule = PriceRule::create(array_merge($data, ['min_days' => $data['min_days'] ?? 1, 'is_active' => true]));
        AuditService::log('pricing.rule_create', $rule, "Tạo quy tắc giá {$rule->name} ({$rule->adjust_percent}%)", null, $data);

        return back()->with('success', 'Đã thêm quy tắc giá.');
    }

    public function destroy(PriceRule $rule)
    {
        AuditService::log('pricing.rule_delete', $rule, "Xóa quy tắc giá {$rule->name}", $rule->toArray());
        $rule->delete();

        return back()->with('success', 'Đã xóa quy tắc giá. Các booking đã xác nhận giữ nguyên giá cũ (BR-008).');
    }

    /** Cập nhật nhanh giá thuê / cọc / phí trễ. Không ảnh hưởng hợp đồng đã xác nhận (BR-009). */
    public function updatePrices(Request $request)
    {
        $data = $request->validate([
            'prices' => 'required|array',
            'prices.*.rental_price' => 'required|integer|min:0',
            'prices.*.deposit_amount' => 'required|integer|min:0',
            'prices.*.late_fee_per_day' => 'required|integer|min:0',
        ]);
        $changed = 0;
        foreach ($data['prices'] as $id => $values) {
            $product = Product::find($id);
            if (! $product) {
                continue;
            }
            $original = $product->getAttributes();
            $product->update($values);
            if ($product->wasChanged()) {
                $changed++;
                AuditService::changes('pricing.product', $product, $original, "Đổi giá {$product->code}");
            }
        }

        return back()->with('success', "Đã cập nhật giá cho {$changed} sản phẩm.");
    }
}

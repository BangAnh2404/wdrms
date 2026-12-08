<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Promotion;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** FR-057 */
class PromotionController extends Controller
{
    public function index()
    {
        return view('admin.promotions.index', [
            'promotions' => Promotion::with('category')->latest()->paginate(15),
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $promotion = Promotion::create($this->validated($request));
        AuditService::log('promotion.create', $promotion, "Tạo khuyến mãi {$promotion->code}");

        return back()->with('success', 'Đã tạo khuyến mãi.');
    }

    public function update(Request $request, Promotion $promotion)
    {
        $original = $promotion->getAttributes();
        $promotion->update($this->validated($request, $promotion));
        AuditService::changes('promotion.update', $promotion, $original);

        return back()->with('success', 'Đã cập nhật khuyến mãi.');
    }

    public function destroy(Promotion $promotion)
    {
        if ($promotion->used_count > 0) {
            $promotion->update(['is_active' => false]);

            return back()->with('success', 'Mã đã được sử dụng nên chỉ được ngưng hoạt động (giữ lịch sử).');
        }
        AuditService::log('promotion.delete', $promotion, "Xóa khuyến mãi {$promotion->code}", $promotion->toArray());
        $promotion->delete();

        return back()->with('success', 'Đã xóa khuyến mãi.');
    }

    private function validated(Request $request, ?Promotion $promotion = null): array
    {
        $data = $request->validate([
            'code' => ['required', 'alpha_dash', 'max:30', Rule::unique('promotions')->ignore($promotion?->id)],
            'name' => 'required|string|max:150',
            'type' => 'required|in:percent,fixed',
            'value' => 'required|integer|min:1',
            'max_discount' => 'nullable|integer|min:0',
            'min_order' => 'nullable|integer|min:0',
            'usage_limit' => 'nullable|integer|min:1',
            'category_id' => 'nullable|exists:categories,id',
            'starts_at' => 'nullable|date',
            'ends_at' => 'nullable|date|after_or_equal:starts_at',
        ]);
        if ($data['type'] === 'percent' && $data['value'] > 100) {
            throw \Illuminate\Validation\ValidationException::withMessages(['value' => 'Phần trăm giảm không vượt quá 100%.']);
        }
        $data['code'] = strtoupper($data['code']);
        $data['min_order'] = $data['min_order'] ?? 0;
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}

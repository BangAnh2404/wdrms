<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Services\AvailabilityService;
use App\Services\PricingService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class SiteController extends Controller
{
    public function __construct(private AvailabilityService $availability, private PricingService $pricing)
    {
    }

    public function home()
    {
        $categories = Category::whereNull('parent_id')->where('is_active', true)->withCount(['products' => fn ($q) => $q->active()])->orderBy('sort_order')->get();
        $featured = Product::active()->with('category')->where('is_featured', true)->latest()->take(8)->get();
        $newest = Product::active()->with('category')->latest()->take(4)->get();

        return view('site.home', compact('categories', 'featured', 'newest'));
    }

    /** Tìm kiếm & lọc sản phẩm, có thể lọc theo ngày thuê (FR-018, FR-026, UC-002). */
    public function catalog(Request $request)
    {
        $categories = Category::whereNull('parent_id')->where('is_active', true)->with('children')->orderBy('sort_order')->get();
        $query = Product::active()->with(['category', 'items']);

        if ($q = trim((string) $request->q)) {
            $query->where(fn ($w) => $w->where('name', 'like', "%$q%")->orWhere('code', 'like', "%$q%")->orWhere('color', 'like', "%$q%"));
        }
        if ($request->filled('category') && ($cat = Category::where('slug', $request->category)->first())) {
            $query->whereIn('category_id', $cat->familyIds());
        }
        if ($request->filled('size')) {
            $query->where('size', $request->size);
        }
        if ($request->filled('color')) {
            $query->where('color', 'like', '%' . $request->color . '%');
        }
        if ($request->filled('min')) {
            $query->where('rental_price', '>=', (int) $request->min);
        }
        if ($request->filled('max')) {
            $query->where('rental_price', '<=', (int) $request->max);
        }
        match ($request->sort) {
            'price_asc' => $query->orderBy('rental_price'),
            'price_desc' => $query->orderByDesc('rental_price'),
            default => $query->orderByDesc('is_featured')->latest(),
        };

        $dateError = null;
        $availableIds = null;
        if ($request->filled('pickup') || $request->filled('return')) {
            $dateError = $this->availability->validateRange($request->pickup, $request->return);
            if (! $dateError) {
                $p = Carbon::parse($request->pickup);
                $r = Carbon::parse($request->return);
                $availableIds = (clone $query)->get()->filter(fn ($prod) => $this->availability->availableCount($prod, $p, $r) > 0)->pluck('id')->all();
                $query->whereIn('id', $availableIds ?: [0]);
            }
        }

        $products = $query->paginate(12)->withQueryString();
        $sizes = Product::active()->whereNotNull('size')->distinct()->orderBy('size')->pluck('size');

        return view('site.catalog', compact('products', 'categories', 'sizes', 'dateError', 'availableIds'));
    }

    public function product(Product $product)
    {
        abort_if($product->status !== 'active', 404);
        $product->load(['category', 'images', 'items']);
        $related = Product::active()->where('category_id', $product->category_id)->where('id', '!=', $product->id)->take(4)->get();

        return view('site.product', compact('product', 'related'));
    }

    /** API kiểm tra lịch trống + báo giá cho 1 sản phẩm. */
    public function availability(Request $request, Product $product)
    {
        if ($error = $this->availability->validateRange($request->pickup, $request->return)) {
            return response()->json(['ok' => false, 'message' => $error], 422);
        }
        $p = Carbon::parse($request->pickup);
        $r = Carbon::parse($request->return);
        $count = $this->availability->availableCount($product, $p, $r);
        $quote = $this->pricing->quote([$product], $p, $r);

        return response()->json([
            'ok' => true,
            'available' => $count,
            'days' => $quote['days'],
            'unit_price' => money($quote['lines'][0]['unit_price']),
            'total' => money($quote['total']),
            'deposit' => money($quote['deposit']),
            'message' => $count > 0
                ? "Còn {$count} chiếc trống trong thời gian này."
                : 'Rất tiếc, mẫu này đã kín lịch. Hãy thử ngày khác hoặc mẫu tương tự.',
        ]);
    }
}

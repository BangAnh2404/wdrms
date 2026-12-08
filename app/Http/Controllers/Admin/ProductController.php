<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\InventoryItem;
use App\Models\Product;
use App\Models\ProductImage;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** FR-015 → FR-019 */
class ProductController extends Controller
{
    public function index(Request $request)
    {
        $products = Product::with('category')->withCount([
            'items',
            'items as available_count' => fn ($q) => $q->where('status', 'available'),
            'bookingItems',
        ])
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('name', 'like', "%$s%")->orWhere('code', 'like', "%$s%")->orWhere('sku', 'like', "%$s%")))
            ->when($request->category, fn ($q, $c) => $q->where('category_id', $c))
            ->when($request->size, fn ($q, $s) => $q->where('size', $s))
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->when($request->min, fn ($q, $v) => $q->where('rental_price', '>=', (int) $v))
            ->when($request->max, fn ($q, $v) => $q->where('rental_price', '<=', (int) $v))
            ->latest()->paginate($this->perPage())->withQueryString();
        $categories = Category::orderBy('name')->get();
        $sizes = Product::whereNotNull('size')->distinct()->orderBy('size')->pluck('size');

        return view('admin.products.index', compact('products', 'categories', 'sizes'));
    }

    public function create()
    {
        return view('admin.products.form', ['product' => new Product(['status' => 'active']), 'categories' => Category::orderBy('name')->get()]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $product = DB::transaction(function () use ($request, $data) {
            $product = Product::create($data + ['slug' => $this->slug($data['name'])]);
            $this->storeImages($request, $product);
            // Tạo sẵn các đơn vị tài sản vật lý (FR-020)
            for ($i = 1; $i <= (int) $request->input('initial_units', 0); $i++) {
                InventoryItem::create(['product_id' => $product->id, 'code' => $product->code . '-' . str_pad((string) $i, 2, '0', STR_PAD_LEFT), 'status' => 'available', 'acquired_at' => now()]);
            }

            return $product;
        });
        AuditService::log('product.create', $product, "Tạo sản phẩm {$product->code}", null, $data);

        return redirect()->route('admin.products.show', $product)->with('success', 'Đã tạo sản phẩm.');
    }

    public function show(Product $product)
    {
        $product->load(['category', 'images', 'items' => fn ($q) => $q->orderBy('code')]);
        $stats = [
            'rentals' => $product->bookingItems()->whereHas('booking', fn ($q) => $q->whereIn('status', ['contracted', 'completed']))->count(),
            'revenue' => (int) $product->bookingItems()->whereHas('booking', fn ($q) => $q->whereIn('status', ['contracted', 'completed']))->sum('line_total'),
        ];

        return view('admin.products.show', compact('product', 'stats'));
    }

    public function edit(Product $product)
    {
        $product->load('images');

        return view('admin.products.form', ['product' => $product, 'categories' => Category::orderBy('name')->get()]);
    }

    /** Cập nhật chỉ ảnh hưởng dữ liệu hiện tại; hợp đồng cũ lưu giá riêng (FR-017, BR-009). */
    public function update(Request $request, Product $product)
    {
        $data = $this->validated($request, $product);
        $original = $product->getAttributes();
        $product->update($data);
        $this->storeImages($request, $product);
        AuditService::changes('product.update', $product, $original, "Cập nhật sản phẩm {$product->code}");

        return redirect()->route('admin.products.show', $product)->with('success', 'Đã cập nhật sản phẩm.');
    }

    /** Ngừng / mở lại kinh doanh (FR-019) – không xóa để giữ lịch sử. */
public function toggleStatus(Product $product)
{
    $old = $product->status;

    $new = $old === 'active'
        ? 'discontinued' : 'active';

    $product->update(['status' => $new]);

    AuditService::log(
        'product.status',
        $product,
        "Đổi trạng thái {$product->code}",
        ['status' => $old],
        ['status' => $new]
    );

    return back()->with('success', $new === 'active'
        ? 'Đã mở lại kinh doanh sản phẩm.'
        : 'Đã ngừng kinh doanh sản phẩm.');
}



    public function primaryImage(ProductImage $image)
    {
        $image->product->images()->update(['is_primary' => false]);
        $image->update(['is_primary' => true]);
        $image->product->update(['image' => $image->path]);

        return back()->with('success', 'Đã chọn ảnh đại diện.');
    }

    public function destroyImage(ProductImage $image)
    {
        $product = $image->product;
        if (! str_starts_with($image->path, 'images/')) {
            Storage::disk('public')->delete($image->path);
        }
        $image->delete();
        if ($product->image === $image->path) {
            $next = $product->images()->first();
            $next?->update(['is_primary' => true]);
            $product->update(['image' => $next?->path]);
        }
        AuditService::log('product.image_delete', $product, 'Xóa ảnh sản phẩm');

        return back()->with('success', 'Đã xóa ảnh.');
    }

    private function storeImages(Request $request, Product $product): void
    {
        foreach ($request->file('images', []) as $file) {
            $path = $file->store('products', 'public');
            $isPrimary = ! $product->image;
            $product->images()->create(['path' => $path, 'is_primary' => $isPrimary]);
            if ($isPrimary) {
                $product->update(['image' => $path]);
            }
        }
    }

    private function validated(Request $request, ?Product $product = null): array
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:30', Rule::unique('products')->ignore($product?->id)],
            'sku' => ['required', 'string', 'max:50', Rule::unique('products')->ignore($product?->id)],
            'name' => 'required|string|max:150',
            'category_id' => 'required|exists:categories,id',
            'description' => 'nullable|string|max:5000',
            'brand' => 'nullable|string|max:100',
            'size' => 'nullable|string|max:30',
            'color' => 'nullable|string|max:50',
            'material' => 'nullable|string|max:100',
            'rental_price' => 'required|integer|min:0|max:1000000000',
            'deposit_amount' => 'required|integer|min:0|max:1000000000',
            'asset_value' => 'nullable|integer|min:0|max:10000000000',
            'late_fee_per_day' => 'nullable|integer|min:0|max:100000000',
            'status' => 'required|in:active,discontinued',
            'images' => 'nullable|array|max:10',
            'images.*' => 'image|mimes:jpg,jpeg,png,webp|max:4096',
            'initial_units' => 'nullable|integer|min:0|max:50',
        ], [], ['code' => 'mã sản phẩm', 'name' => 'tên sản phẩm', 'rental_price' => 'giá thuê', 'deposit_amount' => 'tiền cọc']);
        unset($data['images'], $data['initial_units']);
        $data['code'] = strtoupper($data['code']);
        $data['is_featured'] = $request->boolean('is_featured');
        $data['asset_value'] = $data['asset_value'] ?? 0;
        $data['late_fee_per_day'] = $data['late_fee_per_day'] ?? 0;

        return $data;
    }

    private function slug(string $name): string
    {
        $base = Str::slug($name) ?: 'san-pham';
        $slug = $base;
        $i = 1;
        while (Product::where('slug', $slug)->exists()) {
            $slug = $base . '-' . ++$i;
        }

        return $slug;
    }
}

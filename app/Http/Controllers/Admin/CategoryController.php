<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** FR-014 */
class CategoryController extends Controller
{
    public function index()
    {
        $categories = Category::with('parent')->withCount('products')->orderByRaw('COALESCE(parent_id, id), parent_id IS NOT NULL, sort_order')->get();
        $parents = Category::whereNull('parent_id')->orderBy('sort_order')->get();

        return view('admin.categories.index', compact('categories', 'parents'));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $category = Category::create($data + ['slug' => $this->slug($data['name'])]);
        AuditService::log('category.create', $category, "Tạo danh mục {$category->name}");

        return back()->with('success', 'Đã thêm danh mục.');
    }

    public function update(Request $request, Category $category)
    {
        $data = $this->validated($request, $category);
        if (($data['parent_id'] ?? null) == $category->id) {
            return back()->with('error', 'Danh mục không thể là cha của chính nó.');
        }
        $original = $category->getAttributes();
        $category->update($data);
        AuditService::changes('category.update', $category, $original);

        return back()->with('success', 'Đã cập nhật danh mục.');
    }

    public function destroy(Category $category)
    {
        if ($category->products()->exists() || $category->children()->exists()) {
            return back()->with('error', 'Không thể xóa danh mục đang có sản phẩm hoặc danh mục con. Hãy ẩn danh mục thay vì xóa.');
        }
        AuditService::log('category.delete', $category, "Xóa danh mục {$category->name}", $category->toArray());
        $category->delete();

        return back()->with('success', 'Đã xóa danh mục.');
    }

    private function validated(Request $request, ?Category $category = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('categories')->ignore($category?->id)],
            'parent_id' => 'nullable|exists:categories,id',
            'description' => 'nullable|string|max:255',
            'icon' => 'nullable|string|max:50',
            'sort_order' => 'nullable|integer|min:0',
        ]);
        $data['is_active'] = $request->boolean('is_active');
        $data['sort_order'] = $data['sort_order'] ?? 0;

        return $data;
    }

    private function slug(string $name): string
    {
        $slug = Str::slug($name) ?: 'danh-muc';
        $i = 1;
        $base = $slug;
        while (Category::where('slug', $slug)->exists()) {
            $slug = $base . '-' . ++$i;
        }

        return $slug;
    }
}

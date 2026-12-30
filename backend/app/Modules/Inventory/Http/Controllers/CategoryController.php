<?php

namespace App\Modules\Inventory\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Inventory\Http\Requests\StoreCategoryRequest;
use App\Modules\Inventory\Http\Requests\UpdateCategoryRequest;
use App\Modules\Inventory\Http\Resources\CategoryResource;
use App\Modules\Inventory\Models\Category;
use App\Shared\Support\ApiResponse;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class CategoryController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $searchInput = $request->query('search', '');
        $search = is_string($searchInput) ? trim($searchInput) : '';

        $categories = Category::query()
            ->withCount('items')
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where('nama_kategori', 'like', '%'.$search.'%');
            })
            ->orderBy('nama_kategori')
            ->orderBy('id_kategori')
            ->get();

        return ApiResponse::success(
            CategoryResource::collection($categories),
            'Daftar kategori berhasil diambil.',
            ['total' => $categories->count()],
        );
    }

    public function store(StoreCategoryRequest $request): JsonResponse
    {
        $category = Category::query()->create([
            'nama_kategori' => trim((string) $request->validated('nama_kategori')),
        ]);
        $category->loadCount('items');

        return ApiResponse::success(
            new CategoryResource($category),
            'Kategori berhasil ditambahkan.',
            null,
            201,
        );
    }

    public function update(UpdateCategoryRequest $request, Category $category): JsonResponse
    {
        $category->update([
            'nama_kategori' => trim((string) $request->validated('nama_kategori')),
        ]);
        $category->loadCount('items');

        return ApiResponse::success(
            new CategoryResource($category),
            'Kategori berhasil diperbarui.',
        );
    }

    public function destroy(Category $category): JsonResponse
    {
        if ($category->items()->exists()) {
            throw ValidationException::withMessages([
                'kategori' => 'Kategori tidak dapat dihapus karena masih digunakan oleh barang.',
            ]);
        }

        $category->delete();

        return ApiResponse::success(null, 'Kategori berhasil dihapus.');
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\CategoryResource;
use App\Services\CategoryService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CategoryController extends Controller
{
    use ApiResponse;

    public function __construct(private readonly CategoryService $categoryService)
    {
    }

    public function index(): JsonResponse
    {
        $categories = $this->categoryService->getAll();

        return $this->successResponse(
            CategoryResource::collection($categories),
            'تم استرجاع الفئات بنجاح'
        );
    }

    public function show(string $id): JsonResponse
    {
        $category = $this->categoryService->getById($id);

        return $this->successResponse(
            new CategoryResource($category),
            'تم استرجاع الفئة بنجاح'
        );
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'id' => ['nullable', 'string', 'max:50', 'unique:categories,id'],
            'key' => ['required', 'string', 'max:50', 'unique:categories,key'],
            'name_ar' => ['required', 'string', 'max:100'],
            'name_en' => ['nullable', 'string', 'max:100'],
            'description_ar' => ['nullable', 'string'],
            'icon_name' => ['nullable', 'string', 'max:100'],
            'is_active' => ['sometimes', 'boolean'],
            'color' => ['nullable', 'string', 'max:30'],
        ]);

        if (empty($validated['id'])) {
            $validated['id'] = Str::slug($validated['key'], '_') ?: Str::uuid()->toString();
        }

        $category = $this->categoryService->create($validated);

        return $this->successResponse(
            new CategoryResource($category),
            'تم إنشاء الفئة بنجاح',
            201
        );
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $validated = $request->validate([
            'key' => ['sometimes', 'string', 'max:50', Rule::unique('categories', 'key')->ignore($id, 'id')],
            'name_ar' => ['sometimes', 'string', 'max:100'],
            'name_en' => ['sometimes', 'nullable', 'string', 'max:100'],
            'description_ar' => ['sometimes', 'nullable', 'string'],
            'icon_name' => ['sometimes', 'nullable', 'string', 'max:100'],
            'is_active' => ['sometimes', 'boolean'],
            'color' => ['sometimes', 'nullable', 'string', 'max:30'],
        ]);

        $category = $this->categoryService->update($id, $validated);

        return $this->successResponse(
            new CategoryResource($category),
            'تم تحديث الفئة بنجاح'
        );
    }

    public function destroy(string $id): JsonResponse
    {
        $this->categoryService->delete($id);

        return $this->successResponse(null, 'تم حذف الفئة بنجاح');
    }
}

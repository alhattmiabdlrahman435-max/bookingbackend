<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\BannerResource;
use App\Services\BannerService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BannerController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly BannerService $bannerService
    ) {}

    public function index(): JsonResponse
    {
        $banners = $this->bannerService->getActive();

        return $this->successResponse(
            BannerResource::collection($banners),
            'تم استرجاع البنرات بنجاح'
        );
    }

    public function all(): JsonResponse
    {
        $banners = $this->bannerService->getAll();

        return $this->successResponse(
            BannerResource::collection($banners),
            'تم استرجاع البنرات بنجاح'
        );
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'title_ar' => ['required_without:title', 'nullable', 'string', 'max:255'],
            'title' => ['required_without:title_ar', 'nullable', 'string', 'max:255'],
            'title_en' => ['nullable', 'string', 'max:255'],
            'subtitle_ar' => ['nullable', 'string'],
            'description' => ['nullable', 'string'],
            'subtitle_en' => ['nullable', 'string'],
            'cta_text_ar' => ['nullable', 'string', 'max:100'],
            'cta_text_en' => ['nullable', 'string', 'max:100'],
            'promo_code' => ['nullable', 'string', 'max:50'],
            'discount_percentage' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'image_url' => ['required', 'string', 'max:1000'],
            'bg_gradient' => ['nullable', 'string', 'max:100'],
            'target_type' => ['nullable', 'string', 'in:category,property,city,external,promo,search'],
            'target_value' => ['nullable', 'string', 'max:255'],
            'is_active' => ['sometimes', 'boolean'],
            'position' => ['sometimes', 'integer', 'min:0'],
            'display_order' => ['sometimes', 'integer', 'min:0'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date'],
        ]);

        $banner = $this->bannerService->create($this->normalizePayload($validated));

        return $this->successResponse(
            new BannerResource($banner),
            'تم إنشاء البنر بنجاح',
            201
        );
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $validated = $request->validate([
            'title_ar' => ['sometimes', 'string', 'max:255'],
            'title' => ['sometimes', 'string', 'max:255'],
            'title_en' => ['sometimes', 'nullable', 'string', 'max:255'],
            'subtitle_ar' => ['sometimes', 'nullable', 'string'],
            'description' => ['sometimes', 'nullable', 'string'],
            'subtitle_en' => ['sometimes', 'nullable', 'string'],
            'cta_text_ar' => ['sometimes', 'nullable', 'string', 'max:100'],
            'cta_text_en' => ['sometimes', 'nullable', 'string', 'max:100'],
            'promo_code' => ['sometimes', 'nullable', 'string', 'max:50'],
            'discount_percentage' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:100'],
            'image_url' => ['sometimes', 'string', 'max:1000'],
            'bg_gradient' => ['sometimes', 'nullable', 'string', 'max:100'],
            'target_type' => ['sometimes', 'string', 'in:category,property,city,external,promo,search'],
            'target_value' => ['sometimes', 'nullable', 'string', 'max:255'],
            'is_active' => ['sometimes', 'boolean'],
            'position' => ['sometimes', 'integer', 'min:0'],
            'display_order' => ['sometimes', 'integer', 'min:0'],
            'start_date' => ['sometimes', 'nullable', 'date'],
            'end_date' => ['sometimes', 'nullable', 'date'],
        ]);

        $banner = $this->bannerService->update($id, $this->normalizePayload($validated));

        return $this->successResponse(
            new BannerResource($banner),
            'تم تحديث البنر بنجاح'
        );
    }

    public function reorder(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'positions' => ['required', 'array', 'min:1'],
            'positions.*.id' => ['required', 'uuid', 'exists:banners,id'],
            'positions.*.position' => ['required', 'integer', 'min:0'],
        ]);

        foreach ($validated['positions'] as $item) {
            $this->bannerService->update($item['id'], ['position' => $item['position']]);
        }

        return $this->successResponse(null, 'تم تحديث ترتيب البنرات بنجاح');
    }

    public function destroy(string $id): JsonResponse
    {
        $this->bannerService->delete($id);

        return $this->successResponse(null, 'تم حذف البنر بنجاح');
    }

    private function normalizePayload(array $data): array
    {
        if (isset($data['title']) && !isset($data['title_ar'])) {
            $data['title_ar'] = $data['title'];
        }
        if (isset($data['description']) && !isset($data['subtitle_ar'])) {
            $data['subtitle_ar'] = $data['description'];
        }
        if (isset($data['display_order']) && !isset($data['position'])) {
            $data['position'] = $data['display_order'];
        }
        unset($data['title'], $data['description'], $data['display_order']);

        return $data;
    }
}

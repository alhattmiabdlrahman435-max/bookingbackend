<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\CityResource;
use App\Models\City;
use App\Services\CityService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CityController extends Controller
{
    use ApiResponse;

    public function __construct(private readonly CityService $cityService)
    {
    }

    public function index(): JsonResponse
    {
        $cities = $this->cityService->getAll();

        return $this->successResponse(
            CityResource::collection($cities),
            'تم استرجاع المدن بنجاح'
        );
    }

    public function popular(): JsonResponse
    {
        $cities = $this->cityService->getPopular();

        return $this->successResponse(
            CityResource::collection($cities),
            'تم استرجاع الوجهات الشهيرة بنجاح'
        );
    }

    public function show(string $id): JsonResponse
    {
        $city = $this->cityService->getById($id);

        return $this->successResponse(
            new CityResource($city),
            'تم استرجاع المدينة بنجاح'
        );
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'id' => ['nullable', 'string', 'max:50', 'unique:cities,id'],
            'name_ar' => ['required', 'string', 'max:255'],
            'name_en' => ['nullable', 'string', 'max:255'],
            'country' => ['nullable', 'string', 'max:100'],
            'region' => ['nullable', 'string', 'max:100'],
            'image_url' => ['nullable', 'string', 'max:1000'],
            'description_ar' => ['nullable', 'string'],
            'is_popular_destination' => ['sometimes', 'boolean'],
            'latitude' => ['nullable', 'numeric'],
            'longitude' => ['nullable', 'numeric'],
        ]);

        if (empty($validated['id'])) {
            $slugBase = Str::slug((string) ($validated['name_en'] ?? $validated['name_ar']), '_');
            $candidate = $slugBase !== '' ? $slugBase : 'city_' . Str::lower(Str::random(6));
            if (City::where('id', $candidate)->exists()) {
                $candidate .= '_' . Str::lower(Str::random(4));
            }
            $validated['id'] = $candidate;
        }

        $city = $this->cityService->create($validated);

        return $this->successResponse(
            new CityResource($city),
            'تم إنشاء المدينة بنجاح',
            201
        );
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $validated = $request->validate([
            'name_ar' => ['sometimes', 'string', 'max:255'],
            'name_en' => ['sometimes', 'nullable', 'string', 'max:255'],
            'country' => ['sometimes', 'nullable', 'string', 'max:100'],
            'region' => ['sometimes', 'nullable', 'string', 'max:100'],
            'image_url' => ['sometimes', 'nullable', 'string', 'max:1000'],
            'description_ar' => ['sometimes', 'nullable', 'string'],
            'is_popular_destination' => ['sometimes', 'boolean'],
            'latitude' => ['sometimes', 'nullable', 'numeric'],
            'longitude' => ['sometimes', 'nullable', 'numeric'],
        ]);

        $city = $this->cityService->update($id, $validated);

        return $this->successResponse(
            new CityResource($city),
            'تم تحديث المدينة بنجاح'
        );
    }

    public function destroy(string $id): JsonResponse
    {
        $this->cityService->delete($id);

        return $this->successResponse(null, 'تم حذف المدينة بنجاح');
    }
}

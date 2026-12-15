<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Property\CreatePropertyRequest;
use App\Http\Requests\Property\UpdatePropertyRequest;
use App\Http\Resources\PropertyListResource;
use App\Http\Resources\PropertyResource;
use App\Services\PropertyService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class PropertyController extends Controller
{
    use ApiResponse;

    public function __construct(private readonly PropertyService $propertyService)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $perPage = (int) ($request->input('per_page', $request->input('limit', 15)));
        $properties = $this->propertyService->getAll($request->all(), max(1, min(100, $perPage)));

        $resourceClass = $request->boolean('detailed')
            ? PropertyResource::class
            : PropertyListResource::class;

        return $this->successResponse(
            $resourceClass::collection($properties)->response()->getData(true),
            'تم استرجاع العقارات بنجاح'
        );
    }

    public function show(string $id): JsonResponse
    {
        $property = $this->propertyService->getById($id);

        return $this->successResponse(
            new PropertyResource($property),
            'تم استرجاع العقار بنجاح'
        );
    }

    public function featured(Request $request): JsonResponse
    {
        $limit = (int) $request->input('limit', 10);
        $properties = $this->propertyService->getFeatured($limit);

        return $this->successResponse(
            PropertyListResource::collection($properties),
            'تم استرجاع العقارات المميزة بنجاح'
        );
    }

    public function byCity(string $cityId, Request $request): JsonResponse
    {
        $properties = $this->propertyService->getByCity($cityId, (int) $request->input('per_page', 15));

        return $this->successResponse(
            PropertyListResource::collection($properties)->response()->getData(true),
            'تم استرجاع عقارات المدينة بنجاح'
        );
    }

    public function byCategory(string $categoryId, Request $request): JsonResponse
    {
        $properties = $this->propertyService->getByCategory($categoryId, (int) $request->input('per_page', 15));

        return $this->successResponse(
            PropertyListResource::collection($properties)->response()->getData(true),
            'تم استرجاع عقارات الفئة بنجاح'
        );
    }

    public function store(CreatePropertyRequest $request): JsonResponse
    {
        $property = $this->propertyService->create($request->validated());
        
        return $this->successResponse(
            new PropertyResource($property),
            'تم إنشاء العقار بنجاح',
            201
        );
    }

    public function update(UpdatePropertyRequest $request, string $id): JsonResponse
    {
        $property = $this->propertyService->update($id, $request->validated());
        Cache::forget('properties.show.' . $id);
        
        return $this->successResponse(
            new PropertyResource($property),
            'تم تحديث العقار بنجاح'
        );
    }

    public function destroy(string $id): JsonResponse
    {
        $this->propertyService->delete($id);
        Cache::forget('properties.show.' . $id);
        
        return $this->successResponse(null, 'تم حذف العقار بنجاح');
    }

    public function uploadImages(Request $request, string $id): JsonResponse
    {
        $request->validate([
            'images' => ['required', 'array'],
            'images.*' => ['image', 'mimes:jpeg,png,jpg,webp,gif', 'max:10240']
        ]);

        $property = $this->propertyService->uploadImages($id, $request->file('images'));
        Cache::forget('properties.show.' . $id);

        return $this->successResponse(
            new PropertyResource($property),
            'تم رفع الصور بنجاح'
        );
    }
}

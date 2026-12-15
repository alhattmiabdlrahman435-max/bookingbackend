<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\City;
use App\Models\Property;
use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class PropertyService
{
    public function __construct(
        private readonly UploadService $uploadService
    ) {}

    public function getAll(array $filters, int $perPage = 15): LengthAwarePaginator
    {
        $query = Property::with(['category', 'city'])
            ->withCount('reviews')
            ->where('is_active', true)
            ->orderBy('created_at', 'desc');

        $category = $filters['category_id'] ?? $filters['category'] ?? null;
        if (!empty($category) && $category !== 'all') {
            $normalizedCat = strtolower((string) $category) === 'tairmana' ? 'tayramana' : (string) $category;
            $query->where('category_id', $normalizedCat);
        }

        if (!empty($filters['city_id'])) {
            $query->where('city_id', $filters['city_id']);
        }

        if (!empty($filters['city'])) {
            $city = $filters['city'];
            $query->where(function ($q) use ($city) {
                $q->where('city_id', $city)
                  ->orWhere('city_name', $city);
            });
        }

        if (isset($filters['min_price']) && $filters['min_price'] !== '') {
            $query->where('base_price', '>=', (float) $filters['min_price']);
        }

        if (isset($filters['max_price']) && $filters['max_price'] !== '') {
            $query->where('base_price', '<=', (float) $filters['max_price']);
        }

        $minRating = $filters['star_rating'] ?? $filters['min_rating'] ?? null;
        if (!empty($minRating)) {
            $query->where('rating', '>=', (float) $minRating);
        }

        $search = $filters['search'] ?? $filters['query'] ?? null;
        if (!empty($search)) {
            $operator = DB::connection()->getDriverName() === 'pgsql' ? 'ILIKE' : 'LIKE';
            $query->where(function ($q) use ($search, $operator) {
                $q->where('name_ar', $operator, "%{$search}%")
                  ->orWhere('name_en', $operator, "%{$search}%")
                  ->orWhere('city_name', $operator, "%{$search}%")
                  ->orWhere('address', $operator, "%{$search}%");
            });
        }

        foreach (['is_halal', 'is_sustainable', 'has_free_cancellation', 'has_breakfast'] as $boolFilter) {
            if (isset($filters[$boolFilter])) {
                $query->where($boolFilter, filter_var($filters[$boolFilter], FILTER_VALIDATE_BOOLEAN));
            }
        }

        if (isset($filters['has_discount']) && filter_var($filters['has_discount'], FILTER_VALIDATE_BOOLEAN)) {
            $query->where('discount_percentage', '>', 0);
        }

        return $query->paginate($perPage);
    }

    public function getById(string $id): Property
    {
        return Property::with(['category', 'city', 'rooms' => function ($query) {
            $query->where('is_available', true);
        }, 'reviews.user'])->findOrFail($id);
    }

    public function getFeatured(int $limit = 10): Collection
    {
        return Property::where('is_active', true)
            ->orderByDesc('discount_percentage')
            ->orderByDesc('rating')
            ->limit($limit)
            ->get();
    }

    public function getByCity(string $cityId, int $perPage = 15): LengthAwarePaginator
    {
        return Property::with(['category', 'city'])
            ->where('is_active', true)
            ->where(function ($q) use ($cityId) {
                $q->where('city_id', $cityId)
                  ->orWhere('city_name', $cityId);
            })
            ->paginate($perPage);
    }

    public function getByCategory(string $categoryId, int $perPage = 15): LengthAwarePaginator
    {
        $normalizedCat = strtolower($categoryId) === 'tairmana' ? 'tayramana' : $categoryId;

        return Property::with(['category', 'city'])
            ->where('is_active', true)
            ->where('category_id', $normalizedCat)
            ->paginate($perPage);
    }

    public function create(array $data): Property
    {
        $data = $this->normalizePayload($data);
        return Property::create($data);
    }

    public function update(string $id, array $data): Property
    {
        $property = Property::findOrFail($id);
        $data = $this->normalizePayload($data);
        $property->update($data);
        return $property->fresh(['category', 'city']);
    }

    public function delete(string $id): void
    {
        $property = Property::findOrFail($id);
        $property->delete();
    }

    public function uploadImages(string $propertyId, array $files): Property
    {
        $property = Property::findOrFail($propertyId);
        $uploadedUrls = [];

        foreach ($files as $file) {
            $uploadedUrls[] = $this->uploadService->upload($file, 'properties', $propertyId);
        }

        if (!empty($uploadedUrls)) {
            $currentImages = $property->image_urls ?? [];
            $property->update([
                'image_urls' => array_merge($currentImages, $uploadedUrls),
            ]);
        }

        return $property->fresh();
    }

    private function normalizePayload(array $data): array
    {
        if (isset($data['name']) && empty($data['name_ar'])) {
            $data['name_ar'] = $data['name'];
        }
        if (isset($data['description']) && empty($data['description_ar'])) {
            $data['description_ar'] = $data['description'];
        }
        if (isset($data['has_ar_vr_tour']) && !isset($data['has_virtual_tour'])) {
            $data['has_virtual_tour'] = $data['has_ar_vr_tour'];
        }

        $cityLookup = $data['city'] ?? $data['city_name'] ?? null;
        if (!empty($data['city_id']) && empty($data['city_name'])) {
            $city = City::find($data['city_id']);
            if ($city) {
                $data['city_name'] = $city->name_ar;
            }
        } elseif (!empty($cityLookup) && empty($data['city_id'])) {
            $city = City::where('id', $cityLookup)
                ->orWhere('name_ar', $cityLookup)
                ->orWhere('name_en', $cityLookup)
                ->first();
            if ($city) {
                $data['city_id'] = $city->id;
                $data['city_name'] = $city->name_ar;
            } else {
                $data['city_name'] = $data['city_name'] ?? $cityLookup;
            }
        }

        if (!empty($data['owner_id']) && empty($data['owner_name'])) {
            $owner = User::find($data['owner_id']);
            if ($owner) {
                $data['owner_name'] = $owner->full_name;
            }
        }

        unset($data['name'], $data['description'], $data['has_ar_vr_tour'], $data['city']);

        return $data;
    }
}

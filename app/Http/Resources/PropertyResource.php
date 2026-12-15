<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PropertyResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name_ar' => $this->name_ar,
            'name' => $this->name_ar,
            'nameAr' => $this->name_ar,
            'name_en' => $this->name_en,
            'nameEn' => $this->name_en,
            'category_id' => $this->category_id,
            'category' => $this->category_id,
            'description_ar' => $this->description_ar,
            'description' => $this->description_ar,
            'descriptionAr' => $this->description_ar,
            'description_en' => $this->description_en,
            'descriptionEn' => $this->description_en,
            'city_id' => $this->city_id,
            'city_name' => $this->city_name,
            'city' => $this->city_name ?? $this->city_id,
            'address' => $this->address,
            'latitude' => (float) $this->latitude,
            'longitude' => (float) $this->longitude,
            'base_price' => (float) $this->base_price,
            'basePrice' => (float) $this->base_price,
            'price_per_night' => (float) $this->base_price,
            'pricePerNight' => (float) $this->base_price,
            'currency' => 'SAR',
            'discount_percentage' => (int) ($this->discount_percentage ?? 0),
            'discountPercentage' => (int) ($this->discount_percentage ?? 0),
            'rating' => (float) ($this->rating ?? 5.0),
            'reviews_count' => (int) ($this->reviews_count ?? 0),
            'reviewsCount' => (int) ($this->reviews_count ?? 0),
            'review_count' => (int) ($this->reviews_count ?? 0),
            'image_urls' => $this->image_urls ?? [],
            'imageUrls' => $this->image_urls ?? [],
            'owner_id' => $this->owner_id,
            'ownerId' => $this->owner_id,
            'owner_name' => $this->owner_name ?? 'إدارة نزيل',
            'ownerName' => $this->owner_name ?? 'إدارة نزيل',
            'is_halal' => (bool) $this->is_halal,
            'isHalal' => (bool) $this->is_halal,
            'is_sustainable' => (bool) $this->is_sustainable,
            'isSustainable' => (bool) $this->is_sustainable,
            'has_free_cancellation' => (bool) $this->has_free_cancellation,
            'hasFreeCancellation' => (bool) $this->has_free_cancellation,
            'has_breakfast' => (bool) $this->has_breakfast,
            'hasBreakfast' => (bool) $this->has_breakfast,
            'has_virtual_tour' => (bool) $this->has_virtual_tour,
            'hasVirtualTour' => (bool) $this->has_virtual_tour,
            'has_ar_vr_tour' => (bool) $this->has_virtual_tour,
            'hasArVrTour' => (bool) $this->has_virtual_tour,
            'amenities' => $this->amenities ?? [],
            'specifics' => $this->specifics ?? (object)[],
            'is_active' => (bool) ($this->is_active ?? true),
            'isActive' => (bool) ($this->is_active ?? true),
            'created_at' => $this->created_at?->toISOString(),
            'createdAt' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
            'category_item' => new CategoryResource($this->whenLoaded('category')),
            'city_info' => new CityResource($this->whenLoaded('city')),
            'rooms' => RoomResource::collection($this->whenLoaded('rooms')),
            'reviews' => ReviewResource::collection($this->whenLoaded('reviews')),
        ];
    }
}

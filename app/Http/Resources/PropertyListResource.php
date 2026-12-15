<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PropertyListResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $firstImage = !empty($this->image_urls) ? $this->image_urls[0] : null;

        return [
            'id' => $this->id,
            'name_ar' => $this->name_ar,
            'name' => $this->name_ar,
            'nameAr' => $this->name_ar,
            'name_en' => $this->name_en,
            'nameEn' => $this->name_en,
            'category_id' => $this->category_id,
            'category' => $this->category_id,
            'city_name' => $this->city_name,
            'city' => $this->city_name ?? $this->city_id,
            'base_price' => (float) $this->base_price,
            'basePrice' => (float) $this->base_price,
            'price_per_night' => (float) $this->base_price,
            'currency' => 'SAR',
            'rating' => (float) ($this->rating ?? 5.0),
            'reviews_count' => (int) ($this->reviews_count ?? 0),
            'reviewsCount' => (int) ($this->reviews_count ?? 0),
            'review_count' => (int) ($this->reviews_count ?? 0),
            'image_urls' => $this->image_urls ?? [],
            'imageUrls' => $this->image_urls ?? [],
            'image_url' => $firstImage,
            'discount_percentage' => (int) ($this->discount_percentage ?? 0),
            'discountPercentage' => (int) ($this->discount_percentage ?? 0),
            'is_halal' => (bool) $this->is_halal,
            'isHalal' => (bool) $this->is_halal,
            'has_free_cancellation' => (bool) $this->has_free_cancellation,
            'hasFreeCancellation' => (bool) $this->has_free_cancellation,
            'has_virtual_tour' => (bool) $this->has_virtual_tour,
            'hasVirtualTour' => (bool) $this->has_virtual_tour,
            'is_active' => (bool) ($this->is_active ?? true),
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CityResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name_ar' => $this->name_ar,
            'nameAr' => $this->name_ar,
            'name_en' => $this->name_en,
            'nameEn' => $this->name_en,
            'country' => $this->country ?? 'السعودية',
            'region' => $this->region,
            'image_url' => $this->image_url,
            'imageUrl' => $this->image_url,
            'description_ar' => $this->description_ar,
            'descriptionAr' => $this->description_ar,
            'is_popular_destination' => (bool) ($this->is_popular_destination ?? false),
            'isPopularDestination' => (bool) ($this->is_popular_destination ?? false),
            'latitude' => $this->latitude !== null ? (float) $this->latitude : null,
            'longitude' => $this->longitude !== null ? (float) $this->longitude : null,
            'created_at' => $this->created_at?->toISOString(),
            'createdAt' => $this->created_at?->toISOString(),
        ];
    }
}

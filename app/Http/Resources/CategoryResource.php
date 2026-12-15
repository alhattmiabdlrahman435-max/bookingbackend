<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CategoryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'key' => $this->key ?? $this->id,
            'name_ar' => $this->name_ar,
            'nameAr' => $this->name_ar,
            'name_en' => $this->name_en,
            'nameEn' => $this->name_en,
            'description_ar' => $this->description_ar,
            'descriptionAr' => $this->description_ar,
            'icon_name' => $this->icon_name,
            'iconName' => $this->icon_name,
            'properties_count' => (int) ($this->properties_count ?? 0),
            'propertiesCount' => (int) ($this->properties_count ?? 0),
            'is_active' => (bool) ($this->is_active ?? true),
            'isActive' => (bool) ($this->is_active ?? true),
            'color' => $this->color ?? '#00E5FF',
            'created_at' => $this->created_at?->toISOString(),
            'createdAt' => $this->created_at?->toISOString(),
        ];
    }
}

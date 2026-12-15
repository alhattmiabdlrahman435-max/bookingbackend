<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BannerResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title_ar' => $this->title_ar,
            'title' => $this->title_ar,
            'titleAr' => $this->title_ar,
            'title_en' => $this->title_en,
            'titleEn' => $this->title_en,
            'subtitle_ar' => $this->subtitle_ar,
            'subtitleAr' => $this->subtitle_ar,
            'description' => $this->subtitle_ar,
            'subtitle_en' => $this->subtitle_en,
            'subtitleEn' => $this->subtitle_en,
            'cta_text_ar' => $this->cta_text_ar ?? 'احجز الآن',
            'ctaTextAr' => $this->cta_text_ar ?? 'احجز الآن',
            'cta_text_en' => $this->cta_text_en ?? 'Book Now',
            'ctaTextEn' => $this->cta_text_en ?? 'Book Now',
            'promo_code' => $this->promo_code,
            'promoCode' => $this->promo_code,
            'discount_percentage' => $this->discount_percentage,
            'discountPercentage' => $this->discount_percentage,
            'image_url' => $this->image_url,
            'imageUrl' => $this->image_url,
            'bg_gradient' => $this->bg_gradient ?? 'from-blue-600 to-indigo-900',
            'bgGradient' => $this->bg_gradient ?? 'from-blue-600 to-indigo-900',
            'target_type' => $this->target_type ?? 'property',
            'targetType' => $this->target_type ?? 'property',
            'target_value' => $this->target_value,
            'targetValue' => $this->target_value,
            'is_active' => (bool) ($this->is_active ?? true),
            'isActive' => (bool) ($this->is_active ?? true),
            'position' => (int) ($this->position ?? 0),
            'display_order' => (int) ($this->position ?? 0),
            'clicks_count' => (int) ($this->clicks_count ?? 0),
            'clicksCount' => (int) ($this->clicks_count ?? 0),
            'views_count' => (int) ($this->views_count ?? 0),
            'viewsCount' => (int) ($this->views_count ?? 0),
            'start_date' => $this->start_date?->toISOString(),
            'startDate' => $this->start_date?->toISOString(),
            'end_date' => $this->end_date?->toISOString(),
            'endDate' => $this->end_date?->toISOString(),
            'created_at' => $this->created_at?->toISOString(),
            'createdAt' => $this->created_at?->toISOString(),
        ];
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RoomResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'property_id' => $this->property_id,
            'propertyId' => $this->property_id,
            'name_ar' => $this->name_ar,
            'name' => $this->name_ar,
            'nameAr' => $this->name_ar,
            'name_en' => $this->name_en,
            'nameEn' => $this->name_en,
            'description_ar' => $this->description_ar,
            'description' => $this->description_ar,
            'descriptionAr' => $this->description_ar,
            'description_en' => $this->description_en,
            'descriptionEn' => $this->description_en,
            'price_per_night' => (float) $this->price_per_night,
            'pricePerNight' => (float) $this->price_per_night,
            'currency' => 'SAR',
            'max_guests' => (int) ($this->max_guests ?? 2),
            'maxGuests' => (int) ($this->max_guests ?? 2),
            'max_children' => (int) ($this->max_children ?? 0),
            'maxChildren' => (int) ($this->max_children ?? 0),
            'bed_type' => $this->bed_type ?? 'Double Bed',
            'bedType' => $this->bed_type ?? 'Double Bed',
            'room_size_sq_m' => (float) ($this->room_size_sq_m ?? 35),
            'roomSizeSqM' => (float) ($this->room_size_sq_m ?? 35),
            'room_size' => (float) ($this->room_size_sq_m ?? 35),
            'is_available' => (bool) $this->is_available,
            'isAvailable' => (bool) $this->is_available,
            'remaining_rooms' => (int) ($this->remaining_rooms ?? 1),
            'remainingRooms' => (int) ($this->remaining_rooms ?? 1),
            'total_rooms' => (int) ($this->total_rooms ?? 1),
            'totalRooms' => (int) ($this->total_rooms ?? 1),
            'booked_rooms' => (int) ($this->booked_rooms ?? 0),
            'bookedRooms' => (int) ($this->booked_rooms ?? 0),
            'is_high_demand' => (bool) $this->is_high_demand,
            'isHighDemand' => (bool) $this->is_high_demand,
            'has_free_cancellation' => (bool) ($this->has_free_cancellation ?? true),
            'hasFreeCancellation' => (bool) ($this->has_free_cancellation ?? true),
            'image_urls' => $this->image_urls ?? [],
            'imageUrls' => $this->image_urls ?? [],
            'amenities' => $this->amenities ?? [],
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
            'property' => new PropertyListResource($this->whenLoaded('property')),
        ];
    }
}

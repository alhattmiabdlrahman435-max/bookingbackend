<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'full_name' => $this->full_name,
            'name' => $this->full_name,
            'email' => $this->email,
            'phone' => $this->phone,
            'role' => $this->role instanceof \BackedEnum ? $this->role->value : $this->role,
            'avatar_url' => $this->avatar_url,
            'avatar' => $this->avatar_url,
            'national_id' => $this->national_id,
            'nationalId' => $this->national_id,
            'age' => $this->age,
            'date_of_birth' => $this->date_of_birth?->format('Y-m-d'),
            'dateOfBirth' => $this->date_of_birth?->format('Y-m-d'),
            'marital_status' => $this->marital_status,
            'maritalStatus' => $this->marital_status,
            'is_profile_completed' => (bool) $this->is_profile_completed,
            'isProfileCompleted' => (bool) $this->is_profile_completed,
            'loyalty_points' => (int) ($this->loyalty_points ?? 0),
            'loyaltyPoints' => (int) ($this->loyalty_points ?? 0),
            'loyalty_tier' => $this->loyalty_tier instanceof \BackedEnum ? $this->loyalty_tier->value : ($this->loyalty_tier ?? 'bronze'),
            'loyaltyTier' => $this->loyalty_tier instanceof \BackedEnum ? $this->loyalty_tier->value : ($this->loyalty_tier ?? 'bronze'),
            'tier' => $this->loyalty_tier instanceof \BackedEnum ? $this->loyalty_tier->value : ($this->loyalty_tier ?? 'bronze'),
            'status' => $this->status ?? 'active',
            'total_bookings_count' => (int) ($this->total_bookings_count ?? 0),
            'totalBookingsCount' => (int) ($this->total_bookings_count ?? 0),
            'total_bookings' => (int) ($this->total_bookings_count ?? 0),
            'preferred_language' => $this->preferred_language ?? 'ar',
            'preferredLanguage' => $this->preferred_language ?? 'ar',
            'preferred_currency' => $this->preferred_currency ?? 'SAR',
            'preferredCurrency' => $this->preferred_currency ?? 'SAR',
            'fcm_token' => $this->fcm_token,
            'created_at' => $this->created_at?->toISOString(),
            'joinedAt' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}

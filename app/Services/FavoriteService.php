<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Favorite;
use App\Models\Property;
use Illuminate\Database\Eloquent\Collection;

class FavoriteService
{
    public function getByUser(string $userId): Collection
    {
        return Favorite::with(['property'])
            ->where('user_id', $userId)
            ->get();
    }

    /**
     * @return Collection<int, Property>
     */
    public function getFavoriteProperties(string $userId): Collection
    {
        return Property::whereIn('id', function ($query) use ($userId) {
            $query->select('property_id')
                ->from('favorites')
                ->where('user_id', $userId);
        })->where('is_active', true)->get();
    }

    public function toggle(string $userId, string $propertyId): array
    {
        $exists = Favorite::where('user_id', $userId)
            ->where('property_id', $propertyId)
            ->exists();

        if ($exists) {
            Favorite::where('user_id', $userId)
                ->where('property_id', $propertyId)
                ->delete();

            return ['action' => 'removed', 'is_favorited' => false];
        }

        Favorite::create([
            'user_id' => $userId,
            'property_id' => $propertyId,
            'created_at' => now(),
        ]);

        return ['action' => 'added', 'is_favorited' => true];
    }

    public function isFavorited(string $userId, string $propertyId): bool
    {
        return Favorite::where('user_id', $userId)
            ->where('property_id', $propertyId)
            ->exists();
    }
}

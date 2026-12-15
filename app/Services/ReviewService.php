<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Property;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;

class ReviewService
{
    public function getAll(int $perPage = 20): LengthAwarePaginator
    {
        return Review::with(['property:id,name_ar,name_en', 'user:id,full_name,avatar_url'])
            ->latest('created_at')
            ->paginate($perPage);
    }

    public function getByProperty(string $propertyId): Collection
    {
        return Review::with('user:id,full_name,avatar_url')
            ->where('property_id', $propertyId)
            ->latest('created_at')
            ->get();
    }

    public function create(string $userId, array $data): Review
    {
        $user = User::findOrFail($userId);

        $review = Review::create([
            'id' => Str::uuid()->toString(),
            'user_id' => $userId,
            'user_name' => $user->full_name,
            'user_avatar_url' => $user->avatar_url,
            'property_id' => $data['property_id'],
            'booking_id' => $data['booking_id'] ?? null,
            'rating' => (float) $data['rating'],
            'comment' => $data['comment'] ?? '',
        ]);

        $this->recalculatePropertyRating($data['property_id']);

        return $review;
    }

    public function reply(string $id, string $reply): Review
    {
        $review = Review::findOrFail($id);
        $review->update([
            'owner_reply' => $reply,
            'owner_reply_date' => now(),
        ]);

        return $review->fresh('user');
    }

    public function delete(string $id): void
    {
        $review = Review::findOrFail($id);
        $propertyId = $review->property_id;
        $review->delete();

        $this->recalculatePropertyRating($propertyId);
    }

    private function recalculatePropertyRating(string $propertyId): void
    {
        $property = Property::findOrFail($propertyId);
        $reviews = Review::where('property_id', $propertyId)->get();
        
        $count = $reviews->count();
        $average = $count > 0 ? (float) $reviews->avg('rating') : 5.0;

        $property->update([
            'rating' => round($average, 1),
            'reviews_count' => $count,
        ]);
    }
}

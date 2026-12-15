<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ReviewResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'property_id' => $this->property_id,
            'propertyId' => $this->property_id,
            'user_id' => $this->user_id,
            'userId' => $this->user_id,
            'user_name' => $this->user_name ?? ($this->user?->full_name ?? 'مستخدم'),
            'userName' => $this->user_name ?? ($this->user?->full_name ?? 'مستخدم'),
            'user_avatar_url' => $this->user_avatar_url ?? $this->user?->avatar_url,
            'userAvatarUrl' => $this->user_avatar_url ?? $this->user?->avatar_url,
            'booking_id' => $this->booking_id,
            'bookingId' => $this->booking_id,
            'rating' => (float) $this->rating,
            'comment' => $this->comment,
            'owner_reply' => $this->owner_reply,
            'ownerReply' => $this->owner_reply,
            'owner_reply_date' => $this->owner_reply_date?->toISOString(),
            'ownerReplyDate' => $this->owner_reply_date?->toISOString(),
            'created_at' => $this->created_at?->toISOString(),
            'createdAt' => $this->created_at?->toISOString(),
            'user' => $this->whenLoaded('user', function () {
                return [
                    'id' => $this->user->id,
                    'full_name' => $this->user->full_name,
                    'avatar_url' => $this->user->avatar_url,
                ];
            }),
        ];
    }
}

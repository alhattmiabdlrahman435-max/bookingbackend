<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class NotificationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'notification_id' => $this->notification_id ?? null,
            'user_id' => $this->user_id ?? null,
            'title' => $this->title,
            'body' => $this->body,
            'target_type' => $this->target_type ?? 'all',
            'targetType' => $this->target_type ?? 'all',
            'target_value' => $this->target_value ?? null,
            'targetValue' => $this->target_value ?? null,
            'target_user_name' => $this->target_user_name ?? null,
            'targetUserName' => $this->target_user_name ?? null,
            'target_route' => $this->target_route ?? '/notifications',
            'targetRoute' => $this->target_route ?? '/notifications',
            'icon' => $this->icon ?? 'Bell',
            'image_url' => $this->image_url ?? null,
            'imageUrl' => $this->image_url ?? null,
            'is_read' => (bool) ($this->is_read ?? false),
            'isRead' => (bool) ($this->is_read ?? false),
            'recipients_count' => (int) ($this->recipients_count ?? 0),
            'recipientsCount' => (int) ($this->recipients_count ?? 0),
            'successful_count' => (int) ($this->successful_count ?? 0),
            'successfulCount' => (int) ($this->successful_count ?? 0),
            'failed_count' => (int) ($this->failed_count ?? 0),
            'failedCount' => (int) ($this->failed_count ?? 0),
            'status' => $this->status ?? 'sent',
            'created_at' => $this->created_at?->toISOString(),
            'createdAt' => $this->created_at?->toISOString(),
        ];
    }
}

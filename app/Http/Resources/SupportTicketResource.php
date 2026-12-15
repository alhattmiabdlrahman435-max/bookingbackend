<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SupportTicketResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'ticket_number' => $this->ticket_number,
            'ticketNumber' => $this->ticket_number,
            'user_id' => $this->user_id,
            'userId' => $this->user_id,
            'type' => $this->type ?? 'general',
            'title' => $this->title,
            'subject' => $this->title,
            'message' => $this->message,
            'status' => $this->status ?? 'open',
            'admin_response' => $this->admin_response,
            'adminResponse' => $this->admin_response,
            'created_at' => $this->created_at?->toISOString(),
            'createdAt' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
            'user' => $this->whenLoaded('user', function () {
                return [
                    'id' => $this->user->id,
                    'full_name' => $this->user->full_name,
                    'name' => $this->user->full_name,
                    'email' => $this->user->email,
                    'phone' => $this->user->phone,
                ];
            }),
        ];
    }
}

<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\SupportTicket;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;

class SupportTicketService
{
    public function create(string $userId, array $data): SupportTicket
    {
        $ticketNumber = 'TKT-' . date('Y') . '-' . str_pad((string) random_int(1000, 9999), 4, '0', STR_PAD_LEFT);
        $title = $data['title'] ?? $data['subject'] ?? 'تذكرة دعم فني';

        return SupportTicket::create([
            'id' => Str::uuid()->toString(),
            'ticket_number' => $ticketNumber,
            'user_id' => $userId,
            'type' => $data['type'] ?? 'general',
            'title' => $title,
            'message' => $data['message'],
            'status' => 'open',
        ]);
    }

    public function getMyTickets(string $userId): Collection
    {
        return SupportTicket::where('user_id', $userId)
            ->latest('created_at')
            ->get();
    }

    public function getAll(int $perPage = 15): LengthAwarePaginator
    {
        return SupportTicket::with('user:id,full_name,email,phone')
            ->latest('created_at')
            ->paginate($perPage);
    }

    public function respond(string $id, string $response): SupportTicket
    {
        $ticket = SupportTicket::findOrFail($id);
        $ticket->update([
            'admin_response' => $response,
            'status' => 'resolved',
        ]);

        return $ticket->fresh('user');
    }

    public function close(string $id): SupportTicket
    {
        $ticket = SupportTicket::findOrFail($id);
        $ticket->update(['status' => 'closed']);

        return $ticket->fresh('user');
    }
}

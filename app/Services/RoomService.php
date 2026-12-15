<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Room;
use Illuminate\Support\Collection;

class RoomService
{
    public function getAll(?string $propertyId = null): Collection
    {
        $query = Room::orderBy('created_at', 'desc');
        if ($propertyId) {
            $query->where('property_id', $propertyId);
        }
        return $query->get();
    }

    public function getByProperty(string $propertyId): Collection
    {
        return Room::where('property_id', $propertyId)->get();
    }

    public function getById(string $id): Room
    {
        return Room::with('property')->findOrFail($id);
    }

    public function getAvailable(array $filters): Collection
    {
        $query = Room::with('property')->where('is_available', true);

        if (isset($filters['city_id'])) {
            $query->whereHas('property', function ($q) use ($filters) {
                $q->where('city_id', $filters['city_id'])
                  ->orWhere('city_name', $filters['city_id']);
            });
        }

        if (isset($filters['max_guests'])) {
            $query->where('max_guests', '>=', (int) $filters['max_guests']);
        }

        if (isset($filters['max_price'])) {
            $query->where('price_per_night', '<=', (float) $filters['max_price']);
        }

        $checkIn = $filters['check_in_date'] ?? $filters['check_in'] ?? null;
        $checkOut = $filters['check_out_date'] ?? $filters['check_out'] ?? null;

        if ($checkIn && $checkOut) {
            $query->whereDoesntHave('bookings', function ($q) use ($checkIn, $checkOut) {
                $q->whereNotIn('status', ['cancelled', 'refunded'])
                  ->where(function ($q2) use ($checkIn, $checkOut) {
                      $q2->whereBetween('check_in_date', [$checkIn, $checkOut])
                         ->orWhereBetween('check_out_date', [$checkIn, $checkOut])
                         ->orWhere(function ($q3) use ($checkIn, $checkOut) {
                             $q3->where('check_in_date', '<=', $checkIn)
                                ->where('check_out_date', '>=', $checkOut);
                         });
                  });
            });
        }

        return $query->get();
    }

    public function create(string $propertyId, array $data): Room
    {
        $data['property_id'] = $propertyId;
        return Room::create($data);
    }

    public function update(string $id, array $data): Room
    {
        $room = Room::findOrFail($id);
        $room->update($data);
        return $room;
    }

    public function delete(string $id): void
    {
        $room = Room::findOrFail($id);
        $room->delete();
    }

    public function checkAvailability(string $roomId, string $checkIn, string $checkOut): bool
    {
        $room = Room::findOrFail($roomId);
        if (!$room->is_available) {
            return false;
        }

        $overlappingBookings = $room->bookings()
            ->whereNotIn('status', ['cancelled', 'refunded'])
            ->where(function ($q) use ($checkIn, $checkOut) {
                $q->where(function ($q2) use ($checkIn, $checkOut) {
                    $q2->where('check_in_date', '<', $checkOut)
                       ->where('check_out_date', '>', $checkIn);
                });
            })->count();

        $totalRooms = (int) ($room->total_rooms ?? 1);

        return $overlappingBookings < $totalRooms;
    }
}

<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Booking;
use App\Models\Category;
use App\Models\Property;
use App\Models\Review;
use App\Models\Room;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class AnalyticsService
{
    public function getDashboardStats(): array
    {
        return Cache::remember('dashboard_stats', now()->addMinutes(5), function () {
            $totalRooms = Room::count();
            $activeBookings = Booking::whereIn('status', ['confirmed', 'checked_in'])->count();
            $confirmedBookings = Booking::whereIn('status', ['confirmed', 'checked_in', 'completed'])->count();
            $cancelledBookings = Booking::where('status', 'cancelled')->count();
            $paidBookings = Booking::where('payment_status', 'paid')->count();
            $totalRevenue = (float) (Booking::where('payment_status', 'paid')->sum('total_price') ?? 0);
            $totalBookings = Booking::count();
            $totalUsers = User::count();
            $totalProperties = Property::where('is_active', true)->count();
            $categoriesCount = Category::where('is_active', true)->count();
            $occupancyRate = $totalRooms > 0 ? round(($activeBookings / $totalRooms) * 100, 1) : 0.0;
            $cancellationRate = $totalBookings > 0 ? round(($cancelledBookings / $totalBookings) * 100, 1) : 0.0;
            $adr = $paidBookings > 0 ? round($totalRevenue / $paidBookings, 1) : 0.0;
            $revpar = $totalRooms > 0 ? round($totalRevenue / $totalRooms, 1) : 0.0;

            $monthlySales = $this->getRevenueData('monthly');
            $revenueByCategory = $this->getBookingsByCategory();

            $monthlyGrowth = null;
            if (count($monthlySales) >= 2) {
                $previousRevenue = (float) ($monthlySales[count($monthlySales) - 2]['revenue'] ?? 0);
                $latestRevenue = (float) ($monthlySales[count($monthlySales) - 1]['revenue'] ?? 0);
                if ($previousRevenue > 0) {
                    $monthlyGrowth = round((($latestRevenue - $previousRevenue) / $previousRevenue) * 100, 1);
                }
            }

            return [
                'total_revenue' => $totalRevenue,
                'total_bookings' => $totalBookings,
                'total_users' => $totalUsers,
                'total_properties' => $totalProperties,
                'active_properties' => $totalProperties,
                'active_bookings' => $activeBookings,
                'confirmed_bookings' => $confirmedBookings,
                'cancelled_bookings' => $cancelledBookings,
                'paid_bookings' => $paidBookings,
                'total_rooms' => $totalRooms,
                'categories_count' => $categoriesCount,
                'occupancy_rate' => $occupancyRate,
                'cancellation_rate' => $cancellationRate,
                'adr' => $adr,
                'revpar' => $revpar,
                'monthly_growth' => $monthlyGrowth,
                'monthly_sales' => $monthlySales,
                'revenue_by_category' => $revenueByCategory,

                'totalRevenue' => $totalRevenue,
                'totalBookings' => $totalBookings,
                'totalUsers' => $totalUsers,
                'activeProperties' => $totalProperties,
                'activeBookings' => $activeBookings,
                'confirmedBookings' => $confirmedBookings,
                'cancelledBookings' => $cancelledBookings,
                'paidBookings' => $paidBookings,
                'totalRooms' => $totalRooms,
                'categoriesCount' => $categoriesCount,
                'occupancyRate' => $occupancyRate,
                'cancellationRate' => $cancellationRate,
                'monthlyGrowth' => $monthlyGrowth,
                'monthlySales' => $monthlySales,
                'revenueByCategory' => $revenueByCategory,
            ];
        });
    }

    public function getRevenueData(string $period = 'monthly'): array
    {
        return Cache::remember('revenue_data_' . $period, now()->addMinutes(5), function () {
            $driver = DB::connection()->getDriverName();

            if ($driver === 'pgsql') {
                $raw = Booking::select(
                    DB::raw("TO_CHAR(created_at, 'Mon YYYY') as month_label"),
                    DB::raw('SUM(total_price) as total_rev'),
                    DB::raw('COUNT(*) as total_count')
                )
                    ->where('payment_status', 'paid')
                    ->groupBy(DB::raw("TO_CHAR(created_at, 'Mon YYYY')"), DB::raw("DATE_TRUNC('month', created_at)"))
                    ->orderBy(DB::raw("DATE_TRUNC('month', created_at)"))
                    ->get();
            } else {
                $raw = Booking::select(
                    DB::raw("strftime('%Y-%m', created_at) as month_label"),
                    DB::raw('SUM(total_price) as total_rev'),
                    DB::raw('COUNT(*) as total_count')
                )
                    ->where('payment_status', 'paid')
                    ->groupBy(DB::raw("strftime('%Y-%m', created_at)"))
                    ->orderBy(DB::raw("strftime('%Y-%m', created_at)"))
                    ->get();
            }

            return $raw->map(function ($item) {
                return [
                    'month' => $item->month_label,
                    'revenue' => (float) $item->total_rev,
                    'bookings' => (int) $item->total_count,
                    'bookings_count' => (int) $item->total_count,
                ];
            })->toArray();
        });
    }

    public function getBookingsByCategory(): array
    {
        return Cache::remember('bookings_by_category', now()->addMinutes(5), function () {
            $categories = Category::all();
            $result = [];

            foreach ($categories as $cat) {
                $baseQuery = Booking::where(function ($q) use ($cat) {
                    $q->where('property_category', $cat->id)
                        ->orWhere('property_category', $cat->key);
                });

                $count = (clone $baseQuery)->count();
                $revenue = (float) ((clone $baseQuery)->where('payment_status', 'paid')->sum('total_price') ?? 0);

                if ($count > 0 || $revenue > 0) {
                    $result[] = [
                        'category' => $cat->id,
                        'nameAr' => $cat->name_ar,
                        'name_ar' => $cat->name_ar,
                        'revenue' => $revenue,
                        'bookings' => $count,
                        'bookingsCount' => $count,
                        'bookings_count' => $count,
                    ];
                }
            }

            return $result;
        });
    }

    public function getRecentActivityFeed(): array
    {
        $bookings = Booking::latest('created_at')->limit(5)->get()->map(fn ($b) => [
            'id' => 'bkg_' . $b->id,
            'type' => ($b->status instanceof \BackedEnum ? $b->status->value : $b->status) === 'checked_in'
                ? 'checkin'
                : (($b->payment_status instanceof \BackedEnum ? $b->payment_status->value : $b->payment_status) === 'paid' ? 'payment' : 'booking'),
            'title' => ($b->status instanceof \BackedEnum ? $b->status->value : $b->status) === 'checked_in'
                ? 'تسجيل وصول نزيل (Check-In)'
                : "حجز {$b->reference_code}",
            'subtitle' => "{$b->property_name_ar} • {$b->guest_name}",
            'time' => 'مؤخراً',
            'amount' => number_format((float) ($b->total_price ?? 0)) . ' ر.س',
            'status' => $b->status instanceof \BackedEnum ? $b->status->value : $b->status,
            'created_at' => $b->created_at?->toISOString(),
        ]);

        $reviews = Review::latest('created_at')->limit(3)->get()->map(fn ($r) => [
            'id' => 'rev_' . $r->id,
            'type' => 'review',
            'title' => "تقييم جديد ({$r->rating}/5)",
            'subtitle' => ($r->user_name ?? 'نزيل') . (!empty($r->comment) ? ': "' . mb_substr((string) $r->comment, 0, 35) . '"' : ''),
            'time' => 'قبل قليل',
            'status' => 'published',
            'created_at' => $r->created_at?->toISOString(),
        ]);

        $users = User::latest('created_at')->limit(3)->get()->map(fn ($u) => [
            'id' => 'usr_' . $u->id,
            'type' => 'user',
            'title' => 'تسجيل مستخدم جديد',
            'subtitle' => $u->full_name ?: $u->phone,
            'time' => 'اليوم',
            'status' => $u->status,
            'created_at' => $u->created_at?->toISOString(),
        ]);

        return $bookings
            ->concat($reviews)
            ->concat($users)
            ->sortByDesc('created_at')
            ->values()
            ->take(10)
            ->all();
    }

    public function getLiveOccupancyMatrix(): array
    {
        $rooms = Room::with('property:id,name_ar,category_id')->get();
        $activeBookings = Booking::whereIn('status', ['confirmed', 'checked_in'])
            ->whereNotNull('room_id')
            ->get()
            ->groupBy('room_id');

        return $rooms->map(function ($room) use ($activeBookings) {
            $roomBookings = $activeBookings->get($room->id, collect());
            $totalRooms = max(1, (int) ($room->total_rooms ?? 1));
            $occupied = $roomBookings->count();
            $firstBooking = $roomBookings->first();
            $status = $occupied > 0
                ? 'occupied'
                : ($room->is_available ? 'available' : 'maintenance');

            return [
                'id' => $room->id,
                'room_id' => $room->id,
                'roomId' => $room->id,
                'room_name' => $room->name_ar,
                'roomName' => $room->name_ar,
                'property_id' => $room->property_id,
                'propertyId' => $room->property_id,
                'property_name' => $room->property?->name_ar ?? '',
                'propertyName' => $room->property?->name_ar ?? '',
                'category_id' => $room->property?->category_id ?? 'hotel',
                'category' => $room->property?->category_id ?? 'hotel',
                'status' => $status,
                'guestName' => $firstBooking?->guest_name,
                'guest_name' => $firstBooking?->guest_name,
                'price' => (float) ($room->price_per_night ?? 500),
                'checkOutTime' => $firstBooking ? '12:00 م' : null,
                'total_rooms' => $totalRooms,
                'occupied_rooms' => $occupied,
                'is_available' => (bool) $room->is_available && $occupied < $totalRooms,
                'occupancy_percentage' => round(min(100, ($occupied / $totalRooms) * 100), 1),
            ];
        })->values()->all();
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\AnalyticsResource;
use App\Services\AnalyticsService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AnalyticsController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly AnalyticsService $analyticsService
    ) {}

    public function dashboard(): JsonResponse
    {
        $stats = $this->analyticsService->getDashboardStats();

        return $this->successResponse(
            new AnalyticsResource($stats),
            'تم استرجاع الإحصائيات بنجاح'
        );
    }

    public function revenue(Request $request): JsonResponse
    {
        $period = $request->query('period', 'monthly');
        $data = $this->analyticsService->getRevenueData($period);

        return $this->successResponse(
            new AnalyticsResource($data),
            'تم استرجاع بيانات الإيرادات بنجاح'
        );
    }

    public function bookingsByCategory(): JsonResponse
    {
        $data = $this->analyticsService->getBookingsByCategory();

        return $this->successResponse(
            new AnalyticsResource($data),
            'تم استرجاع الحجوزات حسب الفئة بنجاح'
        );
    }

    public function recentActivity(): JsonResponse
    {
        return $this->successResponse(
            $this->analyticsService->getRecentActivityFeed(),
            'تم استرجاع آخر الأنشطة بنجاح'
        );
    }

    public function occupancyMatrix(): JsonResponse
    {
        return $this->successResponse(
            $this->analyticsService->getLiveOccupancyMatrix(),
            'تم استرجاع مصفوفة الإشغال بنجاح'
        );
    }
}

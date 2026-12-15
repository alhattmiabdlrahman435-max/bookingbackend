<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\NotificationResource;
use App\Services\NotificationService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly NotificationService $notificationService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $notifications = $this->notificationService->getUserNotifications($request->user()->id);

        return $this->successResponse(
            NotificationResource::collection($notifications),
            'تم استرجاع الإشعارات بنجاح'
        );
    }

    public function markAsRead(Request $request, string $id): JsonResponse
    {
        $notification = $this->notificationService->markAsRead($request->user()->id, $id);

        return $this->successResponse(
            new NotificationResource($notification),
            'تم تعيين الإشعار كمقروء'
        );
    }

    public function markAllAsRead(Request $request): JsonResponse
    {
        $this->notificationService->markAllAsRead($request->user()->id);

        return $this->successResponse(null, 'تم تعيين جميع الإشعارات كمقروءة');
    }

    public function broadcasts(): JsonResponse
    {
        $broadcasts = $this->notificationService->getBroadcasts();

        return $this->successResponse(
            NotificationResource::collection($broadcasts),
            'تم استرجاع سجل الإشعارات المرسلة بنجاح'
        );
    }

    public function unreadCount(Request $request): JsonResponse
    {
        $count = $this->notificationService->getUnreadCount($request->user()->id);

        return $this->successResponse(['count' => $count], 'تم استرجاع عدد الإشعارات غير المقروءة');
    }

    public function send(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:2000'],
            'target' => ['required_without:target_type', 'nullable', 'string', 'in:all,tier,role,specific,user'],
            'target_type' => ['required_without:target', 'nullable', 'string', 'in:all,tier,role,specific,user'],
            'target_value' => ['nullable', 'string', 'max:255'],
            'target_user_name' => ['nullable', 'string', 'max:255'],
            'target_route' => ['nullable', 'string', 'max:255'],
            'icon' => ['nullable', 'string', 'max:50'],
            'image_url' => ['nullable', 'string', 'max:1000'],
            'tier' => ['nullable', 'string'],
            'role' => ['nullable', 'string'],
            'user_id' => ['nullable', 'uuid'],
            'user_ids' => ['nullable', 'array'],
        ]);

        $targetType = $validated['target_type'] ?? $validated['target'] ?? 'all';
        if ($targetType === 'tier' && empty($validated['tier']) && !empty($validated['target_value'])) {
            $validated['tier'] = $validated['target_value'];
        }
        if ($targetType === 'role' && empty($validated['role']) && !empty($validated['target_value'])) {
            $validated['role'] = $validated['target_value'];
        }
        if ($targetType === 'user' && empty($validated['user_id']) && !empty($validated['target_value'])) {
            $validated['user_id'] = $validated['target_value'];
        }
        if ($targetType === 'specific') {
            $targetType = !empty($validated['user_id']) ? 'user' : 'specific';
        }
        $validated['target_type'] = $targetType;

        $notification = $this->notificationService->sendToUsers($validated);

        return $this->successResponse(
            new NotificationResource($notification),
            'تم إرسال الإشعارات بنجاح',
            201
        );
    }

    public function stats(): JsonResponse
    {
        return $this->successResponse(
            $this->notificationService->getStats(),
            'تم استرجاع إحصائيات الإشعارات بنجاح'
        );
    }

    public function destroy(string $id): JsonResponse
    {
        $this->notificationService->delete($id);

        return $this->successResponse(null, 'تم حذف الإشعار بنجاح');
    }
}

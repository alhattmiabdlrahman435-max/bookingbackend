<?php

declare(strict_types=1);

namespace App\Services;

use App\Jobs\SendPushNotification;
use App\Models\NotificationModel;
use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;

class NotificationService
{
    public function getUserNotifications(string $userId): Collection
    {
        return UserNotification::where('user_id', $userId)
            ->latest('created_at')
            ->get();
    }

    public function markAsRead(string $userId, string $notificationId): UserNotification
    {
        $notification = UserNotification::where('user_id', $userId)
            ->where('id', $notificationId)
            ->firstOrFail();

        $notification->update(['is_read' => true]);

        return $notification;
    }

    public function markAllAsRead(string $userId): void
    {
        UserNotification::where('user_id', $userId)
            ->where('is_read', false)
            ->update(['is_read' => true]);
    }

    public function getBroadcasts(): Collection
    {
        return NotificationModel::latest('created_at')->get();
    }

    public function getUnreadCount(string $userId): int
    {
        return UserNotification::where('user_id', $userId)
            ->where('is_read', false)
            ->count();
    }

    public function sendToUsers(array $data): NotificationModel
    {
        $targetType = $data['target_type'] ?? $data['target'] ?? 'all';
        $targetValue = $data['target_value'] ?? null;
        $targetUserName = $data['target_user_name'] ?? null;
        $targetRoute = $data['target_route'] ?? '/notifications';
        $icon = $data['icon'] ?? 'Bell';
        $imageUrl = $data['image_url'] ?? null;

        $query = User::query();

        if ($targetType === 'tier' && !empty($data['tier'])) {
            $targetValue = $data['tier'];
            $query->where('loyalty_tier', $data['tier']);
        } elseif ($targetType === 'role' && !empty($data['role'])) {
            $targetValue = $data['role'];
            $query->where('role', $data['role']);
        } elseif ($targetType === 'user' && !empty($data['user_id'])) {
            $targetValue = $data['user_id'];
            $query->where('id', $data['user_id']);
        } elseif (!empty($data['user_ids'])) {
            $query->whereIn('id', $data['user_ids']);
        }

        $users = $query->get();
        $recipientsCount = $users->count();

        $notification = NotificationModel::create([
            'id' => Str::uuid()->toString(),
            'title' => $data['title'],
            'body' => $data['body'],
            'target_type' => $targetType,
            'target_value' => $targetValue,
            'target_user_name' => $targetUserName,
            'target_route' => $targetRoute,
            'icon' => $icon,
            'image_url' => $imageUrl,
            'recipients_count' => $recipientsCount,
            'successful_count' => $recipientsCount,
            'failed_count' => 0,
            'status' => 'sent',
        ]);

        $userNotifications = [];
        $now = now();

        foreach ($users as $user) {
            $userNotifications[] = [
                'id' => Str::uuid()->toString(),
                'user_id' => $user->id,
                'notification_id' => $notification->id,
                'title' => $data['title'],
                'body' => $data['body'],
                'target_route' => $targetRoute,
                'icon' => $icon,
                'image_url' => $imageUrl,
                'is_read' => false,
                'created_at' => $now,
            ];

            // Dispatch FCM push notification
            dispatch(new SendPushNotification(
                $user->id,
                $data['title'],
                $data['body'],
                ['target_route' => $targetRoute, 'notification_id' => $notification->id]
            ));
        }

        foreach (array_chunk($userNotifications, 200) as $chunk) {
            UserNotification::insert($chunk);
        }

        return $notification;
    }

    public function delete(string $id): void
    {
        $notification = NotificationModel::findOrFail($id);
        $notification->delete();
    }

    public function getStats(): array
    {
        $totalSent = (int) (NotificationModel::sum('recipients_count') ?? 0);
        $totalDelivered = (int) (NotificationModel::sum('successful_count') ?? 0);
        $broadcastsCount = NotificationModel::where('target_type', 'all')->count();
        $activeFcmUsers = User::whereNotNull('fcm_token')
            ->where('fcm_token', '!=', '')
            ->count();

        $totalRecords = NotificationModel::count();

        return [
            'total_sent' => $totalSent > 0 ? $totalSent : $totalRecords,
            'totalSent' => $totalSent > 0 ? $totalSent : $totalRecords,
            'total_delivered' => $totalDelivered > 0 ? $totalDelivered : $totalRecords,
            'totalDelivered' => $totalDelivered > 0 ? $totalDelivered : $totalRecords,
            'active_fcm_users' => $activeFcmUsers,
            'activeFcmUsers' => $activeFcmUsers,
            'broadcasts_count' => $broadcastsCount,
            'broadcastsCount' => $broadcastsCount,
        ];
    }
}

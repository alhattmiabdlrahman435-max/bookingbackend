<?php

declare(strict_types=1);

namespace App\Enums;

enum BookingStatus: string
{
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case CheckedIn = 'checked_in';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
    case Refunded = 'refunded';

    public function label(): string
    {
        return match($this) {
            self::Pending => 'قيد الانتظار',
            self::Confirmed => 'مؤكد',
            self::CheckedIn => 'تم تسجيل الدخول',
            self::Completed => 'مكتمل',
            self::Cancelled => 'ملغى',
            self::Refunded => 'مسترد',
        };
    }

    public function isActive(): bool
    {
        return in_array($this, [self::Pending, self::Confirmed, self::CheckedIn]);
    }
}

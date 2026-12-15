<?php

declare(strict_types=1);

namespace App\Enums;

enum LoyaltyTier: string
{
    case Bronze = 'bronze';
    case Silver = 'silver';
    case Gold = 'gold';
    case Platinum = 'platinum';

    public function requiredPoints(): int
    {
        return match($this) {
            self::Bronze => 0,
            self::Silver => 1000,
            self::Gold => 5000,
            self::Platinum => 15000,
        };
    }
}

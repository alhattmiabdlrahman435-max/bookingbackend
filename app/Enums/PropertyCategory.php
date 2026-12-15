<?php

declare(strict_types=1);

namespace App\Enums;

enum PropertyCategory: string
{
    case Hotel = 'hotel';
    case Chalet = 'chalet';
    case Farm = 'farm';
    case Hall = 'hall';
    case Villa = 'villa';
    case Apartment = 'apartment';
    case Resort = 'resort';
    case Pool = 'pool';
    case Restaurant = 'restaurant';
    case Cafe = 'cafe';
    case Park = 'park';
    case Camp = 'camp';
    case Tayramana = 'tayramana';

    public function labelAr(): string
    {
        return match($this) {
            self::Hotel => 'فندق',
            self::Chalet => 'شاليه',
            self::Farm => 'مزرعة',
            self::Hall => 'قاعة',
            self::Villa => 'فيلا',
            self::Apartment => 'شقة',
            self::Resort => 'منتجع',
            self::Pool => 'مسبح',
            self::Restaurant => 'مطعم',
            self::Cafe => 'مقهى',
            self::Park => 'حديقة',
            self::Camp => 'مخيم',
            self::Tayramana => 'طيرمانة',
        };
    }
}

<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Amenity;
use App\Models\AppSetting;
use App\Models\Banner;
use App\Models\Category;
use App\Models\City;
use App\Models\Coupon;
use App\Models\Property;
use App\Models\Room;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class NazeelSeeder extends Seeder
{
    public function run(): void
    {
        AppSetting::firstOrCreate(
            ['id' => 'general'],
            [
                'platform_name' => 'نزيل - منصة الحجوزات الفندقية',
                'default_currency' => 'SAR',
                'vat_rate' => '0%',
                'tourism_tax_rate' => '0%',
                'enable_apple_pay' => true,
                'enable_credit_card' => true,
                'enable_stc_pay' => true,
                'enable_bank_transfer' => false,
                'enable_jeeb' => true,
                'enable_kuraimi' => true,
                'enable_pay_on_arrival' => true,
                'notify_new_booking' => true,
                'notify_cancellation' => true,
                'weekly_financial_report' => false,
                'min_app_version' => '1.0.0',
                'maintenance_mode' => false,
            ]
        );

        $categories = [
            ['id' => 'hotel', 'key' => 'hotel', 'name_ar' => 'فنادق', 'name_en' => 'Hotels', 'description_ar' => 'فنادق وأجنحة فندقية فاخرة', 'icon_name' => 'hotel', 'color' => '#00E5FF', 'is_active' => true],
            ['id' => 'chalet', 'key' => 'chalet', 'name_ar' => 'شاليهات', 'name_en' => 'Chalets', 'description_ar' => 'شاليهات واستراحات راقية للمناسبات والعائلات', 'icon_name' => 'chalet', 'color' => '#D4AF37', 'is_active' => true],
            ['id' => 'tayramana', 'key' => 'tayramana', 'name_ar' => 'طيرمانات', 'name_en' => 'Tayramanas', 'description_ar' => 'طيرمانات صنعانية وإطلالات بانورامية أصيلة', 'icon_name' => 'tayramana', 'color' => '#10B981', 'is_active' => true],
            ['id' => 'farm', 'key' => 'farm', 'name_ar' => 'مزارع', 'name_en' => 'Farms', 'description_ar' => 'مزارع ريفية هادئة وجلسات طبيعية', 'icon_name' => 'farm', 'color' => '#F59E0B', 'is_active' => true],
            ['id' => 'hall', 'key' => 'hall', 'name_ar' => 'قاعات', 'name_en' => 'Halls', 'description_ar' => 'قاعات احتفالات ومؤتمرات مجهزة بالكامل', 'icon_name' => 'hall', 'color' => '#8B5CF6', 'is_active' => true],
            ['id' => 'villa', 'key' => 'villa', 'name_ar' => 'فلل', 'name_en' => 'Villas', 'description_ar' => 'فلل سكنية خاصة ومستقلة', 'icon_name' => 'villa', 'color' => '#EC4899', 'is_active' => true],
            ['id' => 'apartment', 'key' => 'apartment', 'name_ar' => 'شقق مفروشة', 'name_en' => 'Apartments', 'description_ar' => 'شقق فندقية مجهزة بجميع وسائل الراحة', 'icon_name' => 'apartment', 'color' => '#3B82F6', 'is_active' => true],
        ];

        foreach ($categories as $cat) {
            Category::firstOrCreate(['id' => $cat['id']], $cat);
        }

        $cities = [
            ['id' => 'makkah', 'name_ar' => 'مكة المكرمة', 'name_en' => 'Makkah', 'country' => 'السعودية', 'region' => 'منطقة مكة', 'image_url' => 'https://images.unsplash.com/photo-1590490360182-c33d57733427?auto=format&fit=crop&q=80', 'description_ar' => 'أطهر بقاع الأرض وفنادق الحرم المكي الشريف', 'is_popular_destination' => true, 'latitude' => 21.4225, 'longitude' => 39.8262],
            ['id' => 'riyadh', 'name_ar' => 'الرياض', 'name_en' => 'Riyadh', 'country' => 'السعودية', 'region' => 'منطقة الرياض', 'image_url' => 'https://images.unsplash.com/photo-1566073771259-6a8506099945?auto=format&fit=crop&q=80', 'description_ar' => 'عاصمة الفخامة والفعاليات والأبراج العالمية', 'is_popular_destination' => true, 'latitude' => 24.7136, 'longitude' => 46.6753],
            ['id' => 'sanaa', 'name_ar' => 'صنعاء', 'name_en' => 'Sanaa', 'country' => 'اليمن', 'region' => 'أمانة العاصمة', 'image_url' => 'https://images.unsplash.com/photo-1578895210405-907db486c111?auto=format&fit=crop&q=80', 'description_ar' => 'مدينة التاريخ والسامقة والطيرمانات التراثية', 'is_popular_destination' => true, 'latitude' => 15.3694, 'longitude' => 44.1910],
            ['id' => 'jeddah', 'name_ar' => 'جدة', 'name_en' => 'Jeddah', 'country' => 'السعودية', 'region' => 'منطقة مكة', 'image_url' => 'https://images.unsplash.com/photo-1582719508461-905c673771fd?auto=format&fit=crop&q=80', 'description_ar' => 'عروس البحر الأحمر والمنتجعات البحرية', 'is_popular_destination' => true, 'latitude' => 21.5433, 'longitude' => 39.1728],
            ['id' => 'aden', 'name_ar' => 'عدن', 'name_en' => 'Aden', 'country' => 'اليمن', 'region' => 'محافظة عدن', 'image_url' => 'https://images.unsplash.com/photo-1540555700478-4be289fbecef?auto=format&fit=crop&q=80', 'description_ar' => 'شواطئ ساحلية ومنتجعات سياحية خلابة', 'is_popular_destination' => true, 'latitude' => 12.7855, 'longitude' => 45.0187],
        ];

        foreach ($cities as $city) {
            City::firstOrCreate(['id' => $city['id']], $city);
        }

        $amenities = [
            ['id' => 'wifi', 'name_ar' => 'واي فاي فائق السرعة', 'name_en' => 'High-Speed Wi-Fi', 'icon_name' => 'wifi', 'category' => 'tech'],
            ['id' => 'pool', 'name_ar' => 'مسبح خاص / مشترك', 'name_en' => 'Swimming Pool', 'icon_name' => 'pool', 'category' => 'leisure'],
            ['id' => 'parking', 'name_ar' => 'مواقف سيارات مجانية', 'name_en' => 'Free Parking', 'icon_name' => 'local_parking', 'category' => 'service'],
            ['id' => 'breakfast', 'name_ar' => 'إفطار مجاني', 'name_en' => 'Free Breakfast', 'icon_name' => 'free_breakfast', 'category' => 'dining'],
            ['id' => 'gym', 'name_ar' => 'مركز لياقة بدنية', 'name_en' => 'Fitness Center', 'icon_name' => 'fitness_center', 'category' => 'health'],
            ['id' => 'prayer_room', 'name_ar' => 'مصلّى وسجادة صلاة', 'name_en' => 'Prayer Room & Mat', 'icon_name' => 'mosque', 'category' => 'spiritual'],
            ['id' => 'halal_food', 'name_ar' => 'طعام حلال معتمد', 'name_en' => 'Certified Halal Dining', 'icon_name' => 'restaurant', 'category' => 'dining'],
            ['id' => 'spa', 'name_ar' => 'سبا وجاكوزي فاخر', 'name_en' => 'Luxury Spa & Jacuzzi', 'icon_name' => 'spa', 'category' => 'health'],
            ['id' => 'vr_tour', 'name_ar' => 'جولة افتراضية 360', 'name_en' => '360 Virtual Tour', 'icon_name' => 'view_in_ar', 'category' => 'tech'],
        ];

        foreach ($amenities as $amenity) {
            Amenity::firstOrCreate(['id' => $amenity['id']], $amenity);
        }

        $adminEmail = env('SEED_ADMIN_EMAIL', 'admin@nazeel.app');
        $adminPassword = env('SEED_ADMIN_PASSWORD', 'ChangeMeInProduction123!');

        $admin = User::firstOrCreate(
            ['email' => $adminEmail],
            [
                'id' => '00000000-0000-0000-0000-000000000001',
                'full_name' => 'مدير منصة نزيل',
                'phone' => '967771234567',
                'password' => Hash::make($adminPassword),
                'role' => 'admin',
                'status' => 'active',
                'loyalty_tier' => 'gold',
                'loyalty_points' => 1540,
                'is_profile_completed' => true,
            ]
        );

        $owner = User::firstOrCreate(
            ['email' => 'owner@raffles.com'],
            [
                'id' => '00000000-0000-0000-0000-000000000003',
                'full_name' => 'شركة الفخامة لإدارة الفنادق',
                'phone' => '966509876543',
                'password' => Hash::make($adminPassword),
                'role' => 'owner',
                'status' => 'active',
                'loyalty_tier' => 'bronze',
                'loyalty_points' => 0,
                'is_profile_completed' => true,
            ]
        );

        $properties = [
            [
                'id' => '11111111-1111-1111-1111-111111111111',
                'name_ar' => 'فندق قصر مكة رافلز',
                'name_en' => 'Raffles Makkah Palace',
                'category_id' => 'hotel',
                'description_ar' => 'تجربة إقامة ملكية استثنائية بإطلالة مباشرة وخلابة على المسجد الحرام والكعبة المشرفة.',
                'description_en' => 'An extraordinary royal accommodation with direct breathtaking views of the Holy Kaaba.',
                'city_id' => 'makkah',
                'city_name' => 'مكة المكرمة',
                'address' => 'وقف الملك عبدالعزيز، أبراج البيت، الحرم المكي',
                'latitude' => 21.4187,
                'longitude' => 39.8256,
                'base_price' => 1500.00,
                'discount_percentage' => 15,
                'rating' => 4.9,
                'reviews_count' => 128,
                'image_urls' => [
                    'https://images.unsplash.com/photo-1590490360182-c33d57733427?auto=format&fit=crop&q=80',
                    'https://images.unsplash.com/photo-1582719508461-905c673771fd?auto=format&fit=crop&q=80',
                ],
                'owner_id' => $owner->id,
                'owner_name' => $owner->full_name,
                'is_halal' => true,
                'is_sustainable' => true,
                'has_free_cancellation' => true,
                'has_breakfast' => true,
                'has_virtual_tour' => true,
                'amenities' => ['wifi', 'breakfast', 'prayer_room', 'halal_food', 'spa', 'vr_tour'],
                'is_active' => true,
            ],
            [
                'id' => '22222222-2222-2222-2222-222222222222',
                'name_ar' => 'فندق الريتز كارلتون الرياض',
                'name_en' => 'The Ritz-Carlton Riyadh',
                'category_id' => 'hotel',
                'description_ar' => 'أيقونة الضيافة الفاخرة في قلب العاصمة مع حدائق غنّاء وأجنحة فخمة.',
                'description_en' => 'Iconic luxury hospitality in the heart of Riyadh with lush gardens.',
                'city_id' => 'riyadh',
                'city_name' => 'الرياض',
                'address' => 'طريق مكة المكرمة، حي الهدا، الرياض',
                'latitude' => 24.6658,
                'longitude' => 46.6294,
                'base_price' => 1200.00,
                'discount_percentage' => 0,
                'rating' => 4.8,
                'reviews_count' => 94,
                'image_urls' => [
                    'https://images.unsplash.com/photo-1566073771259-6a8506099945?auto=format&fit=crop&q=80',
                ],
                'owner_id' => $owner->id,
                'owner_name' => $owner->full_name,
                'is_halal' => true,
                'is_sustainable' => true,
                'has_free_cancellation' => true,
                'has_breakfast' => true,
                'has_virtual_tour' => true,
                'amenities' => ['wifi', 'pool', 'parking', 'gym', 'spa'],
                'is_active' => true,
            ],
            [
                'id' => '33333333-3333-3333-3333-333333333333',
                'name_ar' => 'فندق موفنبيك صنعاء الفاخر',
                'name_en' => 'Movenpick Hotel Sanaa',
                'category_id' => 'hotel',
                'description_ar' => 'فندق فاخر يجمع بين الأصالة والعصرية مع إطلالات ساحرة ومرافق استثنائية راقية.',
                'description_en' => 'A luxury hotel combining authentic heritage and modern luxury with stunning views.',
                'city_id' => 'sanaa',
                'city_name' => 'صنعاء',
                'address' => 'صنعاء القديمة، حارة القاسمي',
                'latitude' => 15.3533,
                'longitude' => 44.2144,
                'base_price' => 350.00,
                'discount_percentage' => 10,
                'rating' => 4.95,
                'reviews_count' => 67,
                'image_urls' => [
                    'https://images.unsplash.com/photo-1578895210405-907db486c111?auto=format&fit=crop&q=80',
                ],
                'owner_id' => $admin->id,
                'owner_name' => $admin->full_name,
                'is_halal' => true,
                'is_sustainable' => true,
                'has_free_cancellation' => true,
                'has_breakfast' => true,
                'has_virtual_tour' => true,
                'amenities' => ['wifi', 'prayer_room', 'halal_food', 'vr_tour'],
                'is_active' => true,
            ],
        ];

        foreach ($properties as $prop) {
            Property::firstOrCreate(['id' => $prop['id']], $prop);
        }

        $rooms = [
            [
                'id' => '44444444-4444-4444-4444-444444444441',
                'property_id' => '11111111-1111-1111-1111-111111111111',
                'name_ar' => 'جناح ملكي بإطلالة كاملة على الكعبة',
                'name_en' => 'Royal Kaaba View Suite',
                'description_ar' => 'جناح فسيح يحتوي على صالون استقبال فخم وسرير كينغ بإطلالة مباشرة على صحن الطواف.',
                'description_en' => 'Spacious suite with king bed and panoramic view of the Holy Kaaba.',
                'price_per_night' => 1500.00,
                'max_guests' => 2,
                'max_children' => 1,
                'bed_type' => 'King Bed',
                'room_size_sq_m' => 85.00,
                'is_available' => true,
                'remaining_rooms' => 3,
                'total_rooms' => 5,
                'is_high_demand' => true,
            ],
            [
                'id' => '44444444-4444-4444-4444-444444444442',
                'property_id' => '11111111-1111-1111-1111-111111111111',
                'name_ar' => 'غرفة ديلوكس بإطلالة على الحرم',
                'name_en' => 'Deluxe Haram View Room',
                'description_ar' => 'غرفة أنيقة مع سريرين مفردين وحمام رخامي متكامل.',
                'description_en' => 'Elegant twin-bed room with Haram view.',
                'price_per_night' => 950.00,
                'max_guests' => 2,
                'max_children' => 0,
                'bed_type' => 'Twin Beds',
                'room_size_sq_m' => 45.00,
                'is_available' => true,
                'remaining_rooms' => 7,
                'total_rooms' => 10,
                'is_high_demand' => false,
            ],
        ];

        foreach ($rooms as $room) {
            Room::firstOrCreate(['id' => $room['id']], $room);
        }

        $banners = [
            [
                'id' => '55555555-5555-5555-5555-555555555551',
                'title_ar' => 'عروض الصيف الحصرية 2026',
                'title_en' => 'Exclusive Summer Offers 2026',
                'subtitle_ar' => 'خصم يصل إلى 25% على أفخم الفنادق والشاليهات',
                'subtitle_en' => 'Up to 25% off on luxury hotels & chalets',
                'promo_code' => 'SUMMER26',
                'discount_percentage' => 25,
                'image_url' => 'https://images.unsplash.com/photo-1566073771259-6a8506099945?auto=format&fit=crop&q=80',
                'bg_gradient' => 'from-blue-600 to-indigo-950',
                'target_type' => 'category',
                'target_value' => 'hotel',
                'is_active' => true,
                'position' => 1,
            ],
            [
                'id' => '55555555-5555-5555-5555-555555555552',
                'title_ar' => 'طيرمانات صنعاء القديمة',
                'title_en' => 'Authentic Tayramanas of Sanaa',
                'subtitle_ar' => 'عِش سحر التراث اليمني الأصيل مع إطلالات ساحرة',
                'subtitle_en' => 'Experience Yemeni heritage with breathtaking panoramic views',
                'promo_code' => 'SANAA15',
                'discount_percentage' => 15,
                'image_url' => 'https://images.unsplash.com/photo-1578895210405-907db486c111?auto=format&fit=crop&q=80',
                'bg_gradient' => 'from-amber-600 to-orange-950',
                'target_type' => 'category',
                'target_value' => 'tayramana',
                'is_active' => true,
                'position' => 2,
            ],
        ];

        foreach ($banners as $banner) {
            Banner::firstOrCreate(['id' => $banner['id']], $banner);
        }

        $coupons = [
            ['code' => 'SAVE15', 'discount_percentage' => 15.00, 'max_discount_amount' => 500.00, 'min_booking_amount' => 300.00, 'is_active' => true],
            ['code' => 'WELCOME10', 'discount_percentage' => 10.00, 'max_discount_amount' => 250.00, 'min_booking_amount' => 200.00, 'is_active' => true],
            ['code' => 'VIP2026', 'discount_percentage' => 20.00, 'max_discount_amount' => 1000.00, 'min_booking_amount' => 1000.00, 'is_active' => true],
        ];

        foreach ($coupons as $coupon) {
            Coupon::firstOrCreate(['code' => $coupon['code']], $coupon);
        }
    }
}

<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Banner;
use App\Models\Booking;
use App\Models\Category;
use App\Models\City;
use App\Models\NotificationModel;
use App\Models\Property;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Tests\TestCase;

class DashboardAdminCrudTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $guest;
    private Property $property;
    private Room $room;

    protected function setUp(): void
    {
        parent::setUp();

        Category::create([
            'id' => 'hotel',
            'key' => 'hotel',
            'name_ar' => 'فنادق',
            'name_en' => 'Hotels',
            'is_active' => true,
        ]);

        City::create([
            'id' => 'aden',
            'name_ar' => 'عدن',
            'name_en' => 'Aden',
            'is_popular_destination' => true,
        ]);

        $this->admin = User::factory()->create([
            'role' => 'admin',
            'email' => 'admin-dash@nazeel.app',
        ]);

        $this->guest = User::factory()->create([
            'role' => 'guest',
            'email' => 'guest-dash@nazeel.app',
        ]);

        $this->property = Property::create([
            'id' => (string) Str::uuid(),
            'name_ar' => 'فندق عدن',
            'name_en' => 'Aden Hotel',
            'description_ar' => 'وصف الفندق',
            'category_id' => 'hotel',
            'city_id' => 'aden',
            'city_name' => 'عدن',
            'address' => 'المعلا',
            'latitude' => 12.7855,
            'longitude' => 45.0187,
            'base_price' => 400,
            'owner_id' => $this->admin->id,
            'is_active' => true,
        ]);

        $this->room = Room::create([
            'id' => (string) Str::uuid(),
            'property_id' => $this->property->id,
            'name_ar' => 'جناح بحري',
            'name_en' => 'Sea Suite',
            'price_per_night' => 550,
            'is_available' => true,
            'total_rooms' => 5,
            'remaining_rooms' => 5,
            'booked_rooms' => 0,
        ]);
    }

    public function test_admin_can_list_all_rooms_and_non_admin_is_forbidden(): void
    {
        $this->actingAs($this->guest, 'sanctum')
            ->getJson('/api/v1/rooms')
            ->assertStatus(403);

        $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/v1/rooms')
            ->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.0.id', $this->room->id);
    }

    public function test_admin_can_create_user_and_update_and_delete_booking(): void
    {
        $createUser = $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/v1/users', [
                'full_name' => 'نزيل جديد',
                'email' => 'created-user@nazeel.app',
                'phone' => '+967771112233',
                'role' => 'owner',
                'loyalty_tier' => 'gold',
                'loyalty_points' => 500,
            ]);

        $createUser->assertStatus(201)
            ->assertJsonPath('data.role', 'owner')
            ->assertJsonPath('data.loyalty_tier', 'gold');

        $booking = Booking::create([
            'id' => (string) Str::uuid(),
            'reference_code' => 'NZ-9090',
            'property_id' => $this->property->id,
            'property_name_ar' => $this->property->name_ar,
            'property_category' => 'hotel',
            'room_id' => $this->room->id,
            'guest_id' => $this->guest->id,
            'guest_name' => 'أحمد',
            'guest_phone' => '967770001112',
            'check_in_date' => '2026-12-20',
            'check_out_date' => '2026-12-22',
            'number_of_nights' => 2,
            'total_price' => 1100,
            'payment_method' => 'mada',
            'payment_status' => 'pending',
            'status' => 'pending',
        ]);

        $this->actingAs($this->admin, 'sanctum')
            ->putJson("/api/v1/bookings/{$booking->id}", [
                'guest_name' => 'أحمد المعدل',
                'payment_status' => 'paid',
                'status' => 'confirmed',
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.guest_name', 'أحمد المعدل')
            ->assertJsonPath('data.status', 'confirmed');

        $this->actingAs($this->admin, 'sanctum')
            ->deleteJson("/api/v1/bookings/{$booking->id}")
            ->assertStatus(200);

        $this->assertDatabaseMissing('bookings', ['id' => $booking->id]);
    }

    public function test_admin_notification_send_stats_and_delete_work_together(): void
    {
        $sendRes = $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/v1/notifications/send', [
                'title' => 'إشعار اختبار',
                'body' => 'محتوى الإشعار',
                'target_type' => 'all',
            ]);

        $sendRes->assertStatus(201)
            ->assertJsonPath('data.title', 'إشعار اختبار');

        $notifId = (string) $sendRes->json('data.id');
        $this->assertNotEmpty($notifId);

        $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/v1/notifications/stats')
            ->assertStatus(200)
            ->assertJsonPath('success', true);

        $this->actingAs($this->admin, 'sanctum')
            ->deleteJson("/api/v1/notifications/{$notifId}")
            ->assertStatus(200);

        $this->assertNull(NotificationModel::find($notifId));
    }

    public function test_detailed_properties_and_occupancy_matrix_include_dashboard_fields(): void
    {
        $this->getJson('/api/v1/properties?detailed=1')
            ->assertStatus(200)
            ->assertJsonPath('data.data.0.latitude', 12.7855)
            ->assertJsonPath('data.data.0.description_ar', 'وصف الفندق');

        $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/v1/analytics/occupancy-matrix')
            ->assertStatus(200)
            ->assertJsonPath('data.0.status', 'available')
            ->assertJsonPath('data.0.price', 550);
    }

    public function test_banners_and_settings_endpoints_succeed_across_database_cache_hits(): void
    {
        config(['cache.default' => 'database']);
        Cache::clear();

        Banner::create([
            'id' => (string) Str::uuid(),
            'title_ar' => 'عرض الصيف',
            'image_url' => 'https://example.com/banner.jpg',
            'is_active' => true,
            'position' => 1,
        ]);

        // First call populates database cache; second call unserializes with serializable_classes=false
        $this->getJson('/api/v1/banners')->assertStatus(200)->assertJsonPath('data.0.title_ar', 'عرض الصيف');
        $this->getJson('/api/v1/banners')->assertStatus(200)->assertJsonPath('data.0.title_ar', 'عرض الصيف');

        $this->getJson('/api/v1/settings')->assertStatus(200)->assertJsonPath('data.default_currency', 'SAR');
        $this->getJson('/api/v1/settings')->assertStatus(200)->assertJsonPath('data.default_currency', 'SAR');
    }

    public function test_analytics_dashboard_returns_live_hospitality_kpis(): void
    {
        Cache::clear();

        $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/v1/analytics/dashboard')
            ->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    'total_revenue',
                    'total_bookings',
                    'active_bookings',
                    'confirmed_bookings',
                    'cancelled_bookings',
                    'paid_bookings',
                    'total_rooms',
                    'categories_count',
                    'occupancy_rate',
                    'cancellation_rate',
                    'adr',
                    'revpar',
                    'monthly_growth',
                ],
            ]);
    }

    public function test_trusted_proxy_headers_resolve_client_ip_and_https(): void
    {
        $response = $this->withHeaders([
            'X-Forwarded-For' => '203.0.113.42',
            'X-Forwarded-Proto' => 'https',
            'X-Forwarded-Host' => 'api.nazeel.test',
        ])->getJson('/api/v1/health');

        $response->assertStatus(200);
        $this->assertTrue(request()->isSecure());
        $this->assertSame('203.0.113.42', request()->ip());
    }

    public function test_neon_postgres_connector_appends_endpoint_option_without_breaking_pdo_options(): void
    {
        $connector = app('db.connector.pgsql');
        $this->assertInstanceOf(\App\Database\NeonPostgresConnector::class, $connector);

        $method = new \ReflectionMethod($connector, 'getDsn');
        $method->setAccessible(true);

        $neonDsn = $method->invoke($connector, [
            'host' => 'ep-demo-123-pooler.c-10.eu-central-1.aws.neon.tech',
            'database' => 'neondb',
            'sslmode' => 'require',
        ]);
        $this->assertStringContainsString('options=endpoint=ep-demo-123', $neonDsn);

        $localDsn = $method->invoke($connector, [
            'host' => '127.0.0.1',
            'database' => 'nazeel',
        ]);
        $this->assertStringNotContainsString('options=endpoint=', $localDsn);

        $sanitized = $connector->getOptions(['options' => 'endpoint=ep-demo-123']);
        $this->assertIsArray($sanitized);
    }
}

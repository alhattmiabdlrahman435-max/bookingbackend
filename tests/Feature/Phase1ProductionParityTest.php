<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Category;
use App\Models\City;
use App\Models\Coupon;
use App\Models\Property;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class Phase1ProductionParityTest extends TestCase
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
            'id' => 'tayramana',
            'key' => 'tayramana',
            'name_ar' => 'طيرمانات',
            'name_en' => 'Tayramanas',
            'is_active' => true,
        ]);

        City::create([
            'id' => 'sanaa',
            'name_ar' => 'صنعاء',
            'name_en' => 'Sanaa',
            'is_popular_destination' => true,
        ]);

        $this->admin = User::factory()->create([
            'role' => 'admin',
            'email' => 'admin@nazeel.app',
        ]);

        $this->guest = User::factory()->create([
            'role' => 'guest',
            'email' => 'guest@nazeel.app',
        ]);

        $this->property = Property::create([
            'id' => (string) Str::uuid(),
            'name_ar' => 'طيرمانة القصر',
            'name_en' => 'Al-Qasr Tayramana',
            'category_id' => 'tayramana',
            'city_id' => 'sanaa',
            'city_name' => 'صنعاء',
            'address' => 'صنعاء القديمة',
            'latitude' => 15.3694,
            'longitude' => 44.1910,
            'base_price' => 400,
            'discount_percentage' => 15,
            'is_active' => true,
        ]);

        $this->room = Room::create([
            'id' => (string) Str::uuid(),
            'property_id' => $this->property->id,
            'name_ar' => 'طيرمانة بانورامية',
            'price_per_night' => 400,
            'total_rooms' => 1,
            'remaining_rooms' => 1,
            'is_available' => true,
        ]);
    }

    public function test_health_and_settings_endpoints_work(): void
    {
        $this->getJson('/api/v1/health')
            ->assertStatus(200)
            ->assertJson(['status' => 'ok']);

        $this->getJson('/api/v1/settings')
            ->assertStatus(200)
            ->assertJsonPath('data.id', 'general');

        $this->actingAs($this->guest)
            ->putJson('/api/v1/settings', ['default_currency' => 'USD'])
            ->assertStatus(403);

        $this->actingAs($this->admin)
            ->putJson('/api/v1/settings', ['default_currency' => 'YER', 'vat_rate' => '5%'])
            ->assertStatus(200)
            ->assertJsonPath('data.default_currency', 'YER');
    }

    public function test_laravel_storage_upload_replaces_supabase_with_role_guards(): void
    {
        Storage::fake('public');

        // Guest can upload own avatar
        $avatarRes = $this->actingAs($this->guest)->postJson('/api/v1/upload', [
            'file' => UploadedFile::fake()->image('avatar.jpg'),
            'bucket' => 'avatars',
        ]);
        $avatarRes->assertStatus(201)->assertJsonStructure(['data' => ['url']]);

        // Guest cannot upload to admin buckets
        $this->actingAs($this->guest)->postJson('/api/v1/upload', [
            'file' => UploadedFile::fake()->image('banner.jpg'),
            'bucket' => 'banners',
        ])->assertStatus(403);

        // Admin can upload property images and user avatar
        $this->actingAs($this->admin)->postJson('/api/v1/upload', [
            'file' => UploadedFile::fake()->image('banner.png'),
            'bucket' => 'banners',
        ])->assertStatus(201);

        $propUpload = $this->actingAs($this->admin)->postJson("/api/v1/properties/{$this->property->id}/images", [
            'images' => [UploadedFile::fake()->image('prop1.jpg')],
        ]);
        $propUpload->assertStatus(200);
        $this->assertNotEmpty($propUpload->json('data.image_urls'));
    }

    public function test_favorites_toggle_works_with_composite_primary_key(): void
    {
        $addRes = $this->actingAs($this->guest)->postJson('/api/v1/favorites', [
            'property_id' => $this->property->id,
        ]);
        $addRes->assertStatus(200)
            ->assertJsonPath('data.action', 'added')
            ->assertJsonPath('data.is_favorited', true);

        $this->actingAs($this->guest)->getJson('/api/v1/favorites')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data');

        $removeRes = $this->actingAs($this->guest)->postJson('/api/v1/favorites', [
            'property_id' => $this->property->id,
        ]);
        $removeRes->assertStatus(200)
            ->assertJsonPath('data.action', 'removed')
            ->assertJsonPath('data.is_favorited', false);
    }

    public function test_booking_starts_pending_prevents_overbooking_and_admin_can_manage(): void
    {
        $checkIn = now()->addDays(5)->format('Y-m-d');
        $checkOut = now()->addDays(7)->format('Y-m-d');

        $first = $this->actingAs($this->guest)->postJson('/api/v1/bookings', [
            'property_id' => $this->property->id,
            'room_id' => $this->room->id,
            'check_in_date' => $checkIn,
            'check_out_date' => $checkOut,
            'payment_method' => 'jeeb',
        ]);

        $first->assertStatus(201)
            ->assertJsonPath('data.payment_status', 'pending')
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.payment_method', 'jeeb');

        $bookingId = $first->json('data.id');

        // Overlapping booking on single-unit room must fail
        $second = $this->actingAs($this->guest)->postJson('/api/v1/bookings', [
            'property_id' => $this->property->id,
            'room_id' => $this->room->id,
            'check_in_date' => $checkIn,
            'check_out_date' => $checkOut,
            'payment_method' => 'kuraimi',
        ]);
        $second->assertStatus(400);

        // Admin enum role check previously broke these routes
        $this->actingAs($this->admin)->getJson("/api/v1/bookings/{$bookingId}")->assertStatus(200);
        $this->actingAs($this->admin)->getJson('/api/v1/bookings')->assertStatus(200);
        $this->actingAs($this->admin)->getJson("/api/v1/payments/{$bookingId}/status")->assertStatus(200);

        $this->actingAs($this->admin)->putJson("/api/v1/bookings/{$bookingId}/status", [
            'status' => 'confirmed',
        ])->assertStatus(200)->assertJsonPath('data.status', 'confirmed');

        // Webhook settles payment
        config()->set('moyasar.webhook_secret', 'whsec_test');
        $this->postJson('/api/webhooks/moyasar', [
            'status' => 'paid',
            'amount' => (int) round((float) $first->json('data.total_price') * 100),
            'metadata' => ['booking_id' => $bookingId],
        ], ['X-Moyasar-Secret' => 'whsec_test'])->assertStatus(200);

        $this->assertDatabaseHas('bookings', [
            'id' => $bookingId,
            'payment_status' => 'paid',
            'status' => 'confirmed',
        ]);
    }

    public function test_search_and_admin_crud_endpoints_work_cleanly(): void
    {
        $this->getJson('/api/v1/properties/search?query=' . urlencode('القصر') . '&has_discount=true&category=tairmana')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data.data');

        // Category & City create without passing explicit id
        $this->actingAs($this->admin)->postJson('/api/v1/categories', [
            'key' => 'resort',
            'name_ar' => 'منتجعات',
            'name_en' => 'Resorts',
        ])->assertStatus(201)->assertJsonPath('data.id', 'resort');

        $this->actingAs($this->admin)->postJson('/api/v1/cities', [
            'name_ar' => 'تعز',
            'name_en' => 'Taiz',
        ])->assertStatus(201)->assertJsonPath('data.id', 'taiz');

        // Banner create & reorder
        $banner = $this->actingAs($this->admin)->postJson('/api/v1/banners', [
            'title_ar' => 'عرض خاص',
            'image_url' => 'https://example.com/banner.jpg',
            'target_type' => 'category',
            'target_value' => 'tayramana',
            'position' => 1,
        ])->assertStatus(201);

        $this->actingAs($this->admin)->putJson('/api/v1/banners/reorder', [
            'positions' => [['id' => $banner->json('data.id'), 'position' => 2]],
        ])->assertStatus(200);

        // Coupon create, update (testing PK='code'), and validate
        $this->actingAs($this->admin)->postJson('/api/v1/coupons', [
            'code' => 'nazeel20',
            'discount_percentage' => 20,
            'usage_limit' => 50,
        ])->assertStatus(201)->assertJsonPath('data.code', 'NAZEEL20');

        $this->actingAs($this->admin)->putJson('/api/v1/coupons/NAZEEL20', [
            'discount_percentage' => 25,
        ])->assertStatus(200)->assertJsonPath('data.discount_percentage', 25);

        $this->postJson('/api/v1/coupons/validate', ['code' => 'nazeel20'])
            ->assertStatus(200)
            ->assertJsonPath('data.discount_percentage', 25);

        // Analytics endpoints work on both SQLite and PostgreSQL
        $this->actingAs($this->admin)->getJson('/api/v1/analytics/dashboard')->assertStatus(200);
        $this->actingAs($this->admin)->getJson('/api/v1/analytics/recent-activity')->assertStatus(200);
        $this->actingAs($this->admin)->getJson('/api/v1/analytics/occupancy-matrix')->assertStatus(200);

        // Support ticket + Notifications
        $ticket = $this->actingAs($this->guest)->postJson('/api/v1/support-tickets', [
            'title' => 'استفسار حجز',
            'type' => 'inquiry',
            'message' => 'هل يوجد إفطار؟',
        ])->assertStatus(201);

        $this->actingAs($this->admin)
            ->putJson('/api/v1/support-tickets/' . $ticket->json('data.id') . '/respond', [
                'response' => 'نعم يتوفر إفطار يومي.',
            ])->assertStatus(200);

        $this->actingAs($this->admin)->postJson('/api/v1/notifications/send', [
            'title' => 'تنبيه هام',
            'body' => 'عرض جديد للمستخدمين',
            'target_type' => 'all',
        ])->assertStatus(201);

        $this->actingAs($this->admin)->getJson('/api/v1/notifications/broadcasts')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data');

        // Review + admin reply
        $review = $this->actingAs($this->guest)->postJson("/api/v1/properties/{$this->property->id}/reviews", [
            'rating' => 5,
            'comment' => 'ممتاز جداً',
        ])->assertStatus(201);

        $this->actingAs($this->admin)->putJson('/api/v1/reviews/' . $review->json('data.id') . '/reply', [
            'owner_reply' => 'شكراً لزيارتك!',
        ])->assertStatus(200);

        // Verify seeder runs cleanly and idempotently
        $this->assertTrue(Coupon::where('code', 'NAZEEL20')->exists());
        $this->seed(\Database\Seeders\NazeelSeeder::class);
        $this->seed(\Database\Seeders\NazeelSeeder::class);
        $this->assertDatabaseHas('categories', ['id' => 'hotel']);
        $this->assertDatabaseHas('app_settings', ['id' => 'general']);
    }
}

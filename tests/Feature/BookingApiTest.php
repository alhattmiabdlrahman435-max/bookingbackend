<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Category;
use App\Models\City;
use App\Models\Property;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class BookingApiTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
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
        ]);

        City::create([
            'id' => 'riyadh',
            'name_ar' => 'الرياض',
            'name_en' => 'Riyadh',
        ]);

        $this->user = User::create([
            'id' => (string) Str::uuid(),
            'full_name' => 'سالم عبد الله',
            'email' => 'salem@example.com',
            'phone' => '967771112233',
            'role' => 'guest',
        ]);

        $this->property = Property::create([
            'id' => (string) Str::uuid(),
            'name_ar' => 'فندق الريتز',
            'name_en' => 'The Ritz Hotel',
            'category_id' => 'hotel',
            'city_id' => 'riyadh',
            'city_name' => 'الرياض',
            'address' => 'طريق الملك فهد',
            'latitude' => 24.7136,
            'longitude' => 46.6753,
            'base_price' => 800,
            'is_active' => true,
        ]);

        $this->room = Room::create([
            'id' => (string) Str::uuid(),
            'property_id' => $this->property->id,
            'name_ar' => 'جناح ملكي فاخر',
            'price_per_night' => 1200,
            'total_rooms' => 5,
            'remaining_rooms' => 5,
            'is_available' => true,
        ]);
    }

    public function test_user_can_create_booking(): void
    {
        $response = $this->actingAs($this->user)
            ->postJson('/api/v1/bookings', [
                'property_id' => $this->property->id,
                'room_id' => $this->room->id,
                'check_in_date' => now()->addDays(2)->format('Y-m-d'),
                'check_out_date' => now()->addDays(5)->format('Y-m-d'),
                'guests_count' => 2,
                'payment_method' => 'mada',
            ]);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
            ])
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'reference_code',
                    'property_id',
                    'room_id',
                    'total_price',
                    'number_of_nights',
                    'status',
                    'payment_status',
                ],
            ]);

        $this->assertDatabaseHas('bookings', [
            'guest_id' => $this->user->id,
            'property_id' => $this->property->id,
            'room_id' => $this->room->id,
            'number_of_nights' => 3,
            'total_price' => 3600,
        ]);
    }

    public function test_user_can_fetch_their_bookings(): void
    {
        $this->actingAs($this->user)
            ->postJson('/api/v1/bookings', [
                'property_id' => $this->property->id,
                'room_id' => $this->room->id,
                'check_in_date' => now()->addDays(2)->format('Y-m-d'),
                'check_out_date' => now()->addDays(4)->format('Y-m-d'),
                'guests_count' => 1,
                'payment_method' => 'pay_on_arrival',
            ]);

        $response = $this->actingAs($this->user)
            ->getJson('/api/v1/bookings/my');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ])
            ->assertJsonCount(1, 'data');
    }
}

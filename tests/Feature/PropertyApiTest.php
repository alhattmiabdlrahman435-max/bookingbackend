<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Category;
use App\Models\City;
use App\Models\Property;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class PropertyApiTest extends TestCase
{
    use RefreshDatabase;

    private User $adminUser;

    protected function setUp(): void
    {
        parent::setUp();

        Category::create([
            'id' => 'chalet',
            'key' => 'chalet',
            'name_ar' => 'شاليهات',
            'name_en' => 'Chalets',
        ]);

        City::create([
            'id' => 'jeddah',
            'name_ar' => 'جدة',
            'name_en' => 'Jeddah',
        ]);

        $this->adminUser = User::create([
            'id' => (string) Str::uuid(),
            'full_name' => 'مشرف النظام',
            'email' => 'admin@nazeel.com',
            'role' => 'admin',
        ]);
    }

    public function test_can_list_properties_with_filters(): void
    {
        Property::create([
            'id' => (string) Str::uuid(),
            'name_ar' => 'شاليه السعادة',
            'name_en' => 'Happiness Chalet',
            'category_id' => 'chalet',
            'city_id' => 'jeddah',
            'city_name' => 'جدة',
            'address' => 'أبحر الشمالية',
            'latitude' => 21.7500,
            'longitude' => 39.1200,
            'base_price' => 1500,
            'is_active' => true,
        ]);

        $response = $this->getJson('/api/v1/properties?city_id=jeddah');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ]);
    }

    public function test_admin_can_create_property(): void
    {
        $response = $this->actingAs($this->adminUser)
            ->postJson('/api/v1/properties', [
                'name_ar' => 'منتجع النخيل',
                'name_en' => 'Palm Resort',
                'description_ar' => 'منتجع فاخر مطل على البحر',
                'category_id' => 'chalet',
                'city_id' => 'jeddah',
                'address' => 'كورنيش جدة',
                'latitude' => 21.5433,
                'longitude' => 39.1728,
                'base_price' => 2000,
                'is_halal' => true,
                'has_free_cancellation' => true,
            ]);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
            ]);

        $this->assertDatabaseHas('properties', [
            'name_ar' => 'منتجع النخيل',
            'category_id' => 'chalet',
        ]);
    }
}

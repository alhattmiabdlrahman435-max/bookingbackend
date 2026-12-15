<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiRoutingTest extends TestCase
{
    use RefreshDatabase;

    public function test_banners_endpoint_is_accessible(): void
    {
        $response = $this->getJson('/api/v1/banners');
        
        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'message',
                'data',
            ]);
    }

    public function test_categories_endpoint_is_accessible(): void
    {
        $response = $this->getJson('/api/v1/categories');
        
        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'message',
                'data',
            ]);
    }

    public function test_cities_endpoint_is_accessible(): void
    {
        $response = $this->getJson('/api/v1/cities');
        
        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'message',
                'data',
            ]);
    }

    public function test_properties_endpoint_is_accessible(): void
    {
        $response = $this->getJson('/api/v1/properties');
        
        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'message',
                'data',
            ]);
    }

    public function test_protected_route_requires_auth(): void
    {
        $response = $this->getJson('/api/v1/users/me');
        
        $response->assertStatus(401);
    }
}

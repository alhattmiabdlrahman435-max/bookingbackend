<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\City;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class CityService
{
    public function getAll(): Collection
    {
        return City::all();
    }

    public function getPopular(): Collection
    {
        return City::where('is_popular_destination', true)->get();
    }

    public function getById(string $id): City
    {
        return City::findOrFail($id);
    }

    public function create(array $data): City
    {
        $city = City::create($data);
        $this->clearCache();
        return $city;
    }

    public function update(string $id, array $data): City
    {
        $city = City::findOrFail($id);
        $city->update($data);
        $this->clearCache();
        return $city;
    }

    public function delete(string $id): void
    {
        $city = City::findOrFail($id);
        $city->delete();
        $this->clearCache();
    }

    private function clearCache(): void
    {
        Cache::forget('cities.all');
        Cache::forget('cities.popular');
    }
}

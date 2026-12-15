<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Category;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class CategoryService
{
    public function getAll(): Collection
    {
        return Category::where('is_active', true)->get();
    }

    public function getById(string $id): Category
    {
        return Category::findOrFail($id);
    }

    public function create(array $data): Category
    {
        $category = Category::create($data);
        Cache::forget('categories.all');
        return $category;
    }

    public function update(string $id, array $data): Category
    {
        $category = Category::findOrFail($id);
        $category->update($data);
        Cache::forget('categories.all');
        return $category;
    }

    public function delete(string $id): void
    {
        $category = Category::findOrFail($id);
        $category->delete();
        Cache::forget('categories.all');
    }
}

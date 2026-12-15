<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Banner;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;

class BannerService
{
    private const CACHE_KEY = 'active_banners';

    public function getActive(): Collection
    {
        $rows = Cache::remember(self::CACHE_KEY, now()->addMinutes(15), function (): array {
            return Banner::where('is_active', true)
                ->orderBy('position')
                ->get()
                ->map(static fn (Banner $banner): array => $banner->getAttributes())
                ->all();
        });

        if (!is_array($rows)) {
            Cache::forget(self::CACHE_KEY);
            $rows = Banner::where('is_active', true)
                ->orderBy('position')
                ->get()
                ->map(static fn (Banner $banner): array => $banner->getAttributes())
                ->all();
        }

        return Banner::hydrate($rows);
    }

    public function getAll(): Collection
    {
        return Banner::orderBy('position')->get();
    }

    public function create(array $data): Banner
    {
        $banner = Banner::create($data);
        $this->clearCache();
        return $banner;
    }

    public function update(string $id, array $data): Banner
    {
        $banner = Banner::findOrFail($id);
        $banner->update($data);
        $this->clearCache();
        return $banner;
    }

    public function delete(string $id): void
    {
        $banner = Banner::findOrFail($id);
        $banner->delete();
        $this->clearCache();
    }

    private function clearCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}

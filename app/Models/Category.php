<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    use HasFactory;

    protected $table = 'categories';
    protected $keyType = 'string';
    public $incrementing = false;
    const UPDATED_AT = null;

    protected $fillable = [
        'id',
        'key',
        'name_ar',
        'name_en',
        'description_ar',
        'icon_name',
        'properties_count',
        'is_active',
        'color',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'properties_count' => 'integer',
    ];

    public function properties(): HasMany
    {
        return $this->hasMany(Property::class, 'category_id', 'id');
    }
}

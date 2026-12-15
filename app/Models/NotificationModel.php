<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class NotificationModel extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'notifications';
    protected $keyType = 'string';
    public $incrementing = false;
    const UPDATED_AT = null;

    protected $fillable = [
        'title',
        'body',
        'target_type',
        'target_value',
        'target_user_name',
        'target_route',
        'icon',
        'image_url',
        'recipients_count',
        'successful_count',
        'failed_count',
        'status',
    ];

    protected $casts = [
        'recipients_count' => 'integer',
        'successful_count' => 'integer',
        'failed_count' => 'integer',
    ];
}

<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SupportTicket extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'support_tickets';
    protected $keyType = 'string';
    public $incrementing = false;

    protected $fillable = [
        'ticket_number',
        'user_id',
        'type',
        'title',
        'message',
        'status',
        'admin_response',
    ];

    /**
     * Backward-compatibility accessor / mutator for 'subject'
     */
    protected function subject(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->title,
            set: fn ($value) => ['title' => $value],
        );
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

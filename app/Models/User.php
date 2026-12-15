<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\LoyaltyTier;
use App\Enums\UserRole;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, HasUuids;

    protected $table = 'users';
    protected $keyType = 'string';
    public $incrementing = false;

    protected $fillable = [
        'full_name',
        'email',
        'phone',
        'password',
        'avatar_url',
        'national_id',
        'role',
        'loyalty_points',
        'loyalty_tier',
        'status',
        'total_bookings_count',
        'preferred_language',
        'preferred_currency',
        'fcm_token',
        'age',
        'date_of_birth',
        'marital_status',
        'is_profile_completed',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'role' => UserRole::class,
        'loyalty_tier' => LoyaltyTier::class,
        'is_profile_completed' => 'boolean',
        'loyalty_points' => 'integer',
        'total_bookings_count' => 'integer',
        'age' => 'integer',
        'date_of_birth' => 'date',
    ];

    /**
     * Backward-compatibility accessor / mutator for 'tier'
     */
    protected function tier(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->loyalty_tier,
            set: fn ($value) => ['loyalty_tier' => $value],
        );
    }

    /**
     * Backward-compatibility accessor / mutator for 'total_bookings'
     */
    protected function totalBookings(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->total_bookings_count,
            set: fn ($value) => ['total_bookings_count' => $value],
        );
    }

    public function hasRole(string ...$roles): bool
    {
        $currentRole = $this->role instanceof \BackedEnum ? $this->role->value : (string) $this->role;
        return in_array($currentRole, $roles, true);
    }

    public function properties(): HasMany
    {
        return $this->hasMany(Property::class, 'owner_id');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class, 'guest_id');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function favorites(): HasMany
    {
        return $this->hasMany(Favorite::class);
    }

    public function supportTickets(): HasMany
    {
        return $this->hasMany(SupportTicket::class);
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(UserNotification::class);
    }
}

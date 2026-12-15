<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthService
{
    public function __construct(
        private readonly PhoneNormalizerService $phoneNormalizer
    ) {}

    /**
     * Register a new user.
     *
     * @return array{user: User, token: string}
     */
    public function register(array $data): array
    {
        if (isset($data['phone'])) {
            $data['phone'] = $this->phoneNormalizer->normalize($data['phone']);
        }

        $data['password'] = Hash::make($data['password']);
        $data['role'] = 'guest';
        $data['status'] = 'active';
        $data['loyalty_tier'] = 'bronze';
        $data['loyalty_points'] = 100;
        $data['total_bookings_count'] = 0;

        $user = User::create($data);
        $token = $user->createToken('auth_token')->plainTextToken;

        return [
            'user' => $user,
            'token' => $token,
        ];
    }

    /**
     * Login user with email/phone and password.
     *
     * @return array{user: User, token: string}
     * @throws ValidationException
     */
    public function login(array $data): array
    {
        $identifier = (string) ($data['email'] ?? $data['phone'] ?? '');
        $normalizedPhone = $this->phoneNormalizer->normalize($identifier);

        $user = User::where(function ($query) use ($identifier, $normalizedPhone) {
            if (!empty($data['email']) || str_contains($identifier, '@')) {
                $query->where('email', strtolower(trim($identifier)));
            }
            if ($normalizedPhone !== '') {
                $query->orWhere('phone', $normalizedPhone)
                    ->orWhere('phone', '+' . $normalizedPhone);
            }
        })->first();

        if (!$user || !Hash::check($data['password'], (string) $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['البريد الإلكتروني أو كلمة المرور غير صحيحة.'],
            ]);
        }

        if ($user->status === 'suspended') {
            throw ValidationException::withMessages([
                'account' => ['تم تعليق هذا الحساب. يرجى التواصل مع الدعم الفني.'],
            ]);
        }

        $token = $user->createToken('auth_token')->plainTextToken;

        return [
            'user' => $user,
            'token' => $token,
        ];
    }

    /**
     * Login or create user with verified phone number.
     *
     * @return array{user: User, token: string}
     * @throws ValidationException
     */
    public function loginWithPhone(string $phone, ?string $fullName = null): array
    {
        $normalizedPhone = $this->phoneNormalizer->normalize($phone);

        $user = User::where('phone', $normalizedPhone)
            ->orWhere('phone', '+' . $normalizedPhone)
            ->first();

        if (!$user) {
            $hasCustomName = !empty($fullName) && trim($fullName) !== 'مستخدم نزيل';
            $user = User::create([
                'phone' => $normalizedPhone,
                'full_name' => $hasCustomName ? trim($fullName) : 'نزيل جديد',
                'role' => 'guest',
                'status' => 'active',
                'loyalty_tier' => 'bronze',
                'loyalty_points' => 100,
                'total_bookings_count' => 0,
                'preferred_language' => 'ar',
                'preferred_currency' => 'SAR',
                'is_profile_completed' => $hasCustomName,
            ]);
        } elseif ($user->status === 'suspended') {
            throw ValidationException::withMessages([
                'account' => ['تم تعليق هذا الحساب. يرجى التواصل مع الدعم الفني.'],
            ]);
        }

        $token = $user->createToken('auth_token')->plainTextToken;

        return [
            'user' => $user,
            'token' => $token,
        ];
    }

    /**
     * Refresh current user token without invalidating other devices.
     *
     * @return array{user: User, token: string}
     */
    public function refreshToken(User $user): array
    {
        $user->currentAccessToken()?->delete();
        $token = $user->createToken('auth_token')->plainTextToken;

        return [
            'user' => $user,
            'token' => $token,
        ];
    }

    public function logout(User $user): void
    {
        $user->currentAccessToken()?->delete();
        $user->update(['fcm_token' => null]);
    }

    /**
     * Delete user account and associated personal data inside a single PostgreSQL transaction.
     */
    public function deleteAccount(User $user): void
    {
        DB::transaction(function () use ($user): void {
            DB::table('favorites')->where('user_id', $user->id)->delete();
            DB::table('reviews')->where('user_id', $user->id)->delete();
            DB::table('user_notifications')->where('user_id', $user->id)->delete();
            DB::table('support_tickets')->where('user_id', $user->id)->update(['user_id' => null]);
            DB::table('bookings')->where('guest_id', $user->id)->delete();
            $user->tokens()->delete();
            $user->delete();
        });
    }
}

<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UserService
{
    public function __construct(
        private readonly PhoneNormalizerService $phoneNormalizer,
        private readonly UploadService $uploadService
    ) {}

    public function getProfile(string $userId): User
    {
        return User::findOrFail($userId);
    }

    public function updateProfile(User $user, array $data): User
    {
        if (isset($data['phone'])) {
            $data['phone'] = $this->phoneNormalizer->normalize($data['phone']);
        }

        $user->update($data);

        return $user->fresh();
    }

    public function completeProfile(User $user, array $data): User
    {
        $data['is_profile_completed'] = true;
        
        if (isset($data['phone'])) {
            $data['phone'] = $this->phoneNormalizer->normalize($data['phone']);
        }

        $user->update($data);

        return $user->fresh();
    }

    public function updateAvatar(User $user, UploadedFile $file): User
    {
        if (!empty($user->avatar_url)) {
            $this->uploadService->delete($user->avatar_url, 'avatars');
        }

        $avatarUrl = $this->uploadService->upload($file, 'avatars', $user->id);

        $user->update(['avatar_url' => $avatarUrl]);

        return $user->fresh();
    }

    public function updateFcmToken(User $user, string $token): User
    {
        $user->update(['fcm_token' => $token]);

        return $user->fresh();
    }

    public function getAllUsers(int $perPage = 15): LengthAwarePaginator
    {
        return User::latest()->paginate($perPage);
    }

    public function getUserById(string $id): User
    {
        return User::findOrFail($id);
    }

    public function createUser(array $data): User
    {
        if (isset($data['phone'])) {
            $data['phone'] = $this->phoneNormalizer->normalize((string) $data['phone']);
        }

        $rawPassword = $data['password'] ?? Str::random(24);
        $data['password'] = Hash::make((string) $rawPassword);
        $data['role'] = $data['role'] ?? 'guest';
        $data['status'] = $data['status'] ?? 'active';
        $data['loyalty_tier'] = $data['loyalty_tier'] ?? 'bronze';
        $data['loyalty_points'] = $data['loyalty_points'] ?? 100;
        $data['total_bookings_count'] = 0;

        return User::create($data);
    }

    public function updateUser(string $id, array $data): User
    {
        $user = User::findOrFail($id);
        
        if (isset($data['phone'])) {
            $data['phone'] = $this->phoneNormalizer->normalize($data['phone']);
        }

        $user->update($data);

        return $user->fresh();
    }

    public function deleteUser(string $id): void
    {
        $user = User::findOrFail($id);
        $user->delete();
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\User\CompleteProfileRequest;
use App\Http\Requests\User\UpdateProfileRequest;
use App\Http\Resources\UserResource;
use App\Services\UserService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly UserService $userService
    ) {}

    public function me(Request $request): JsonResponse
    {
        $user = $this->userService->getProfile($request->user()->id);
        
        return $this->successResponse(new UserResource($user), 'تم جلب الملف الشخصي بنجاح');
    }

    public function updateMe(UpdateProfileRequest $request): JsonResponse
    {
        $user = $this->userService->updateProfile($request->user(), $request->validated());
        
        return $this->successResponse(new UserResource($user), 'تم تحديث الملف الشخصي بنجاح');
    }

    public function completeProfile(CompleteProfileRequest $request): JsonResponse
    {
        $user = $this->userService->completeProfile($request->user(), $request->validated());
        
        return $this->successResponse(new UserResource($user), 'تم إكمال الملف الشخصي بنجاح');
    }

    public function uploadAvatar(Request $request): JsonResponse
    {
        $request->validate([
            'avatar' => ['required', 'image', 'max:5120'], // max 5MB
        ]);

        try {
            $user = $this->userService->updateAvatar($request->user(), $request->file('avatar'));
            
            return $this->successResponse(new UserResource($user), 'تم رفع الصورة الشخصية بنجاح');
        } catch (\Exception $e) {
            return $this->errorResponse($e->getMessage(), 400);
        }
    }

    public function updateFcmToken(Request $request): JsonResponse
    {
        $request->validate([
            'fcm_token' => ['required', 'string'],
        ]);

        $this->userService->updateFcmToken($request->user(), $request->input('fcm_token'));
        
        return $this->successResponse(null, 'تم تحديث الرمز بنجاح');
    }

    public function index(Request $request): JsonResponse
    {
        $perPage = (int) $request->input('per_page', 15);
        $users = $this->userService->getAllUsers($perPage);
        
        return $this->paginatedResponse($users, UserResource::class, 'تم جلب المستخدمين بنجاح');
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'full_name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['required', 'string', 'max:20', 'unique:users,phone'],
            'password' => ['nullable', 'string', 'min:8'],
            'national_id' => ['nullable', 'string', 'max:50'],
            'role' => ['sometimes', 'string', 'in:admin,owner,guest'],
            'status' => ['sometimes', 'string', 'in:active,suspended'],
            'loyalty_points' => ['sometimes', 'integer', 'min:0'],
            'loyalty_tier' => ['sometimes', 'string', 'in:bronze,silver,gold,platinum'],
            'is_profile_completed' => ['sometimes', 'boolean'],
        ]);

        $user = $this->userService->createUser($data);

        return $this->successResponse(
            new UserResource($user),
            'تم إنشاء المستخدم بنجاح',
            201
        );
    }

    public function show(string $id): JsonResponse
    {
        $user = $this->userService->getUserById($id);
        
        return $this->successResponse(new UserResource($user), 'تم جلب تفاصيل المستخدم بنجاح');
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $data = $request->validate([
            'full_name' => ['sometimes', 'string', 'max:255'],
            'email' => ['sometimes', 'nullable', 'email', 'max:255', Rule::unique('users', 'email')->ignore($id, 'id')],
            'phone' => ['sometimes', 'string', 'max:20', Rule::unique('users', 'phone')->ignore($id, 'id')],
            'role' => ['sometimes', 'string', 'in:admin,owner,guest'],
            'status' => ['sometimes', 'string', 'in:active,suspended'],
            'loyalty_points' => ['sometimes', 'integer', 'min:0'],
            'loyalty_tier' => ['sometimes', 'string', 'in:bronze,silver,gold,platinum'],
            'total_bookings_count' => ['sometimes', 'integer', 'min:0'],
            'is_profile_completed' => ['sometimes', 'boolean'],
        ]);

        $user = $this->userService->updateUser($id, $data);

        return $this->successResponse(new UserResource($user), 'تم تحديث المستخدم بنجاح');
    }

    public function destroy(string $id): JsonResponse
    {
        $this->userService->deleteUser($id);
        
        return $this->successResponse(null, 'تم حذف المستخدم بنجاح');
    }
}

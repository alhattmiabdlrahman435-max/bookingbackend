<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Requests\Auth\SendOtpRequest;
use App\Http\Requests\Auth\VerifyOtpRequest;
use App\Http\Resources\UserResource;
use App\Services\AuthService;
use App\Services\OtpService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly AuthService $authService,
        private readonly OtpService $otpService
    ) {}

    public function register(RegisterRequest $request): JsonResponse
    {
        $result = $this->authService->register($request->validated());

        return $this->createdResponse(
            $this->tokenPayload($result['user'], $result['token']),
            'تم إنشاء الحساب بنجاح'
        );
    }

    public function login(LoginRequest $request): JsonResponse
    {
        try {
            $result = $this->authService->login($request->validated());

            return $this->successResponse(
                $this->tokenPayload($result['user'], $result['token']),
                'تم تسجيل الدخول بنجاح'
            );
        } catch (ValidationException $e) {
            $status = isset($e->errors()['account']) ? 403 : 422;
            return $this->errorResponse($e->getMessage(), $status, $e->errors());
        }
    }

    public function sendOtp(SendOtpRequest $request): JsonResponse
    {
        $result = $this->otpService->sendOtp($request->validated('phone'));

        if ($result['success']) {
            return $this->successResponse(null, $result['message']);
        }

        return $this->errorResponse($result['message'], 400);
    }

    public function verifyOtp(VerifyOtpRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $phone = (string) $validated['phone'];
        $otp = (string) ($validated['otp'] ?? $validated['code'] ?? '');
        $fullName = $validated['full_name'] ?? null;

        $result = $this->otpService->verifyOtp($phone, $otp);

        if (!$result['success']) {
            return $this->errorResponse($result['message'], 400);
        }

        try {
            $authResult = $this->authService->loginWithPhone($phone, $fullName);

            return $this->successResponse(
                $this->tokenPayload($authResult['user'], $authResult['token']),
                'تم تسجيل الدخول بنجاح'
            );
        } catch (ValidationException $e) {
            return $this->errorResponse($e->getMessage(), 403, $e->errors());
        }
    }

    public function refresh(Request $request): JsonResponse
    {
        $result = $this->authService->refreshToken($request->user());

        return $this->successResponse(
            $this->tokenPayload($result['user'], $result['token']),
            'تم تحديث الجلسة بنجاح'
        );
    }

    public function logout(Request $request): JsonResponse
    {
        $this->authService->logout($request->user());

        return $this->successResponse(null, 'تم تسجيل الخروج بنجاح');
    }

    public function deleteAccount(Request $request): JsonResponse
    {
        $this->authService->deleteAccount($request->user());

        return $this->successResponse(null, 'تم حذف الحساب بنجاح');
    }

    private function tokenPayload($user, string $token): array
    {
        return [
            'user' => new UserResource($user),
            'token' => $token,
            'access_token' => $token,
            'token_type' => 'Bearer',
        ];
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\CouponResource;
use App\Services\CouponService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CouponController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly CouponService $couponService
    ) {}

    public function validateCoupon(Request $request): JsonResponse
    {
        $request->validate(['code' => ['required', 'string', 'max:50']]);

        $result = $this->couponService->validate(strtoupper(trim($request->code)));

        if (!$result['valid']) {
            return $this->errorResponse($result['message'], 400);
        }

        return $this->successResponse($result, $result['message'], 200);
    }

    public function index(): JsonResponse
    {
        $coupons = $this->couponService->getAll();

        return $this->successResponse(
            CouponResource::collection($coupons),
            'تم استرجاع الكوبونات بنجاح',
            200
        );
    }

    public function store(Request $request): JsonResponse
    {
        if ($request->filled('code')) {
            $request->merge(['code' => strtoupper(trim((string) $request->input('code')))]);
        }

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:50', 'unique:coupons,code'],
            'discount_percentage' => ['required', 'numeric', 'min:0.01', 'max:100'],
            'max_discount_amount' => ['nullable', 'numeric', 'min:0'],
            'min_booking_amount' => ['nullable', 'numeric', 'min:0'],
            'usage_limit' => ['nullable', 'integer', 'min:1'],
            'max_uses' => ['nullable', 'integer', 'min:1'],
            'valid_from' => ['nullable', 'date'],
            'valid_until' => ['nullable', 'date', 'after_or_equal:valid_from'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        if (isset($validated['max_uses']) && !isset($validated['usage_limit'])) {
            $validated['usage_limit'] = $validated['max_uses'];
        }
        unset($validated['max_uses']);

        $coupon = $this->couponService->create($validated);

        return $this->successResponse(
            new CouponResource($coupon),
            'تم إنشاء الكوبون بنجاح',
            201
        );
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $codeKey = strtoupper(trim($id));
        if ($request->filled('code')) {
            $request->merge(['code' => strtoupper(trim((string) $request->input('code')))]);
        }

        $validated = $request->validate([
            'code' => ['sometimes', 'string', 'max:50', Rule::unique('coupons', 'code')->ignore($codeKey, 'code')],
            'discount_percentage' => ['sometimes', 'numeric', 'min:0.01', 'max:100'],
            'max_discount_amount' => ['sometimes', 'nullable', 'numeric', 'min:0'],
            'min_booking_amount' => ['sometimes', 'nullable', 'numeric', 'min:0'],
            'usage_limit' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'max_uses' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'valid_from' => ['nullable', 'date'],
            'valid_until' => ['nullable', 'date', 'after_or_equal:valid_from'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        if (isset($validated['max_uses']) && !isset($validated['usage_limit'])) {
            $validated['usage_limit'] = $validated['max_uses'];
        }
        unset($validated['max_uses']);

        $coupon = $this->couponService->update($codeKey, $validated);

        return $this->successResponse(
            new CouponResource($coupon),
            'تم تحديث الكوبون بنجاح',
            200
        );
    }

    public function destroy(string $id): JsonResponse
    {
        $this->couponService->delete(strtoupper(trim($id)));

        return $this->successResponse(null, 'تم حذف الكوبون بنجاح', 200);
    }
}

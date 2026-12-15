<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Review\CreateReviewRequest;
use App\Http\Resources\ReviewResource;
use App\Services\ReviewService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly ReviewService $reviewService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $reviews = $this->reviewService->getAll((int) $request->input('per_page', 20));

        return $this->paginatedResponse($reviews, ReviewResource::class, 'تم استرجاع جميع التقييمات بنجاح');
    }

    public function byProperty(string $propertyId): JsonResponse
    {
        $reviews = $this->reviewService->getByProperty($propertyId);

        return $this->successResponse(
            ReviewResource::collection($reviews),
            'تم استرجاع التقييمات بنجاح',
            200
        );
    }

    public function store(CreateReviewRequest $request): JsonResponse
    {
        $review = $this->reviewService->create(
            $request->user()->id,
            $request->validated()
        );

        return $this->successResponse(
            new ReviewResource($review->load('user')),
            'تمت إضافة التقييم بنجاح',
            201
        );
    }

    public function storeForProperty(Request $request, string $propertyId): JsonResponse
    {
        $request->merge(['property_id' => $propertyId]);
        $validated = $request->validate([
            'property_id' => ['required', 'uuid', 'exists:properties,id'],
            'booking_id' => ['nullable', 'uuid', 'exists:bookings,id'],
            'rating' => ['required', 'numeric', 'min:1', 'max:5'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ]);

        $review = $this->reviewService->create($request->user()->id, $validated);

        return $this->successResponse(
            new ReviewResource($review->load('user')),
            'تمت إضافة التقييم بنجاح',
            201
        );
    }

    public function reply(Request $request, string $id): JsonResponse
    {
        $validated = $request->validate([
            'owner_reply' => ['required_without:reply', 'nullable', 'string', 'max:1000'],
            'reply' => ['required_without:owner_reply', 'nullable', 'string', 'max:1000'],
        ]);

        $replyText = (string) ($validated['owner_reply'] ?? $validated['reply']);
        $review = $this->reviewService->reply($id, $replyText);

        return $this->successResponse(new ReviewResource($review), 'تم إضافة الرد على التقييم بنجاح');
    }

    public function destroy(string $id): JsonResponse
    {
        $this->reviewService->delete($id);

        return $this->successResponse(null, 'تم حذف التقييم بنجاح', 200);
    }
}

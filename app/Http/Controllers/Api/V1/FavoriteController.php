<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\PropertyListResource;
use App\Services\FavoriteService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FavoriteController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly FavoriteService $favoriteService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $properties = $this->favoriteService->getFavoriteProperties($request->user()->id);

        return $this->successResponse(
            PropertyListResource::collection($properties),
            'تم استرجاع المفضلة بنجاح',
            200
        );
    }

    public function toggle(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'property_id' => ['required', 'uuid', 'exists:properties,id'],
        ]);

        $userId = $request->user()->id;
        $result = $this->favoriteService->toggle($userId, $validated['property_id']);
        $properties = $this->favoriteService->getFavoriteProperties($userId);

        $message = $result['action'] === 'added'
            ? 'تمت الإضافة إلى المفضلة'
            : 'تمت الإزالة من المفضلة';

        return $this->successResponse([
            'action' => $result['action'],
            'is_favorited' => $result['is_favorited'],
            'favorites' => PropertyListResource::collection($properties),
        ], $message, 200);
    }
}

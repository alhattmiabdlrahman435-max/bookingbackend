<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Room\CreateRoomRequest;
use App\Http\Requests\Room\UpdateRoomRequest;
use App\Http\Resources\RoomResource;
use App\Services\RoomService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RoomController extends Controller
{
    use ApiResponse;

    public function __construct(private readonly RoomService $roomService)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $rooms = $this->roomService->getAll($request->query('property_id'));

        return $this->successResponse(
            RoomResource::collection($rooms),
            'تم استرجاع الغرف بنجاح'
        );
    }

    public function byProperty(string $propertyId): JsonResponse
    {
        $rooms = $this->roomService->getByProperty($propertyId);
        
        return $this->successResponse(
            RoomResource::collection($rooms),
            'تم استرجاع الغرف بنجاح'
        );
    }

    public function show(string $id): JsonResponse
    {
        $room = $this->roomService->getById($id);
        
        return $this->successResponse(
            new RoomResource($room),
            'تم استرجاع الغرفة بنجاح'
        );
    }

    public function available(Request $request): JsonResponse
    {
        $rooms = $this->roomService->getAvailable($request->all());
        
        return $this->successResponse(
            RoomResource::collection($rooms),
            'تم استرجاع الغرف المتاحة بنجاح'
        );
    }

    public function store(CreateRoomRequest $request, string $propertyId): JsonResponse
    {
        $room = $this->roomService->create($propertyId, $request->validated());
        
        return $this->successResponse(
            new RoomResource($room),
            'تم إنشاء الغرفة بنجاح',
            201
        );
    }

    public function update(UpdateRoomRequest $request, string $id): JsonResponse
    {
        $room = $this->roomService->update($id, $request->validated());
        
        return $this->successResponse(
            new RoomResource($room),
            'تم تحديث الغرفة بنجاح'
        );
    }

    public function destroy(string $id): JsonResponse
    {
        $this->roomService->delete($id);
        
        return $this->successResponse(null, 'تم حذف الغرفة بنجاح');
    }
}

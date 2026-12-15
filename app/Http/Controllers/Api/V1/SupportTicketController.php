<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Support\CreateTicketRequest;
use App\Http\Resources\SupportTicketResource;
use App\Services\SupportTicketService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SupportTicketController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly SupportTicketService $supportTicketService
    ) {}

    public function store(CreateTicketRequest $request): JsonResponse
    {
        $ticket = $this->supportTicketService->create(
            $request->user()->id,
            $request->validated()
        );

        return $this->successResponse(
            new SupportTicketResource($ticket),
            'تم فتح تذكرة الدعم بنجاح',
            201
        );
    }

    public function myTickets(Request $request): JsonResponse
    {
        $tickets = $this->supportTicketService->getMyTickets($request->user()->id);

        return $this->successResponse(
            SupportTicketResource::collection($tickets),
            'تم استرجاع تذاكر الدعم بنجاح'
        );
    }

    public function index(Request $request): JsonResponse
    {
        $tickets = $this->supportTicketService->getAll((int) $request->input('per_page', 15));

        return $this->paginatedResponse(
            $tickets,
            SupportTicketResource::class,
            'تم استرجاع تذاكر الدعم بنجاح'
        );
    }

    public function respond(Request $request, string $id): JsonResponse
    {
        $request->validate(['response' => 'required|string']);

        $ticket = $this->supportTicketService->respond($id, $request->response);

        return $this->successResponse(
            new SupportTicketResource($ticket),
            'تم الرد على التذكرة بنجاح'
        );
    }

    public function close(string $id): JsonResponse
    {
        $ticket = $this->supportTicketService->close($id);

        return $this->successResponse(
            new SupportTicketResource($ticket),
            'تم إغلاق التذكرة بنجاح'
        );
    }
}

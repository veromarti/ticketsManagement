<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Ticket\StoreTicketRequest;
use App\Http\Requests\Ticket\UpdateTicketRequest;
use App\Models\Ticket;
use App\Services\TicketService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TicketController extends Controller
{
    public function __construct(private readonly TicketService $tickets) {}

    public function index(Request $request): JsonResponse
    {
        $result = $this->tickets->list(
            filters: $request->only(['status', 'priority', 'user_id', 'device_id']),
            perPage: (int) $request->query('per_page', 15),
        );

        return ApiResponse::success($result, 'Tickets List');
    }

    public function show(Ticket $ticket): JsonResponse
    {
        return ApiResponse::success(
            $ticket->load(['user:id,name,email', 'device:id,name,type,serial_number'])
        );
    }

    public function store(StoreTicketRequest $request): JsonResponse
    {
        $ticket = $this->tickets->create($request->validated(), $request->user());
        return ApiResponse::success($ticket, 'Ticket created successfully', 201);
    }

    public function update(UpdateTicketRequest $request, Ticket $ticket): JsonResponse
    {
        $updated = $this->tickets->update($ticket, $request->validated(), $request->user());
        return ApiResponse::success($updated, 'Ticket updated successfully');
    }

    public function destroy(Request $request, Ticket $ticket): JsonResponse
    {
        $this->tickets->delete($ticket, $request->user());
        return ApiResponse::success(message: 'Ticket deleted successfully');
    }
}
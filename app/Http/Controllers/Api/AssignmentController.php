<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Device\AssignDeviceRequest;
use App\Models\Device;
use App\Services\AssignmentService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AssignmentController extends Controller
{
    public function __construct(private readonly AssignmentService $assignments) {}

    public function assign(AssignDeviceRequest $request): JsonResponse
    {
        $assignment = $this->assignments->assign(
            deviceId: $request->validated('device_id'),
            userId:   $request->validated('user_id'),
            actor:    $request->user(),
        );

        return ApiResponse::success($assignment, 'Device assigned successfully', 201);
    }

    public function returnDevice(Request $request, Device $device): JsonResponse
    {
        $assignment = $this->assignments->returnDevice(
            device: $device,
            actor:  $request->user(),
        );

        return ApiResponse::success($assignment, 'Device returned successfully');
    }

    public function history(Device $device): JsonResponse
    {
        $history = $this->assignments->historyForDevice($device);
        return ApiResponse::success($history, "Device History #{$device->id}.");
    }
}
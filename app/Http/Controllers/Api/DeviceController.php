<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Device\StoreDeviceRequest;
use App\Http\Requests\Device\UpdateDeviceRequest;
use App\Models\Device;
use App\Services\DeviceService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DeviceController extends Controller
{
    public function __construct(private readonly DeviceService $devices) {}

    public function index(Request $request): JsonResponse
    {
        $result = $this->devices->list(
            filters: $request->only(['type', 'status', 'search']),
            perPage: (int) $request->query('per_page', 15),
        );

        return ApiResponse::success($result, 'Devices List');
    }

    public function show(Device $device): JsonResponse
    {
        return ApiResponse::success(
            $device->load(['assignments.user:id,name,email'])
        );
    }

    public function store(StoreDeviceRequest $request): JsonResponse
    {
        $device = $this->devices->create($request->validated(), $request->user());
        return ApiResponse::success($device, 'Device registered', 201);
    }

    public function update(UpdateDeviceRequest $request, Device $device): JsonResponse
    {
        $updated = $this->devices->update($device, $request->validated(), $request->user());
        return ApiResponse::success($updated, 'Device updated');
    }

    public function destroy(Request $request, Device $device): JsonResponse
    {
        $this->devices->delete($device, $request->user());
        return ApiResponse::success(message: 'Device deleted');
    }
}
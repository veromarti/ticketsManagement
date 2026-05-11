<?php

namespace App\Services;

use App\Models\Device;
use App\Models\DeviceAssignment;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AssignmentService
{
    public function __construct(private readonly ActivityLogger $logger) {}

    public function assign(int $deviceId, int $userId, User $actor): DeviceAssignment
    {
        return DB::transaction(function () use ($deviceId, $userId, $actor) {
            $device = Device::lockForUpdate()->findOrFail($deviceId);
            $user   = User::findOrFail($userId);

            // Regla de negocio: no se puede asignar un dispositivo ya asignado
            $active = $device->assignments()->whereNull('returned_at')->first();
            if ($active) {
                throw ValidationException::withMessages([
                    'device_id' => "Device is already assigned (Assignation #{$active->id}).",
                ]);
            }

            $assignment = DeviceAssignment::create([
                'device_id'   => $device->id,
                'user_id'     => $user->id,
                'assigned_at' => now(),
            ]);

            $device->update(['status' => 'assigned']);

            $this->logger->log(
                user: $actor,
                action: 'device.assigned',
                description: "Device {$device->name} assigned to {$user->name}",
            );

            return $assignment->load(['device', 'user:id,name,email']);
        });
    }

    public function returnDevice(Device $device, User $actor): DeviceAssignment
    {
        return DB::transaction(function () use ($device, $actor) {
            $assignment = $device->assignments()
                ->whereNull('returned_at')
                ->latest('assigned_at')
                ->first();

            if (!$assignment) {
                throw ValidationException::withMessages([
                    'device_id' => 'No active assignation found',
                ]);
            }

            $assignment->update([
                'returned_at' => now(),
            ]);

            $device->update(['status' => 'available']);

            $this->logger->log(
                user: $actor,
                action: 'device.returned',
                description: "Device {$device->name} returned",
            );

            return $assignment->fresh(['device', 'user:id,name,email']);
        });
    }

    public function historyForDevice(Device $device): Collection
    {
        return $device->assignments()
            ->with('user:id,name,email')
            ->orderByDesc('assigned_at')
            ->get();
    }
}
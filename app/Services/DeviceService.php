<?php

namespace App\Services;

use App\Models\Device;
use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;

class DeviceService
{
    public function __construct(private readonly ActivityLogger $logger) {}

    public function list(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = Device::query()->with('currentAssignment.user:id,name,email');

        foreach (['type', 'status'] as $field) {
            if (!empty($filters[$field])) {
                $query->where($field, $filters[$field]);
            }
        }

        if (!empty($filters['search'])) {
            $term = '%' . $filters['search'] . '%';
            $query->where(function ($q) use ($term) {
                $q->where('name', 'like', $term)
                  ->orWhere('serial_number', 'like', $term);
            });
        }

        return $query->latest()->paginate($perPage);
    }

    public function create(array $data, User $actor): Device
    {
        $device = Device::create([
            ...$data,
            'status' => $data['status'] ?? 'available',
        ]);

        $this->logger->log(
            user: $actor,
            action: 'device.created',
            description: "Device {$device->name} ({$device->serial_number}) registered",
        );

        return $device;
    }

    public function update(Device $device, array $data, User $actor): Device
    {
        $device->update($data);

        $this->logger->log(
            user: $actor,
            action: 'device.updated',
            description: "Device #{$device->id} updated",
        );

        return $device->fresh();
    }

    public function delete(Device $device, User $actor): void
    {
        $id = $device->id;
        $name = $device->name;
        $device->delete();

        $this->logger->log(
            user: $actor,
            action: 'device.deleted',
            description: "Device #{$id} ({$name}) deleted",
            metadata: ['device_id' => $id],
        );
    }
}
<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
{
    // Usuarios de prueba
    $admin = \App\Models\User::create([
        'name' => 'Admin Vero',
        'email' => 'vero@test.com',
        'password' => bcrypt('password123'),
    ]);

    $empleado = \App\Models\User::create([
        'name' => 'Empleado Test',
        'email' => 'empleado@test.com',
        'password' => bcrypt('password123'),
    ]);

    // Dispositivos
    $laptop = \App\Models\Device::create([
        'name' => 'Dell Latitude 5520',
        'type' => 'laptop',
        'serial_number' => 'DL-001-2024',
        'status' => 'assigned',
    ]);

    \App\Models\Device::create([
        'name' => 'iPhone 15',
        'type' => 'mobile',
        'serial_number' => 'IP-002-2024',
        'status' => 'available',
    ]);

    \App\Models\Device::create([
        'name' => 'HP EliteDesk 800 G9',
        'type' => 'pc',
        'serial_number' => 'HP-003-2024',
        'status' => 'available',
    ]);

    // Asignación activa
    \App\Models\DeviceAssignment::create([
        'device_id' => $laptop->id,
        'user_id' => $empleado->id,
        'assigned_at' => now(),
    ]);

    // Ticket de ejemplo
    \App\Models\Ticket::create([
        'user_id' => $empleado->id,
        'device_id' => $laptop->id,
        'title' => 'La pantalla queda en negro',
        'description' => 'Al encender la laptop, la pantalla no muestra nada aunque el equipo sí prende.',
        'status' => 'open',
        'priority' => 'high',
    ]);
}
}

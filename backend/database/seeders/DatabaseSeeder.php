<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $user = User::updateOrCreate(
            ['email' => 'demo@example.com'],
            [
                'name' => 'Demo User',
                'password' => Hash::make('password'),
            ],
        );

        $user->tasks()->delete();

        $user->tasks()->createMany([
            [
                'title' => 'Validar propuesta de implementación',
                'description' => 'Confirmar alcance, responsables y fecha de entrega con el cliente.',
                'status' => 'in_progress',
                'priority' => 'high',
                'due_date' => now()->addDays(3)->toDateString(),
            ],
            [
                'title' => 'Consolidar avances de integración',
                'description' => 'Reunir los hallazgos del equipo antes de la reunión de seguimiento.',
                'status' => 'pending',
                'priority' => 'medium',
                'due_date' => now()->addDays(5)->toDateString(),
            ],
            [
                'title' => 'Cerrar informe de operación',
                'description' => 'Registrar la decisión y los siguientes pasos acordados.',
                'status' => 'done',
                'priority' => 'low',
                'due_date' => now()->toDateString(),
            ],
        ]);
    }
}

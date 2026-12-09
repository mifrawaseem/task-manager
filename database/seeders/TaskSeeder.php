<?php

namespace Database\Seeders;

use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Seeder;

class TaskSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $users = User::all();

        if ($users->isEmpty()) {
            $this->command->warn('No users found. Register a user first.');

            return;
        }

        foreach ($users as $user) {
            Task::factory()
                ->count(5)
                ->for($user)
                ->create();
        }

        $this->command->info('Sample tasks created successfully.');
    }
}

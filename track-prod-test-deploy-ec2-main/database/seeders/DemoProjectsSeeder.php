<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Client;
use App\Models\Project;

class DemoProjectsSeeder extends Seeder
{
    public function run()
    {
        $client = Client::firstOrCreate(['email' => 'demo-client@example.com'], [
            'name' => 'Client Demo',
            'phone' => '08123456789'
        ]);

        Project::create([
            'name' => 'Proyek Demo 1',
            'status' => 'in_progress',
            'deadline' => now()->addDays(7)->toDateString(),
            'client_id' => $client->id,
            'progress' => 10
        ]);

        Project::create([
            'name' => 'Proyek Demo 2',
            'status' => 'delivery',
            'deadline' => now()->addDays(14)->toDateString(),
            'client_id' => $client->id,
            'progress' => 70
        ]);
    }
}
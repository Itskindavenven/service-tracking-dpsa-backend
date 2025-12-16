<?php

namespace Database\Seeders;

use App\Models\Client;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class ClientUserSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Buat data client sesuai struktur tabel
        $client = Client::firstOrCreate(
            ['email' => 'client-company@example.com'],
            [
                'name'          => 'PT Contoh Client',
                'company_name'  => 'PT Contoh Client Indonesia',
                'phone_number'  => '08123456789',
                'address'       => 'Jl. Contoh No. 123'
            ]
        );

        // 2. Buat user login untuk client
        $userClient = User::firstOrCreate(
            ['email' => 'client@example.com'],
            [
                'name'      => 'Client User',
                'password'  => Hash::make('password123'),
                'client_id' => $client->id,
            ]
        );

        // 3. Assign role Client
        $userClient->syncRoles(['Client']);
    }
}

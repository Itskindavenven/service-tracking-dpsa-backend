<?php

namespace Database\Seeders;

use App\Models\User;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */


    public function run(): void
    {
        $this->call(RoleSeeder::class);
        $this->call(PermissionSeeder::class);
        $this->call(ClientUserSeeder::class);

        // Opsional: Buat satu user super-admin untuk testing
        $user = User::create([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
            'password' => bcrypt('password'),
        ]);
        $user->assignRole('Super-Admin');

        // Opsional: Buat user marketing untuk testing
        $marketingUser = User::create([
            'name' => 'Marketing User',
            'email' => 'marketing@example.com',
            'password' => bcrypt('password'),
        ]);
        $marketingUser->assignRole('Marketing');

        // Buat user studio untuk testing
        $studioUser = User::create([
            'name' => 'Studio User',
            'email' => 'studio@example.com',
            'password' => bcrypt('password'),
        ]);
        $studioUser->assignRole('Studio');

        // Buat user gudang untuk testing
        $gudangUser = User::create([
            'name' => 'Gudang User',
            'email' => 'gudang@example.com',
            'password' => bcrypt('password'),
        ]);
        $gudangUser->assignRole('Gudang');

        // Buat user produksi untuk testing
        $produksiUser = User::create([
            'name' => 'Produksi User',
            'email' => 'produksi@example.com',
            'password' => bcrypt('password'),
        ]);
        $produksiUser->assignRole('Produksi');

        // Buat user keuangan untuk testing
        $keuanganUser = User::create([
            'name' => 'Keuangan User',
            'email' => 'keuangan@example.com',
            'password' => bcrypt('password'),
        ]);
        $keuanganUser->assignRole('Keuangan');

        // Buat user QC untuk testing
        $qcUser = User::create([
            'name' => 'QC User',
            'email' => 'qc@example.com',
            'password' => bcrypt('password'),
        ]);
        $qcUser->assignRole('Quality Control');

        // Buat user PPIC untuk testing <-- TAMBAHKAN INI
        $ppicUser = User::create([
            'name' => 'PPIC User',
            'email' => 'ppic@example.com',
            'password' => bcrypt('password'),
        ]);
        $ppicUser->assignRole('PPIC');


    }
}

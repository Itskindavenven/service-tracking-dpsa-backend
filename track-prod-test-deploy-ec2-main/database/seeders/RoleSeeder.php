<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        // Roles untuk aplikasi
        Role::firstOrCreate(['name' => 'Super-Admin']);
        Role::firstOrCreate(['name' => 'Marketing']);
        Role::firstOrCreate(['name' => 'Studio']);
        Role::firstOrCreate(['name' => 'Gudang']);
        Role::firstOrCreate(['name' => 'Produksi']);
        Role::firstOrCreate(['name' => 'Keuangan']);
        Role::firstOrCreate(['name' => 'Quality Control']);
        Role::firstOrCreate(['name' => 'PPIC']);
        Role::firstOrCreate(['name' => 'Client']); // <--- penting
    }
}

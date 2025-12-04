<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class PermissionSeeder extends Seeder
{
    public function run(): void
    {

        // Reset cached roles and permissions
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $guards = ['web', 'api'];
        $permissions = [
            'view clients',
            'create client',
            'edit client',
            'delete client',
            'create project',
            'view project',
            'edit project',
            'delete project',
            'update project status',
            'update project progress',
            'upload design',
            'approve design',
            'manage revision',
            'view assigned designs',
            'upload final design',
            'request revision',
            'create invoice',
            'verify payment',
            'manage delivery',
            'confirm materials',
            'upload payment proof',
            'manage project items',
            // ... tambahkan semua nama permission lainnya di sini
        ];

        foreach ($permissions as $permission) {
            foreach ($guards as $guard) {
                Permission::firstOrCreate(['name' => $permission, 'guard_name' => $guard]);
            }
        }

        // --- PERMISSIONS UNTUK CLIENT ---
        // Permission::create(['name' => 'view clients', 'guard_name' => $guard_name]);
        // Permission::create(['name' => 'create client', 'guard_name' => $guard_name]);
        // Permission::create(['name' => 'edit client', 'guard_name' => $guard_name]);
        // Permission::create(['name' => 'delete client', 'guard_name' => $guard_name]);

        // // --- PERMISSIONS UNTUK PROJECT ---
        // Permission::create(['name' => 'create project', 'guard_name' => $guard_name]);
        // Permission::create(['name' => 'view project', 'guard_name' => $guard_name]);
        // Permission::create(['name' => 'edit project', 'guard_name' => $guard_name]);
        // Permission::create(['name' => 'delete project', 'guard_name' => $guard_name]);
        // Permission::create(['name' => 'update project status', 'guard_name' => $guard_name]);
        // Permission::create(['name' => 'update project progress', 'guard_name' => $guard_name]);

        // // --- PERMISSIONS UNTUK DESAIN & REVISI ---
        // Permission::create(['name' => 'upload design', 'guard_name' => $guard_name]);
        // Permission::create(['name' => 'approve design', 'guard_name' => $guard_name]);
        // Permission::create(['name' => 'manage revision', 'guard_name' => $guard_name]);
        // Permission::create(['name' => 'view assigned designs', 'guard_name' => $guard_name]);
        // Permission::create(['name' => 'upload final design', 'guard_name' => $guard_name]);
        // Permission::create(['name' => 'request revision', 'guard_name' => $guard_name]);

        // // --- PERMISSIONS UNTUK KEUANGAN ---
        // Permission::create(['name' => 'create invoice', 'guard_name' => $guard_name]);
        // Permission::create(['name' => 'verify payment', 'guard_name' => $guard_name]);

        // // --- PERMISSIONS UNTUK PENGIRIMAN ---
        // Permission::create(['name' => 'manage delivery', 'guard_name' => $guard_name]);

        // // --- PERMISSIONS LAINNYA ---
        // Permission::create(['name' => 'confirm materials', 'guard_name' => $guard_name]);
        // Permission::create(['name' => 'upload payment proof', 'guard_name' => $guard_name]);
        // Permission::create(['name' => 'manage project items', 'guard_name' => $guard_name]);

        // --- AMBIL ROLES YANG SUDAH ADA ---
        $marketingRole = Role::findByName('Marketing');
        $studioRole = Role::findByName('Studio');
        $produksiRole = Role::findByName('Produksi');
        $keuanganRole = Role::findByName('Keuangan');
        $qcRole = Role::findByName('Quality Control');
        $ppicRole = Role::findByName('PPIC');
        $gudangRole = Role::findByName('Gudang');
        $clientRole = Role::findByName('Client');

        // --- BERIKAN PERMISSIONS KE ROLES ---
        $marketingRole->givePermissionTo([
            'view clients',
            'create client',
            'edit client',
            'delete client',
            'create project',
            'view project',
            'edit project',
            'approve design', // Marketing bisa approve atas nama client
            'delete project',
            'request revision',
            'upload payment proof',
            'manage project items'
        ]);

        $studioRole->givePermissionTo([
            'view project',
            // 'upload design',
            'manage revision',
            'view assigned designs',
            'upload final design',
        ]);

        $produksiRole->givePermissionTo([
            'view project',
            'update project progress',
        ]);

        $keuanganRole->givePermissionTo([
            'view project',
            'create invoice',
            'verify payment',
            'upload payment proof',
        ]);

        $qcRole->givePermissionTo([
            'view project',
            'update project status', // Misal: mengubah status ke 'quality_check'
        ]);

        $ppicRole->givePermissionTo([
            'view project',
            'manage delivery',
        ]);

        $gudangRole->givePermissionTo([
            'view project',
            'update project status', // Misal: mengubah status dari 'pending' ke 'in_progress'
            'confirm materials',
        ]);

        // permissions yang boleh dimiliki client
        $clientRole->givePermissionTo([
            'view project',
            'request revision',
            'upload payment proof',
            'create project',
        ]);
    }
}

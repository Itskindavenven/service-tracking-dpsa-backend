<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up()
    {
        $isSqlite = DB::getDriverName() === 'sqlite';

        if (!$isSqlite) {
            // 1. Relax restriction slightly or change to string to allow new values temporarily
            DB::statement("ALTER TABLE projects MODIFY status VARCHAR(50)");
        }

        // 2. Ubah status lama agar sesuai ENUM baru
        // SQLite stores ENUMs as TEXT, so this update works directly.
        DB::statement("UPDATE projects SET status = 'Pending' WHERE status = 'negotiation'");
        DB::statement("UPDATE projects SET status = 'Pending' WHERE status = 'pending'");

        if (!$isSqlite) {
            // 3. Apply new ENUM schema
            DB::statement("
                ALTER TABLE projects 
                MODIFY status ENUM(
                    'Desain',
                    'Revisi Desain',
                    'Waiting List Furniture',
                    'Pending',
                    'Waiting SPH',
                    'Waiting SPK',
                    'Waiting Pembagian Kerja Divisi',
                    'Waiting Dokubah',
                    'Produksi',
                    'Pengiriman',
                    'Setting',
                    'Completed'
                ) NOT NULL DEFAULT 'Pending';
            ");
        }
    }

    public function down()
    {
        $isSqlite = DB::getDriverName() === 'sqlite';

        if (!$isSqlite) {
            // 1. Relax restriction
            DB::statement("ALTER TABLE projects MODIFY status VARCHAR(50)");
        }

        // 2. Kembalikan status yang sesuai migration sebelumnya
        DB::statement("UPDATE projects SET status = 'negotiation' WHERE status = 'Pending'");

        if (!$isSqlite) {
            // 3. Restore old ENUM schema
            DB::statement("
                ALTER TABLE projects 
                MODIFY status ENUM(
                    'negotiation',
                    'pending',
                    'in_progress',
                    'quality_check',
                    'delivery',
                    'completed',
                    'cancelled'
                ) NOT NULL DEFAULT 'pending';
            ");
        }
    }
};

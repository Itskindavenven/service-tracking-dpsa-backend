<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up()
    {
        // Ubah status lama agar sesuai ENUM baru
        DB::statement("UPDATE projects SET status = 'Pending' WHERE status = 'negotiation'");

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

    public function down()
    {
        // Kembalikan status yang sesuai migration sebelumnya
        DB::statement("UPDATE projects SET status = 'negotiation' WHERE status = 'Pending'");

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
};

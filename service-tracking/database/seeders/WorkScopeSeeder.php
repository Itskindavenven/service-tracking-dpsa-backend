<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\WorkScope;

class WorkScopeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $workScopes = [
            // Design Module
            ['module' => 'design', 'name' => 'Konsep Awal', 'description' => 'Sketsa & ide awal desain', 'order_index' => 1],
            ['module' => 'design', 'name' => 'Gambar Teknis', 'description' => 'Detail ukuran & spesifikasi', 'order_index' => 2],
            ['module' => 'design', 'name' => 'Render 3D', 'description' => 'Visualisasi 3D', 'order_index' => 3],
            ['module' => 'design', 'name' => 'Review Client', 'description' => 'Presentasi ke client', 'order_index' => 4],
            ['module' => 'design', 'name' => 'Revisi', 'description' => 'Perbaikan berdasarkan feedback', 'order_index' => 5],
            ['module' => 'design', 'name' => 'Final ACC', 'description' => 'Persetujuan akhir client', 'order_index' => 6],

            // Production Module
            ['module' => 'production', 'name' => 'Persiapan Bahan', 'description' => 'Pengadaan material', 'order_index' => 1],
            ['module' => 'production', 'name' => 'Cutting', 'description' => 'Pemotongan material', 'order_index' => 2],
            ['module' => 'production', 'name' => 'Assembly', 'description' => 'Perakitan komponen', 'order_index' => 3],
            ['module' => 'production', 'name' => 'Finishing', 'description' => 'Cat & finishing akhir', 'order_index' => 4],
            ['module' => 'production', 'name' => 'Quality Control', 'description' => 'Pemeriksaan kualitas', 'order_index' => 5],

            // Delivery Module
            ['module' => 'delivery', 'name' => 'Packing', 'description' => 'Pengemasan produk', 'order_index' => 1],
            ['module' => 'delivery', 'name' => 'Loading', 'description' => 'Muat ke kendaraan', 'order_index' => 2],
            ['module' => 'delivery', 'name' => 'Pengiriman', 'description' => 'Proses pengiriman', 'order_index' => 3],
            ['module' => 'delivery', 'name' => 'Instalasi', 'description' => 'Pemasangan di lokasi', 'order_index' => 4],
            ['module' => 'delivery', 'name' => 'BAST', 'description' => 'Berita Acara Serah Terima', 'order_index' => 5],

            // Finance Module
            ['module' => 'finance', 'name' => 'DP 30%', 'description' => 'Down Payment 30%', 'order_index' => 1],
            ['module' => 'finance', 'name' => 'Termin 1 (40%)', 'description' => 'Pembayaran termin 1', 'order_index' => 2],
            ['module' => 'finance', 'name' => 'Pelunasan (30%)', 'description' => 'Pembayaran akhir', 'order_index' => 3],
        ];

        foreach ($workScopes as $scope) {
            WorkScope::create($scope);
        }

        $this->command->info('Work scopes seeded successfully!');
    }
}

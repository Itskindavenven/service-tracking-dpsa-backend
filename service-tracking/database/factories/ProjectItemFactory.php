<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class ProjectItemFactory extends Factory
{
    public function definition(): array
    {
        $items = ['Kitchen Set', 'Lemari Tanam', 'Meja Rias', 'Partisi Ruangan', 'Backdrop TV'];
        return [
            'ruang' => fake()->randomElement(['Ruang Tamu', 'Kamar Tidur', 'Dapur', 'Kantor']),
            'item' => fake()->randomElement($items) . ' ' . fake()->colorName(),
            'panjang' => fake()->randomFloat(2, 1, 5),
            'lebar' => fake()->randomFloat(2, 1, 3),
            'tinggi' => fake()->randomFloat(2, 1, 3),
            'satuan' => 'Unit',
            'harga' => 0,
            'keterangan' => 'Dibuat dengan bahan multiplek dan finishing HPL.',
            'status' => 'Menunggu PPIC',
            'jumlah' => 1,
            'progress' => 0,
        ];
    }
}

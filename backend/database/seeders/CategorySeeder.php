<?php

namespace Database\Seeders;

use App\Modules\Inventory\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            'Makanan & Minuman',
            'Kebutuhan Rumah Tangga',
            'Perawatan Diri',
            'Alat Tulis & Kantor',
            'Elektronik',
            'Produk Segar',
        ];

        foreach ($categories as $category) {
            Category::query()->firstOrCreate(['nama_kategori' => $category]);
        }
    }
}

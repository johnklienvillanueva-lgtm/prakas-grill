<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Menu;

class MenuSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            ['name' => 'Pork BBQ', 'price' => 10, 'stock' => 100],
            ['name' => 'Chicken BBQ', 'price' => 35, 'stock' => 100],
            ['name' => 'Isaw', 'price' => 5, 'stock' => 100],
            ['name' => 'Liempo', 'price' => 180, 'stock' => 50],
            ['name' => 'Pusit', 'price' => 120, 'stock' => 30],
            ['name' => 'Bangus', 'price' => 150, 'stock' => 20],
            ['name' => 'Chicken Skin', 'price' => 10, 'stock' => 80],
            ['name' => 'Puso', 'price' => 10, 'stock' => 200],
            ['name' => 'Rice', 'price' => 10, 'stock' => 300],
        ];

        foreach ($items as $i) {
            Menu::updateOrCreate(['name' => $i['name']], $i);
        }
    }
}

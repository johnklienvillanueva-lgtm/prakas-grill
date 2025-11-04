<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Menu;

class MenuSeeder extends Seeder
{
    public function run(): void
    {
        $menus = [
            ['name' => 'Pork BBQ', 'price' => 10, 'stock' => 100],
            ['name' => 'Chicken BBQ', 'price' => 35, 'stock' => 100],
            ['name' => 'Isaw', 'price' => 5, 'stock' => 100],
            ['name' => 'Liempo', 'price' => 180, 'stock' => 100],
            ['name' => 'Pusit', 'price' => 120, 'stock' => 100],
            ['name' => 'Bangus', 'price' => 150, 'stock' => 100],
            ['name' => 'Dugo', 'price' => 5, 'stock' => 100],
            ['name' => 'Chicken Skin', 'price' => 10, 'stock' => 100],
            ['name' => 'Hungarian', 'price' => 80, 'stock' => 100],
            ['name' => 'Puso', 'price' => 10, 'stock' => 100],
            ['name' => 'Rice', 'price' => 10, 'stock' => 100],
        ];

        foreach ($menus as $menu) {
            Menu::create($menu);
        }
    }
}

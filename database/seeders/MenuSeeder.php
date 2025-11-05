<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Menu;

class MenuSeeder extends Seeder
{
    public function run(): void
    {
        $menus = [
            [
                'name' => 'Pork BBQ',
                'price' => 25,
                'stock' => 120,
                'image_path' => 'images/menu/porkbbq.jpeg',
            ],
            [
                'name' => 'Chicken BBQ',
                'price' => 35,
                'stock' => 110,
                'image_path' => 'images/menu/chickenbbq.jpeg',
            ],
            [
                'name' => 'Isaw',
                'price' => 12,
                'stock' => 160,
                'image_path' => 'images/menu/isaw.jpeg',
            ],
            [
                'name' => 'Liempo',
                'price' => 210,
                'stock' => 60,
                'image_path' => 'images/menu/liempo.jpeg',
            ],
            [
                'name' => 'Pusit',
                'price' => 180,
                'stock' => 40,
                'image_path' => 'images/menu/pusit.jpeg',
            ],
            [
                'name' => 'Bangus',
                'price' => 190,
                'stock' => 50,
                'image_path' => 'images/menu/bangus.jpeg',
            ],
            [
                'name' => 'Dugo',
                'price' => 15,
                'stock' => 140,
                'image_path' => 'images/menu/dugo.jpeg',
            ],
            [
                'name' => 'Chicken Skin',
                'price' => 20,
                'stock' => 130,
                'image_path' => 'images/menu/chickenskin.jpeg',
            ],
            [
                'name' => 'Hungarian',
                'price' => 95,
                'stock' => 90,
                'image_path' => 'images/menu/hungarian.jpeg',
            ],
            [
                'name' => 'Puso',
                'price' => 15,
                'stock' => 150,
                'image_path' => 'images/menu/puso.jpeg',
            ],
            [
                'name' => 'Rice',
                'price' => 25,
                'stock' => 200,
                'image_path' => 'images/menu/rice.jpeg',
            ],
        ];

        foreach ($menus as $menu) {
            Menu::updateOrCreate(
                ['name' => $menu['name']],
                $menu
            );
        }
    }
}

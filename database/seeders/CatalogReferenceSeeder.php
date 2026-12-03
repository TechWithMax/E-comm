<?php

namespace Database\Seeders;

use App\Models\Colour;
use App\Models\Size;
use Illuminate\Database\Seeder;

class CatalogReferenceSeeder extends Seeder
{
    public function run(): void
    {
        $sizes = [
            ['name' => 'Extra Small', 'code' => 'XS', 'sort_order' => 10],
            ['name' => 'Small', 'code' => 'S', 'sort_order' => 20],
            ['name' => 'Medium', 'code' => 'M', 'sort_order' => 30],
            ['name' => 'Large', 'code' => 'L', 'sort_order' => 40],
            ['name' => 'Extra Large', 'code' => 'XL', 'sort_order' => 50],
            ['name' => 'Double Extra Large', 'code' => 'XXL', 'sort_order' => 60],
            ['name' => 'One Size', 'code' => 'OS', 'sort_order' => 70],
        ];

        foreach ($sizes as $size) {
            Size::updateOrCreate(['code' => $size['code']], $size);
        }

        $colours = [
            ['name' => 'Black', 'hex_code' => '#111111', 'sort_order' => 10],
            ['name' => 'Ivory', 'hex_code' => '#F7F3EA', 'sort_order' => 20],
            ['name' => 'Cream', 'hex_code' => '#E8DCC8', 'sort_order' => 30],
            ['name' => 'Camel', 'hex_code' => '#B08D62', 'sort_order' => 40],
            ['name' => 'Rose', 'hex_code' => '#B76E79', 'sort_order' => 50],
            ['name' => 'Navy', 'hex_code' => '#1F2A44', 'sort_order' => 60],
            ['name' => 'Olive', 'hex_code' => '#5E6653', 'sort_order' => 70],
            ['name' => 'Grey', 'hex_code' => '#8A8A86', 'sort_order' => 80],
            ['name' => 'White', 'hex_code' => '#FFFFFF', 'sort_order' => 90],
        ];

        foreach ($colours as $colour) {
            Colour::updateOrCreate(['name' => $colour['name']], $colour);
        }
    }
}

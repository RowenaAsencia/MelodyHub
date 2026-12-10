<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Setting;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['String', 'Keyboard', 'Percussion', 'Brass', 'Woodwind', 'Electronic', 'Folk'] as $name) {
            Category::firstOrCreate(['name' => "$name Instruments"]);
        }
        Category::firstOrCreate(['name' => 'Musical Accessories']);

        foreach (['Yamaha', 'Fender', 'Gibson', 'Roland', 'Casio', 'Pearl', 'Ibanez', 'Korg'] as $name) {
            Brand::firstOrCreate(['name' => $name]);
        }

        Setting::firstOrCreate(['key' => 'store_name'], ['value' => 'MELODYHUB']);
        Setting::firstOrCreate(['key' => 'low_stock_threshold'], ['value' => '5']);
    }
}

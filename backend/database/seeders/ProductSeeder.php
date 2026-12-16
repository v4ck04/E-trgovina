<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        // [naziv, kategorija (slug), cena u centima, stanje, opis]
        $products = [
            ['Pamučna majica', 'odeca', 1499, 40, 'Udobna majica od 100% pamuka, dostupna u više boja.'],
            ['Duks sa kapuljačom', 'odeca', 3999, 15, 'Topao duks sa kapuljačom i džepom napred.'],
            ['Farmerke slim fit', 'odeca', 4999, 20, 'Klasične farmerke uskog kroja.'],
            ['Patike za trčanje', 'obuca', 7999, 12, 'Lagane patike sa amortizacijom za svakodnevno trčanje.'],
            ['Kožne čizme', 'obuca', 11999, 5, 'Kvalitetne kožne čizme za zimu.'],
            ['Bežične slušalice', 'elektronika', 5999, 25, 'Bluetooth slušalice sa poništavanjem buke i 30h baterije.'],
            ['Pametni sat', 'elektronika', 14999, 8, 'Prati korake, puls i san. Vodootporan.'],
            ['USB-C punjač 65W', 'elektronika', 2499, 50, 'Brzi punjač za laptop i telefon.'],
            ['Na Drini ćuprija', 'knjige', 1299, 30, 'Roman Ive Andrića, dobitnika Nobelove nagrade.'],
            ['Uvod u programiranje', 'knjige', 2999, 10, 'Udžbenik za početnike: promenljive, petlje, funkcije.'],
            ['Saksija keramička', 'kuca-i-basta', 899, 60, 'Ručno rađena keramička saksija prečnika 15 cm.'],
            ['Set baštenskog alata', 'kuca-i-basta', 3499, 0, 'Lopatica, grabulje i makaze u kompletu.'],
        ];

        foreach ($products as [$name, $categorySlug, $price, $stock, $description]) {
            Product::updateOrCreate(
                ['slug' => Str::slug($name)],
                [
                    'name' => $name,
                    'category_id' => Category::where('slug', $categorySlug)->value('id'),
                    'price' => $price,
                    'stock' => $stock,
                    'description' => $description,
                    'is_active' => true,
                ],
            );
        }
    }
}

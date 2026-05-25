<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\Stock;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $faker = \Faker\Factory::create();

        for ($i = 0; $i < 1000; $i++) {
            $product = Product::create([
                'name' => $faker->words(3, true),
                'sku' => 'SKU-' . $faker->unique()->numberBetween(1000, 9999),
                'description' => $faker->sentence(),
                'price' => $faker->randomFloat(2, 100, 50000),
                'category_id' => $faker->numberBetween(1, 4),
                'is_active' => $faker->boolean(90),
            ]);

            Stock::create([
                'product_id' => $product->id,
                'quantity' => $faker->numberBetween(0, 1000),
                'warehouse' => 'main',
            ]);
        }
    }
}
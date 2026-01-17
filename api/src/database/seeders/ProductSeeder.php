<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Product;

/**
 * ProductSeeder seeds the database with a handful of sample
 * medicines.  These provide a starting point for search and order
 * functionality and can be replaced by CSV imports later.
 */
class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $products = [
            [
                'name' => 'Napa',
                'strength' => '500mg',
                'full_name' => 'Napa 500mg',
                'category' => 'Analgesic',
                'sub_category' => 'Paracetamol',
                'mrp' => 2.00,
                'price' => 1.50,
                'prescription_required' => false,
            ],
            [
                'name' => 'Aspirin',
                'strength' => '75mg',
                'full_name' => 'Aspirin 75mg',
                'category' => 'Analgesic',
                'sub_category' => 'NSAID',
                'mrp' => 5.00,
                'price' => 4.00,
                'prescription_required' => false,
            ],
            [
                'name' => 'Antibiotic X',
                'strength' => '250mg',
                'full_name' => 'Antibiotic X 250mg',
                'category' => 'Antibiotic',
                'sub_category' => 'Broad',
                'mrp' => 10.00,
                'price' => 8.00,
                'prescription_required' => true,
            ],
        ];
        foreach ($products as $data) {
            Product::create($data);
        }
        // Index the products in Meilisearch
        Product::makeAllSearchable();
    }
}
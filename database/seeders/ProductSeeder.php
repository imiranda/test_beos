<?php

namespace Database\Seeders;

use App\Models\Currency;
use App\Models\Product;
use App\Models\ProductPrice;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $usdCurrency = Currency::where('symbol', 'USD')->first();
        $eurCurrency = Currency::where('symbol', 'EUR')->first();
        $mxnCurrency = Currency::where('symbol', 'MXN')->first();

        $products = [
            [
                'name' => 'Laptop Dell XPS 15',
                'description' => 'Laptop de alto rendimiento con procesador Intel Core i7, 16GB RAM, 512GB SSD',
                'price' => 1299.99,
                'currency_id' => $usdCurrency->id,
                'tax_cost' => 130.00,
                'manufacturing_cost' => 800.00,
            ],
            [
                'name' => 'iPhone 14 Pro',
                'description' => 'Smartphone Apple con pantalla Super Retina XDR de 6.1 pulgadas, chip A16 Bionic',
                'price' => 999.00,
                'currency_id' => $usdCurrency->id,
                'tax_cost' => 100.00,
                'manufacturing_cost' => 450.00,
            ],
            [
                'name' => 'Samsung Galaxy S23',
                'description' => 'Smartphone Android de última generación con cámara de 50MP',
                'price' => 799.99,
                'currency_id' => $usdCurrency->id,
                'tax_cost' => 80.00,
                'manufacturing_cost' => 400.00,
            ],
            [
                'name' => 'MacBook Pro M2',
                'description' => 'Laptop Apple con chip M2, 16GB RAM, 1TB SSD',
                'price' => 2499.00,
                'currency_id' => $usdCurrency->id,
                'tax_cost' => 250.00,
                'manufacturing_cost' => 1500.00,
            ],
            [
                'name' => 'Sony WH-1000XM5',
                'description' => 'Audífonos inalámbricos con cancelación de ruido premium',
                'price' => 399.99,
                'currency_id' => $usdCurrency->id,
                'tax_cost' => 40.00,
                'manufacturing_cost' => 150.00,
            ],
        ];

        foreach ($products as $productData) {
            $product = Product::create($productData);

            // Crear precios en diferentes divisas para algunos productos
            if ($product->id <= 3) {
                // Precio en EUR
                ProductPrice::create([
                    'product_id' => $product->id,
                    'currency_id' => $eurCurrency->id,
                    'price' => round($product->price * $eurCurrency->exchange_rate, 2),
                ]);

                // Precio en MXN
                ProductPrice::create([
                    'product_id' => $product->id,
                    'currency_id' => $mxnCurrency->id,
                    'price' => round($product->price * $mxnCurrency->exchange_rate, 2),
                ]);
            }
        }
    }
}

<?php

namespace Tests\Feature;

use App\Models\Currency;
use App\Models\Product;
use App\Models\ProductPrice;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Crear divisas de prueba
        Currency::create([
            'name' => 'Dólar Estadounidense',
            'symbol' => 'USD',
            'exchange_rate' => 1.000000,
        ]);

        Currency::create([
            'name' => 'Euro',
            'symbol' => 'EUR',
            'exchange_rate' => 0.920000,
        ]);
    }

    /** @test */
    public function it_can_list_products()
    {
        // Arrange
        $currency = Currency::first();
        Product::factory()->count(3)->create(['currency_id' => $currency->id]);

        // Act
        $response = $this->getJson('/api/products');

        // Assert
        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    '*' => [
                        'id',
                        'name',
                        'description',
                        'price',
                        'currency_id',
                        'tax_cost',
                        'manufacturing_cost',
                        'total_cost',
                    ]
                ],
                'meta'
            ]);
    }

    /** @test */
    public function it_can_create_a_product()
    {
        // Arrange
        $currency = Currency::first();
        $productData = [
            'name' => 'Producto de Prueba',
            'description' => 'Descripción del producto de prueba',
            'price' => 99.99,
            'currency_id' => $currency->id,
            'tax_cost' => 10.00,
            'manufacturing_cost' => 50.00,
        ];

        // Act
        $response = $this->postJson('/api/products', $productData);

        // Assert
        $response->assertStatus(201)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'id',
                    'name',
                    'description',
                    'price',
                    'currency_id',
                    'tax_cost',
                    'manufacturing_cost',
                ]
            ]);

        $this->assertDatabaseHas('products', [
            'name' => 'Producto de Prueba',
            'price' => 99.99,
        ]);
    }

    /** @test */
    public function it_validates_required_fields_when_creating_a_product()
    {
        // Act
        $response = $this->postJson('/api/products', []);

        // Assert
        $response->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'price', 'currency_id']);
    }

    /** @test */
    public function it_can_show_a_product()
    {
        // Arrange
        $currency = Currency::first();
        $product = Product::factory()->create(['currency_id' => $currency->id]);

        // Act
        $response = $this->getJson("/api/products/{$product->id}");

        // Assert
        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'id',
                    'name',
                    'description',
                    'price',
                ]
            ])
            ->assertJson([
                'data' => [
                    'id' => $product->id,
                    'name' => $product->name,
                ]
            ]);
    }

    /** @test */
    public function it_returns_404_when_product_not_found()
    {
        // Act
        $response = $this->getJson('/api/products/999');

        // Assert
        $response->assertStatus(404);
    }

    /** @test */
    public function it_can_update_a_product()
    {
        // Arrange
        $currency = Currency::first();
        $product = Product::factory()->create(['currency_id' => $currency->id]);
        $updateData = [
            'name' => 'Producto Actualizado',
            'price' => 199.99,
        ];

        // Act
        $response = $this->putJson("/api/products/{$product->id}", $updateData);

        // Assert
        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'id' => $product->id,
                    'name' => 'Producto Actualizado',
                ]
            ]);

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'name' => 'Producto Actualizado',
            'price' => 199.99,
        ]);
    }

    /** @test */
    public function it_can_delete_a_product()
    {
        // Arrange
        $currency = Currency::first();
        $product = Product::factory()->create(['currency_id' => $currency->id]);

        // Act
        $response = $this->deleteJson("/api/products/{$product->id}");

        // Assert
        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ]);

        $this->assertSoftDeleted('products', [
            'id' => $product->id,
        ]);
    }

    /** @test */
    public function it_can_list_product_prices()
    {
        // Arrange
        $currency = Currency::first();
        $product = Product::factory()->create(['currency_id' => $currency->id]);
        
        ProductPrice::create([
            'product_id' => $product->id,
            'currency_id' => $currency->id,
            'price' => 99.99,
        ]);

        // Act
        $response = $this->getJson("/api/products/{$product->id}/prices");

        // Assert
        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    '*' => [
                        'id',
                        'product_id',
                        'currency_id',
                        'price',
                    ]
                ]
            ]);
    }

    /** @test */
    public function it_can_create_a_product_price()
    {
        // Arrange
        $usd = Currency::first();
        $eur = Currency::where('symbol', 'EUR')->first();
        $product = Product::factory()->create(['currency_id' => $usd->id]);

        $priceData = [
            'currency_id' => $eur->id,
            'price' => 89.99,
        ];

        // Act
        $response = $this->postJson("/api/products/{$product->id}/prices", $priceData);

        // Assert
        $response->assertStatus(201)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'id',
                    'product_id',
                    'currency_id',
                    'price',
                ]
            ]);

        $this->assertDatabaseHas('product_prices', [
            'product_id' => $product->id,
            'currency_id' => $eur->id,
            'price' => 89.99,
        ]);
    }

    /** @test */
    public function it_prevents_duplicate_product_prices_for_same_currency()
    {
        // Arrange
        $currency = Currency::first();
        $product = Product::factory()->create(['currency_id' => $currency->id]);
        
        ProductPrice::create([
            'product_id' => $product->id,
            'currency_id' => $currency->id,
            'price' => 99.99,
        ]);

        $priceData = [
            'currency_id' => $currency->id,
            'price' => 109.99,
        ];

        // Act
        $response = $this->postJson("/api/products/{$product->id}/prices", $priceData);

        // Assert
        $response->assertStatus(422)
            ->assertJsonValidationErrors(['currency_id']);
    }
}

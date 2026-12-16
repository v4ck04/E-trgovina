<?php

namespace Tests\Feature\Api;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductCatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_catalog_lists_only_active_products(): void
    {
        Product::factory()->count(3)->create();
        Product::factory()->inactive()->create();

        $this->getJson('/api/products')
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonStructure([
                'data' => [['id', 'name', 'slug', 'price', 'currency', 'stock', 'image_url', 'category']],
                'meta' => ['current_page', 'last_page', 'total'],
            ]);
    }

    public function test_catalog_can_be_searched(): void
    {
        Product::factory()->create(['name' => 'Crvena majica']);
        Product::factory()->create(['name' => 'Plave patike']);

        $this->getJson('/api/products?search=majica')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Crvena majica');
    }

    public function test_catalog_can_be_filtered_by_category(): void
    {
        $shoes = Category::factory()->create(['name' => 'Obuća', 'slug' => 'obuca']);
        Product::factory()->for($shoes)->create();
        Product::factory()->create();

        $this->getJson('/api/products?category=obuca')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.category.slug', 'obuca');
    }

    public function test_product_can_be_viewed_by_slug(): void
    {
        $product = Product::factory()->create(['slug' => 'test-proizvod']);

        $this->getJson('/api/products/test-proizvod')
            ->assertOk()
            ->assertJsonPath('data.id', $product->id);
    }

    public function test_inactive_product_is_not_visible(): void
    {
        Product::factory()->inactive()->create(['slug' => 'skriven']);

        $this->getJson('/api/products/skriven')->assertNotFound();
    }

    public function test_categories_are_listed(): void
    {
        Category::factory()->count(2)->create();

        $this->getJson('/api/categories')->assertOk()->assertJsonCount(2, 'data');
    }
}

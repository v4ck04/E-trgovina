<?php

namespace Tests\Feature\Api;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminProductTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->admin = User::factory()->admin()->create();
    }

    public function test_guest_cannot_access_admin_products(): void
    {
        $this->getJson('/api/admin/products')->assertUnauthorized();
    }

    public function test_customer_cannot_access_admin_products(): void
    {
        $this->actingAs(User::factory()->create())
            ->getJson('/api/admin/products')
            ->assertForbidden();
    }

    public function test_admin_sees_inactive_products_too(): void
    {
        Product::factory()->create();
        Product::factory()->inactive()->create();

        $this->actingAs($this->admin)
            ->getJson('/api/admin/products')
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_admin_can_create_product_with_image(): void
    {
        $category = Category::factory()->create();

        $response = $this->actingAs($this->admin)->postJson('/api/admin/products', [
            'name' => 'Nova majica',
            'description' => 'Opis',
            'price' => 1999,
            'stock' => 10,
            'category_id' => $category->id,
            'is_active' => true,
            'image' => UploadedFile::fake()->image('majica.jpg'),
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.slug', 'nova-majica')
            ->assertJsonPath('data.price', 1999)
            ->assertJsonPath('data.category.id', $category->id);

        $product = Product::firstWhere('slug', 'nova-majica');
        $this->assertNotNull($product->image_path);
        Storage::disk('public')->assertExists($product->image_path);
    }

    public function test_slug_is_unique(): void
    {
        Product::factory()->create(['name' => 'Majica', 'slug' => 'majica']);

        $this->actingAs($this->admin)->postJson('/api/admin/products', [
            'name' => 'Majica',
            'price' => 1000,
            'stock' => 1,
        ])->assertCreated()->assertJsonPath('data.slug', 'majica-2');
    }

    public function test_create_product_validates_input(): void
    {
        $this->actingAs($this->admin)->postJson('/api/admin/products', [
            'name' => '',
            'price' => 10,
            'stock' => -1,
            'category_id' => 999,
        ])->assertUnprocessable()->assertJsonValidationErrors(['name', 'price', 'stock', 'category_id']);
    }

    public function test_admin_can_update_product_and_replace_image(): void
    {
        $oldImage = UploadedFile::fake()->image('stara.jpg')->store('products', 'public');
        $product = Product::factory()->create(['name' => 'Stari naziv', 'image_path' => $oldImage]);

        $this->actingAs($this->admin)->postJson("/api/admin/products/{$product->id}", [
            '_method' => 'PUT',
            'name' => 'Novi naziv',
            'price' => 2500,
            'stock' => 3,
            'is_active' => false,
            'image' => UploadedFile::fake()->image('nova.png'),
        ])->assertOk()
            ->assertJsonPath('data.name', 'Novi naziv')
            ->assertJsonPath('data.slug', 'novi-naziv')
            ->assertJsonPath('data.is_active', false);

        Storage::disk('public')->assertMissing($oldImage);
        Storage::disk('public')->assertExists($product->fresh()->image_path);
    }

    public function test_admin_can_remove_image(): void
    {
        $image = UploadedFile::fake()->image('slika.jpg')->store('products', 'public');
        $product = Product::factory()->create(['image_path' => $image]);

        $this->actingAs($this->admin)->putJson("/api/admin/products/{$product->id}", [
            'name' => $product->name,
            'price' => $product->price,
            'stock' => $product->stock,
            'remove_image' => true,
        ])->assertOk()->assertJsonPath('data.image_url', null);

        Storage::disk('public')->assertMissing($image);
    }

    public function test_admin_can_delete_product(): void
    {
        $product = Product::factory()->create();

        $this->actingAs($this->admin)
            ->deleteJson("/api/admin/products/{$product->id}")
            ->assertNoContent();

        $this->assertModelMissing($product);
    }
}

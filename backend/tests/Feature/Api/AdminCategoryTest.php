<?php

namespace Tests\Feature\Api;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminCategoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_cannot_manage_categories(): void
    {
        $this->actingAs(User::factory()->create())
            ->postJson('/api/admin/categories', ['name' => 'Nova'])
            ->assertForbidden();
    }

    public function test_admin_can_create_update_and_delete_category(): void
    {
        $admin = User::factory()->admin()->create();

        $id = $this->actingAs($admin)
            ->postJson('/api/admin/categories', ['name' => 'Sportska oprema'])
            ->assertCreated()
            ->assertJsonPath('data.slug', 'sportska-oprema')
            ->json('data.id');

        $this->actingAs($admin)
            ->putJson("/api/admin/categories/{$id}", ['name' => 'Sport'])
            ->assertOk()
            ->assertJsonPath('data.slug', 'sport');

        $this->actingAs($admin)->deleteJson("/api/admin/categories/{$id}")->assertNoContent();
        $this->assertDatabaseMissing('categories', ['id' => $id]);
    }

    public function test_category_name_must_be_unique(): void
    {
        $admin = User::factory()->admin()->create();
        Category::factory()->create(['name' => 'Knjige']);

        $this->actingAs($admin)
            ->postJson('/api/admin/categories', ['name' => 'Knjige'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('name');
    }

    public function test_deleting_category_keeps_products(): void
    {
        $admin = User::factory()->admin()->create();
        $product = Product::factory()->create();

        $this->actingAs($admin)
            ->deleteJson("/api/admin/categories/{$product->category_id}")
            ->assertNoContent();

        $this->assertNull($product->fresh()->category_id);
    }
}

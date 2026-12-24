<?php

namespace Tests\Feature\Admin;

use App\Models\Category;
use App\Models\Listing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->admin()->create());
    }

    public function test_sellers_cannot_manage_categories(): void
    {
        $this->actingAs(User::factory()->seller()->create())
            ->post(route('admin.categories.store'), ['name' => 'Furniture'])
            ->assertForbidden();

        $this->assertDatabaseEmpty('categories');
    }

    public function test_admin_can_add_a_category(): void
    {
        $this->post(route('admin.categories.store'), ['name' => 'Home furniture'])->assertRedirect(route('admin.categories.index'));

        $this->assertDatabaseHas('categories', ['name' => 'Home furniture', 'slug' => 'home-furniture']);
        $this->get(route('admin.categories.index'))->assertOk()->assertSee('Home furniture was added.');
    }

    public function test_duplicate_name_is_refused(): void
    {
        Category::factory()->bike()->create();

        $this->post(route('admin.categories.store'), ['name' => 'Bike'])->assertSessionHasErrors(['name' => 'This category already exists.']);

        $this->assertDatabaseCount('categories', 1);
    }

    public function test_renaming_keeps_the_slug_and_its_extra_fields(): void
    {
        $category = Category::factory()->bike()->create();

        $this->put(route('admin.categories.update', $category), ['name' => 'Motorbike'])->assertRedirect(route('admin.categories.index'));

        $category->refresh();
        $this->assertSame('Motorbike', $category->name);
        $this->assertSame('bike', $category->slug);
        $this->assertArrayHasKey('kilometres', $category->detailFields());
    }

    public function test_new_category_does_not_take_a_renamed_categorys_slug(): void
    {
        Category::factory()->bike()->create(['name' => 'Motorbike']);

        $this->post(route('admin.categories.store'), ['name' => 'Bike']);

        $this->assertDatabaseHas('categories', ['name' => 'Bike', 'slug' => 'bike-2']);
    }

    public function test_unused_category_can_be_deleted(): void
    {
        $category = Category::factory()->create();

        $this->delete(route('admin.categories.destroy', $category))->assertRedirect(route('admin.categories.index'));

        $this->assertModelMissing($category);
    }

    public function test_category_with_listings_cannot_be_deleted(): void
    {
        $category = Listing::factory()->create()->category;

        $this->delete(route('admin.categories.destroy', $category))->assertSessionHas('error');

        $this->assertModelExists($category);
    }
}

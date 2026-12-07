<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Poll;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CategoryManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_administrator_can_create_a_category(): void
    {
        $this->actingAs(User::factory()->create(['role' => User::ROLE_ADMIN]))
            ->post(route('admin.categories.store'), ['title' => '  Образование  '])
            ->assertRedirect(route('admin.categories.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('categories', [
            'title' => 'Образование',
            'normalized_title' => 'образование',
        ]);
    }

    public function test_category_title_is_unique_ignoring_case_and_outer_whitespace(): void
    {
        $category = Category::factory()->create(['title' => 'Спорт']);

        $this->actingAs(User::factory()->create(['role' => User::ROLE_ADMIN]))
            ->from(route('admin.categories.create'))
            ->post(route('admin.categories.store'), ['title' => ' спорт '])
            ->assertRedirect(route('admin.categories.create'))
            ->assertSessionHasErrors('title');

        $this->assertDatabaseCount('categories', 1);
        $this->assertSame('спорт', $category->fresh()->normalized_title);
    }

    public function test_category_listing_displays_poll_count_without_including_soft_deleted_polls(): void
    {
        $category = Category::factory()->create();
        Poll::factory()->for($category)->create();
        Poll::factory()->for($category)->create()->delete();

        $this->actingAs(User::factory()->create(['role' => User::ROLE_ADMIN]))
            ->get(route('admin.categories.index'))
            ->assertOk()
            ->assertSee($category->title)
            ->assertSee('1');
    }

    public function test_category_cannot_be_deleted_while_it_has_a_soft_deleted_poll(): void
    {
        $category = Category::factory()->create();
        Poll::factory()->for($category)->create()->delete();

        $this->actingAs(User::factory()->create(['role' => User::ROLE_ADMIN]))
            ->delete(route('admin.categories.destroy', $category))
            ->assertRedirect()
            ->assertSessionHasErrors(['category' => 'Нельзя удалить категорию: в ней находится опросов — 1.']);

        $this->assertDatabaseHas('categories', ['id' => $category->id]);
    }

    public function test_database_foreign_key_restricts_category_deletion(): void
    {
        $category = Category::factory()->create();
        Poll::factory()->for($category)->create();

        try {
            DB::table('categories')->where('id', $category->id)->delete();
            $this->fail('The foreign key should prevent deleting a category with polls.');
        } catch (QueryException) {
            $this->assertDatabaseHas('categories', ['id' => $category->id]);
        }
    }

    public function test_analyst_cannot_open_category_management(): void
    {
        $this->actingAs(User::factory()->create(['role' => User::ROLE_ANALYST]))
            ->get(route('admin.categories.index'))
            ->assertForbidden();
    }

    public function test_administrator_can_rename_a_category(): void
    {
        $category = Category::factory()->create(['title' => 'Старое имя']);

        $this->actingAs(User::factory()->create(['role' => User::ROLE_ADMIN]))
            ->put(route('admin.categories.update', $category), ['title' => 'Новое имя'])
            ->assertRedirect(route('admin.categories.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('categories', [
            'id' => $category->id,
            'title' => 'Новое имя',
            'normalized_title' => 'новое имя',
        ]);
    }

    public function test_administrator_can_delete_an_empty_category(): void
    {
        $category = Category::factory()->create();

        $this->actingAs(User::factory()->create(['role' => User::ROLE_ADMIN]))
            ->delete(route('admin.categories.destroy', $category))
            ->assertRedirect(route('admin.categories.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
    }
}

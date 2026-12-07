<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Menu;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicMenuRoutesTest extends TestCase
{
    use RefreshDatabase;

    public function test_menu_page_returns_200(): void
    {
        $category = Category::factory()->create([
            'is_active' => true,
        ]);

        Menu::factory()->create([
            'category_id' => $category->id,
            'is_available' => true,
        ]);

        $this->get('/menu')->assertOk();
    }

    public function test_menu_show_returns_200_for_available_menu(): void
    {
        $category = Category::factory()->create([
            'is_active' => true,
        ]);

        $menu = Menu::factory()->create([
            'category_id' => $category->id,
            'is_available' => true,
        ]);

        $this->get('/menu/'.$menu->slug)->assertOk();
    }

    public function test_menu_show_404_for_unavailable_or_missing(): void
    {
        $category = Category::factory()->create([
            'is_active' => true,
        ]);

        $unavailableMenu = Menu::factory()->create([
            'category_id' => $category->id,
            'is_available' => false,
        ]);

        $this->get('/menu/'.$unavailableMenu->slug)->assertNotFound();
        $this->get('/menu/non-existent')->assertNotFound();
    }
}

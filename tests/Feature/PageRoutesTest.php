<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Menu;
use App\Models\RestaurantTable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PageRoutesTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{string}>
     */
    public static function pageProvider(): array
    {
        return [
            'home' => ['/'],
            'about' => ['/about'],
            'service' => ['/service'],
            'menu' => ['/menu'],
            'cart' => ['/cart'],
            'checkout' => ['/checkout'],
            'status' => ['/status'],
            'booking' => ['/booking'],
            'contact' => ['/contact'],
            'team' => ['/team'],
            'testimonial' => ['/testimonial'],
            'login' => ['/login'],
        ];
    }

    #[DataProvider('pageProvider')]
    public function test_pages_are_rendered(string $uri): void
    {
        if (in_array($uri, ['/cart', '/checkout'], true)) {
            $category = Category::factory()->create();
            $menu = Menu::factory()->create([
                'category_id' => $category->id,
                'is_available' => true,
                'price' => 25000,
            ]);
            $table = RestaurantTable::factory()->create();

            $this->withSession([
                'table_id' => $table->id,
                'cart.'.$table->id => [
                    $menu->slug => [
                        'slug' => $menu->slug,
                        'qty' => 1,
                        'note' => '',
                    ],
                ],
            ])->get($uri)->assertOk();

            return;
        }

        $this->get($uri)->assertOk();
    }

    public function test_register_redirects_to_staff_login(): void
    {
        $this->get('/register')->assertRedirect('/login');
    }

    public function test_staff_login_page_is_rendered(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('Portal Staf')
            ->assertSee('Masuk ke portal')
            ->assertSee('Khusus staf')
            ->assertSee('Ingat saya')
            ->assertSee('Lupa kata sandi?')
            ->assertSee('name="_token"', false)
            ->assertDontSee('Versi demo');
    }

    public function test_menu_detail_is_rendered(): void
    {
        // Buat kategori dan menu di database dulu
        $category = Category::factory()->create([
            'slug' => 'pasta',
            'name' => 'Pasta',
        ]);

        $menu = Menu::factory()->create([
            'slug' => 'spaghetti-carbonara',
            'name' => 'Spaghetti Carbonara',
            'category_id' => $category->id,
            'is_available' => true,
            'price' => 85000,
        ]);

        $this->get('/menu/spaghetti-carbonara')
            ->assertOk()
            ->assertSee('Spaghetti Carbonara');
    }

    public function test_unknown_menu_item_returns_not_found(): void
    {
        $this->get('/menu/non-existent-slug')
            ->assertNotFound();
    }

    public function test_pages_do_not_link_to_static_html_files(): void
    {
        $this->get('/')->assertDontSee('.html"', false);
    }
}

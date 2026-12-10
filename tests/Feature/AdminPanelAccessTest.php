<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPanelAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_access_admin_panel(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk();
    }

    public function test_kasir_cannot_access_admin_panel(): void
    {
        $kasir = User::factory()->kasir()->create();

        $this->actingAs($kasir)
            ->get('/admin')
            ->assertForbidden();
    }

    public function test_inactive_admin_cannot_access_admin_panel(): void
    {
        $admin = User::factory()->admin()->inactive()->create();

        $this->actingAs($admin)
            ->get('/admin')
            ->assertForbidden();
    }

    public function test_guest_redirected_to_login(): void
    {
        $this->get('/admin')
            ->assertRedirect('/login');
    }
}

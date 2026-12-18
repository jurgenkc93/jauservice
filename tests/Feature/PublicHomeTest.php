<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicHomeTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_home_is_identical_with_or_without_a_session(): void
    {
        $home = $this->get('/')->assertOk()->assertViewIs('welcome')
            ->assertSee('Tu mundo,')->assertDontSee('/login')
            ->assertDontSee('JauSession')->assertDontSee('workspace.js')->getContent();
        $admin = User::factory()->create(['is_admin' => true]);
        $response = $this->actingAs($admin)->get('/')->assertOk()->assertDontSee($admin->email);
        $this->assertSame($home, $response->getContent());
        $this->get('/inicio')->assertOk()->assertViewIs('workspace');
    }

    public function test_guests_return_to_home_except_on_explicit_access_and_invitation_links(): void
    {
        foreach (['/inicio', '/tareas', '/usuarios', '/colaboradores'] as $path) {
            $this->get($path)->assertRedirect('/');
        }
        $this->getJson('/api/workspace-tasks')->assertUnauthorized();
        $this->get('/login')->assertOk()->assertViewIs('workspace');
        $this->get('/invitaciones/'.str_repeat('a', 64))->assertOk()->assertViewIs('workspace');
    }
}

<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Database\Seeders\KinshipTypeSeeder;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;
    /**
     * A basic test example.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        $this->seed(KinshipTypeSeeder::class);
        foreach (['/', '/familia', '/familia/1', '/familia/999999', '/negocios', '/negocios/1', '/negocios/999999', '/movimientos', '/login'] as $path) {
            $this->get($path)->assertOk()->assertSee('Raíces')->assertSee('workspace.js')
                ->assertSee('vendor/bootstrap/bootstrap.min.css')
                ->assertSee('js/family-demo.js')->assertDontSee('@vite')->assertDontSee('build/assets');
        }
    }
}

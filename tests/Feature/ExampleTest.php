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
        foreach (['/login'] as $path) {
            $this->get($path)->assertOk()->assertSee('JauService')->assertSee('workspace.js')
                ->assertSee('vendor/bootstrap/bootstrap.min.css')
                ->assertDontSee('js/family-demo.js')->assertDontSee('@vite')->assertDontSee('build/assets');
        }
    }
}

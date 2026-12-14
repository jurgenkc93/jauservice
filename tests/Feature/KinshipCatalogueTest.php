<?php

namespace Tests\Feature;

use Database\Seeders\KinshipTypeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class KinshipCatalogueTest extends TestCase
{
    use RefreshDatabase;

    public function test_catalogue_is_repeatable_and_available_in_family_page(): void
    {
        $this->seed(KinshipTypeSeeder::class);
        $count=DB::table('kinship_types')->count();
        $this->assertGreaterThan(150,$count);
        $this->seed(KinshipTypeSeeder::class);
        $this->assertSame($count,DB::table('kinship_types')->count());
        $this->assertDatabaseHas('kinship_types',['code'=>'father','proximity'=>1]);
        $this->assertDatabaseHas('kinship_types',['code'=>'cousin_1_0','proximity'=>4]);
        $this->actingAs(\App\Models\User::factory()->create())->get('/familia')->assertOk()->assertSee('window.JauKinships',false);
    }
}

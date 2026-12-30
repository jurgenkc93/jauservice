<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('creative_posts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('grid_id')->constrained('creative_campaigns')->cascadeOnDelete();
            $t->string('piece', 7);
            $t->unsignedInteger('position');
            $t->unique(['grid_id', 'piece']);
            $t->index(['grid_id', 'position']);
        });
        DB::table('creative_campaigns')->select('id', 'cards')->chunkById(100, function ($rows) {
            foreach ($rows as $row) {
                $pieces = array_unique(array_map(fn ($key) => substr($key, 0, -1),
                    array_keys(json_decode($row->cards, true, 512, JSON_THROW_ON_ERROR))));
                natsort($pieces);
                foreach (array_values($pieces) as $i => $piece) {
                    DB::table('creative_posts')->insert(['grid_id' => $row->id, 'piece' => $piece, 'position' => $i]);
                }
            }
        });
        Schema::create('creative_post_versions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('grid_id')->constrained('creative_campaigns')->cascadeOnDelete();
            $t->string('slot', 8);
            $t->unsignedInteger('version');
            $t->json('snapshot');
            $t->timestamp('created_at');
            $t->unique(['grid_id', 'slot', 'version']);
        });
        Schema::create('brand_catalogs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('brand_id')->constrained()->cascadeOnDelete();
            $t->foreignId('catalog_id')->nullable()->constrained('service_catalogs')->cascadeOnDelete();
            $t->foreignId('business_product_id')->nullable()->constrained('business_products')->cascadeOnDelete();
            $t->unique(['brand_id', 'business_product_id']);
            $t->char('currency', 3);
            $t->foreignId('authorized_by')->constrained('users');
            $t->timestamp('created_at');
            $t->unique(['brand_id', 'catalog_id']);
        });
        Schema::create('catalog_promotions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('brand_catalog_id')->constrained()->cascadeOnDelete();
            $t->string('product', 512);
            $t->char('source_hash', 64);
            $t->string('terms', 160);
            $t->date('starts_on');
            $t->date('ends_on');
            $t->foreignId('approved_by')->nullable()->constrained('users');
            $t->timestamp('approved_at')->nullable();
            $t->timestamp('revoked_at')->nullable();
            $t->timestamp('created_at');
        });
    }

    public function down(): void
    {
        foreach (['catalog_promotions', 'brand_catalogs', 'creative_post_versions', 'creative_posts'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};

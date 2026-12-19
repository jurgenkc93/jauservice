<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('catalog_state', function (Blueprint $table) {
            $table->id();
            // Null until the first successful import. An empty catalog can be intentional.
            $table->unsignedBigInteger('revision')->nullable();
        });
        DB::table('catalog_state')->insert(['id' => 1]);

        Schema::create('service_catalogs', function (Blueprint $table) {
            $table->id();
            $table->string('code', 64)->unique();
            $table->string('label');
            $table->string('heading')->nullable();
            $table->string('theme', 64)->nullable();
            $table->string('goal');
            $table->string('purpose');
            $table->text('intro');
            $table->string('setup_label');
            $table->json('notes');
            $table->timestamps();
        });

        Schema::create('catalog_packages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('catalog_id')->constrained('service_catalogs')->cascadeOnDelete();
            $table->string('code', 64);
            $table->string('name');
            $table->string('icon')->nullable();
            $table->text('result');
            $table->string('price')->nullable();
            $table->string('price_label')->nullable();
            $table->string('term')->nullable();
            // Preserve the display order of named prices even on MySQL.
            $table->text('modes')->nullable();
            $table->json('limits');
            $table->json('scope');
            $table->json('exclusions')->nullable();
            $table->string('setup', 64)->nullable();
            $table->json('maintenance')->nullable();
            $table->timestamps();
            $table->unique(['catalog_id', 'code']);
        });

        Schema::create('catalog_services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('catalog_id')->constrained('service_catalogs')->cascadeOnDelete();
            $table->string('category', 32);
            $table->string('code', 64);
            $table->unsignedInteger('position');
            $table->string('name');
            $table->string('price')->nullable();
            $table->text('detail');
            $table->timestamps();
            $table->unique(['catalog_id', 'category', 'code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('catalog_services');
        Schema::dropIfExists('catalog_packages');
        Schema::dropIfExists('service_catalogs');
        Schema::dropIfExists('catalog_state');
    }
};

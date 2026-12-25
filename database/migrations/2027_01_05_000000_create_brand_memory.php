<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('brand_memory_scopes', function (Blueprint $t) {
            $t->id();
            $t->uuid('brand_uuid');
            $t->foreign('brand_uuid')->references('uuid')->on('brands')->restrictOnDelete();
            $t->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $t->string('purpose', 24);
            $t->string('destination', 24);
            $t->unique(['brand_uuid', 'actor_id', 'purpose', 'destination'], 'memory_scope_key');
            $t->unsignedInteger('revision')->nullable();
            $t->unsignedInteger('identity_version')->nullable();
            $t->string('schema_version', 20)->nullable();
            $t->char('source_hash', 64)->nullable();
            $t->string('status', 24)->default('inactive');
            $t->timestamp('reconciled_at')->nullable();
            $t->timestamp('failed_at')->nullable();
        });

        Schema::create('brand_memory_sources', function (Blueprint $t) {
            $t->id();
            $t->foreignId('scope_id')->constrained('brand_memory_scopes')->cascadeOnDelete();
            $t->string('source_key', 96);
            $t->unique(['scope_id', 'source_key']);
            $t->char('fingerprint', 64)->nullable();
            $t->boolean('confirmed')->default(false);
            $t->timestamp('retired_at')->nullable();
        });

        Schema::create('brand_memory_runs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('scope_id')->constrained('brand_memory_scopes')->cascadeOnDelete();
            $t->string('operation', 24);
            $t->boolean('manual');
            $t->unsignedInteger('revision');
            $t->unsignedInteger('added');
            $t->unsignedInteger('modified');
            $t->unsignedInteger('removed');
            $t->string('status', 24);
            $t->timestamp('created_at');
            $t->index(['scope_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('brand_memory_runs');
        Schema::dropIfExists('brand_memory_sources');
        Schema::dropIfExists('brand_memory_scopes');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('creative_campaigns', function (Blueprint $t) {
            $t->id();
            $t->uuid('uuid')->unique();
            $t->foreignId('brand_id')->constrained()->cascadeOnDelete();
            $t->foreignId('owner_id')->constrained('users')->cascadeOnDelete();
            $t->json('brief');
            $t->json('cards');
            $t->unsignedInteger('revision')->default(1);
            $t->uuid('service')->nullable();
            $t->string('token_hash', 64)->nullable()->unique();
            $t->timestamp('expires_at')->nullable();
            $t->timestamps();
        });
        Schema::create('creative_jobs', function (Blueprint $t) {
            $t->uuid('uuid')->primary();
            $t->foreignId('campaign_id')->constrained('creative_campaigns')->cascadeOnDelete();
            $t->uuid('service');
            $t->uuid('batch');
            $t->string('slot', 8);
            $t->unsignedInteger('version');
            $t->unsignedBigInteger('brand_revision');
            $t->string('provider', 20);
            $t->string('model', 100);
            $t->string('kind', 10);
            $t->string('state', 16);
            $t->string('lease_hash', 64)->nullable();
            $t->timestamp('expires_at');
            $t->unsignedInteger('reserved_usd_cents')->nullable();
            $t->timestamps();
            $t->unique(['campaign_id', 'slot', 'version']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('creative_jobs');
        Schema::dropIfExists('creative_campaigns');
    }
};

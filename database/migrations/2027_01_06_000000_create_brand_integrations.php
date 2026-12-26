<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('integration_identities', function (Blueprint $t) {
            $t->id();
            $t->uuid('uuid')->unique();
            $t->foreignId('owner_id')->constrained('users')->restrictOnDelete();
            $t->string('name', 100);
            $t->string('instance', 24);
            $t->string('destination', 24);
            $t->boolean('active')->default(false);
            $t->char('token_hash', 64)->nullable()->unique();
            $t->timestamp('expires_at')->nullable();
            $t->timestamp('revoked_at')->nullable();
            $t->timestamp('last_used_at')->nullable();
            $t->timestamps();
        });
        Schema::create('integration_grants', function (Blueprint $t) {
            $t->id();
            $t->uuid('uuid')->unique();
            $t->foreignId('identity_id')->constrained('integration_identities')->cascadeOnDelete();
            $t->uuid('brand_uuid');
            $t->foreign('brand_uuid')->references('uuid')->on('brands')->restrictOnDelete();
            $t->string('purpose', 24);
            $t->string('destination', 24);
            $t->string('operation', 32);
            $t->timestamp('expires_at');
            $t->timestamp('revoked_at')->nullable();
            $t->char('approved_hash', 64)->nullable();
            $t->foreignId('approved_by')->nullable()->constrained('users')->restrictOnDelete();
            $t->timestamp('approved_at')->nullable();
            $t->timestamps();
            $t->index(['identity_id', 'brand_uuid', 'revoked_at'], 'integration_grant_lookup');
        });
        Schema::create('integration_events', function (Blueprint $t) {
            $t->id();
            $t->foreignId('identity_id')->constrained('integration_identities')->restrictOnDelete();
            $t->uuid('grant_uuid')->nullable();
            $t->foreignId('actor_id')->nullable()->constrained('users')->restrictOnDelete();
            $t->uuid('request_id');
            $t->string('operation', 40);
            $t->unsignedSmallInteger('status');
            $t->unsignedInteger('duration_ms');
            $t->timestamp('created_at');
            $t->index(['identity_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('integration_events');
        Schema::dropIfExists('integration_grants');
        Schema::dropIfExists('integration_identities');
    }
};

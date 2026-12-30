<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('creative_brand_settings', function (Blueprint $table) {
            $table->foreignId('brand_id')->primary()->constrained()->cascadeOnDelete();
            $table->foreignId('owner_id')->constrained('users')->cascadeOnDelete();
            $table->string('image', 16)->default('openai');
            $table->string('text', 16)->default('gemini');
            $table->unsignedTinyInteger('variants')->default(1);
            $table->json('caps')->nullable();
            $table->uuid('service')->nullable()->unique();
            $table->char('token_hash', 64)->nullable()->unique();
            $table->timestamp('expires_at')->nullable();
            $table->unsignedInteger('revision')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('creative_brand_settings');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('brands', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('business_projects')->restrictOnDelete();
            $table->string('name', 140);
            $table->string('status', 16)->default('draft');
            $table->json('profile');
            $table->json('guidelines');
            $table->unsignedInteger('revision')->default(1);
            $table->timestamps();
            $table->index(['project_id', 'status']);
        });
        Schema::create('brand_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('brand_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->json('permissions');
            $table->timestamps();
            $table->unique(['brand_id', 'user_id']);
            $table->index('user_id');
        });
        Schema::create('brand_audiences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('brand_id')->constrained()->cascadeOnDelete();
            $table->string('name', 140);
            $table->json('profile');
            $table->timestamps();
            $table->index('brand_id');
        });
        Schema::create('brand_assets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('brand_id')->constrained()->restrictOnDelete();
            $table->string('type', 32);
            $table->string('disk', 64);
            $table->string('path');
            $table->string('format', 12);
            $table->string('mime', 80);
            $table->unsignedBigInteger('size');
            $table->text('description')->nullable();
            $table->text('origin')->nullable();
            $table->text('restrictions')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['brand_id', 'type', 'deleted_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('brand_assets');
        Schema::dropIfExists('brand_audiences');
        Schema::dropIfExists('brand_members');
        Schema::dropIfExists('brands');
    }
};

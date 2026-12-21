<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('example_sites', function (Blueprint $table) {
            $table->id();
            $table->string('sample_key', 80)->nullable()->unique();
            $table->string('name', 100);
            $table->string('slug', 80)->unique();
            $table->string('industry', 100);
            $table->string('package', 20);
            $table->string('status', 16)->default('draft');
            $table->string('description', 280);
            $table->string('cover')->nullable();
            $table->string('illustration', 20);
            $table->char('primary_color', 7);
            $table->char('accent_color', 7);
            $table->json('sections');
            $table->json('contacts');
            $table->unsignedInteger('revision')->default(1);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('example_sites');
    }
};

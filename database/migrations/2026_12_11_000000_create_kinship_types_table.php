<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('kinship_types', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('label');
            $table->string('category');
            $table->unsignedInteger('proximity')->nullable();
            $table->integer('generation_offset')->nullable();
            $table->string('structural_role')->nullable();
            $table->text('description');
        });
    }

    public function down(): void { Schema::dropIfExists('kinship_types'); }
};

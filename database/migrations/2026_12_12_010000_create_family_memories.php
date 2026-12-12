<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('family_profiles', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tree_id')->constrained('family_trees')->cascadeOnDelete();
            $t->unsignedBigInteger('person_id');
            $t->longText('content');
            $t->unsignedInteger('revision')->default(0);
            $t->timestamps();
            $t->unique(['tree_id', 'person_id']);
        });
        Schema::create('family_assets', function (Blueprint $t) {
            $t->id();
            $t->foreignId('profile_id')->constrained('family_profiles')->cascadeOnDelete();
            $t->string('client_id', 100);
            $t->string('kind', 20);
            $t->string('path');
            $t->string('name');
            $t->string('mime', 150);
            $t->unsignedBigInteger('size');
            $t->timestamps();
            $t->unique(['profile_id', 'client_id']);
        });
        Schema::create('family_imports', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tree_id')->constrained('family_trees')->cascadeOnDelete();
            $t->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $t->string('source', 64);
            $t->unsignedBigInteger('source_person_id');
            $t->unsignedBigInteger('person_id');
            $t->timestamps();
            $t->unique(['tree_id', 'user_id', 'source', 'source_person_id'], 'family_import_identity');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('family_imports');
        Schema::dropIfExists('family_assets');
        Schema::dropIfExists('family_profiles');
    }
};

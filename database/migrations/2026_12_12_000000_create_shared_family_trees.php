<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('family_trees', function (Blueprint $t) {
            $t->id();$t->string('name');$t->foreignId('owner_id')->constrained('users');
            $t->longText('people');$t->unsignedInteger('revision')->default(1);$t->timestamps();
        });
        Schema::create('family_members', function (Blueprint $t) {
            $t->id();$t->foreignId('tree_id')->constrained('family_trees')->cascadeOnDelete();
            $t->foreignId('user_id')->constrained('users')->cascadeOnDelete();$t->string('role')->default('collaborator');
            $t->unique(['tree_id','user_id']);$t->timestamps();
        });
        Schema::create('family_invitations', function (Blueprint $t) {
            $t->id();$t->foreignId('tree_id')->constrained('family_trees')->cascadeOnDelete();
            $t->foreignId('created_by')->constrained('users');$t->string('email');$t->string('token_hash',64)->unique();
            $t->unsignedBigInteger('person_id')->nullable();$t->timestamp('expires_at');$t->timestamp('accepted_at')->nullable();$t->timestamps();
        });
    }
    public function down(): void
    {Schema::dropIfExists('family_invitations');Schema::dropIfExists('family_members');Schema::dropIfExists('family_trees');}
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('workspace_collaborators', function (Blueprint $t) {
            $t->id();
            $t->foreignId('owner_id')->constrained('users')->cascadeOnDelete();
            $t->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $t->timestamps();
            $t->unique(['owner_id', 'user_id']);
        });
        Schema::create('workspace_tasks', function (Blueprint $t) {
            $t->id();
            $t->foreignId('owner_id')->constrained('users')->cascadeOnDelete();
            $t->foreignId('author_id')->constrained('users')->restrictOnDelete();
            $t->string('client_id', 80);
            $t->foreignId('parent_id')->nullable()->constrained('workspace_tasks')->restrictOnDelete();
            $t->unsignedBigInteger('business_id')->nullable(); // Business client ID within owner account.
            $t->string('title', 120);
            $t->text('description')->nullable();
            $t->string('status', 30);
            $t->string('priority', 10);
            $t->string('tag', 40);
            $t->date('starts_on');
            $t->date('ends_on');
            $t->unsignedSmallInteger('progress')->default(0);
            $t->unsignedInteger('revision')->default(1);
            $t->timestamps();
            $t->unique(['owner_id', 'client_id']);
            $t->index(['owner_id', 'author_id']);
        });
        Schema::create('workspace_task_comments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('task_id')->constrained('workspace_tasks')->cascadeOnDelete();
            $t->foreignId('author_id')->constrained('users')->restrictOnDelete();
            $t->uuid('client_id');
            $t->text('body');
            $t->timestamps();
            $t->unique(['task_id', 'client_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('workspace_task_comments');
        // SQLite applies the self-reference's RESTRICT rule during DROP TABLE.
        // Detach children only when rolling back the entire task feature.
        if (Schema::hasTable('workspace_tasks')) DB::table('workspace_tasks')->whereNotNull('parent_id')->update(['parent_id'=>null]);
        Schema::dropIfExists('workspace_tasks');
        Schema::dropIfExists('workspace_collaborators');
    }
};

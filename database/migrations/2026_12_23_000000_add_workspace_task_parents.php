<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // The first parent stays in workspace_tasks.parent_id for existing clients.
        Schema::create('workspace_task_extra_parents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('task_id')->constrained('workspace_tasks')->cascadeOnDelete();
            $table->foreignId('parent_id')->constrained('workspace_tasks')->restrictOnDelete();
            $table->unique(['task_id', 'parent_id']);
            $table->index('parent_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('workspace_task_extra_parents');
    }
};

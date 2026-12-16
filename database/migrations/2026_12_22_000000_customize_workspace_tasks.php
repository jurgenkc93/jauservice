<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('workspace_task_workflows', function (Blueprint $table) {
            $table->foreignId('owner_id')->primary()->constrained('users')->cascadeOnDelete();
            $table->json('statuses');
            $table->unsignedInteger('revision');
        });

        Schema::table('workspace_tasks', function (Blueprint $table) {
            // The original tag remains the first selection, including on older tasks.
            $table->json('extra_tags')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('workspace_tasks', function (Blueprint $table) {
            $table->dropColumn('extra_tags');
        });
        Schema::dropIfExists('workspace_task_workflows');
    }
};

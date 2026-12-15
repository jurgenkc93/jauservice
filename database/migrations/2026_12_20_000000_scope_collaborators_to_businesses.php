<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('business_collaborators', function (Blueprint $t) {
            $t->id();
            $t->foreignId('project_id')->constrained('business_projects')->cascadeOnDelete();
            $t->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $t->timestamps();
            $t->unique(['project_id', 'user_id']);
        });
        $this->copyExistingAccess();
    }

    public function copyExistingAccess(): void
    {
        // Preserve previously granted access only for the owner's existing projects.
        // The old table remains archived; it no longer authorizes any runtime access.
        DB::table('workspace_collaborators')->orderBy('id')->chunkById(200, function ($rows) {
            foreach ($rows as $row) {
                $projects = DB::table('business_projects')->where('user_id', $row->owner_id)->pluck('id');
                foreach ($projects as $id) DB::table('business_collaborators')->insertOrIgnore([
                    'project_id' => $id, 'user_id' => $row->user_id,
                    'created_at' => $row->created_at, 'updated_at' => $row->updated_at,
                ]);
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('business_collaborators');
    }
};

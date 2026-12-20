<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('business_movements', function (Blueprint $table) {
            $table->string('ticket_business_name')->nullable();
        });

        // Older standalone movements have no historical name. Sales keep their own snapshot.
        DB::table('business_projects')->select('id', 'content')->chunkById(250, function ($projects) {
            foreach ($projects as $project) {
                $name = json_decode($project->content, true)['name'] ?? null;
                if ($name !== null) {
                    DB::table('business_movements')->where('project_id', $project->id)
                        ->whereNull('sale_id')->whereNull('ticket_business_name')
                        ->update(['ticket_business_name' => $name]);
                }
            }
        });
    }

    public function down(): void
    {
        Schema::table('business_movements', function (Blueprint $table) {
            $table->dropColumn('ticket_business_name');
        });
    }
};

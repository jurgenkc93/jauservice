<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('business_projects',function(Blueprint $table){
            $table->string('image_path')->nullable();
            $table->string('image_mime',40)->nullable();
            $table->unsignedInteger('image_size')->nullable();
            $table->uuid('image_version')->nullable();
        });
    }
    public function down(): void {
        Schema::table('business_projects',fn(Blueprint $table)=>$table->dropColumn(['image_path','image_mime','image_size','image_version']));
    }
};

<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::table('users',function(Blueprint $table){
            $table->boolean('is_blocked')->default(false);
            $table->unsignedInteger('auth_version')->default(1);
            $table->unsignedInteger('account_revision')->default(1);
            $table->softDeletes();
        });
    }
    public function down(): void {
        Schema::table('users',fn(Blueprint $table)=>$table->dropColumn(['is_blocked','auth_version','account_revision','deleted_at']));
    }
};

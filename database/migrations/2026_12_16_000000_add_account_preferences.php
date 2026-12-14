<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::table('users',function(Blueprint $table){
            $table->string('timezone',64)->default('UTC');
            $table->string('locale',10)->default('es-MX');
        });
    }
    public function down(): void {
        Schema::table('users',fn(Blueprint $table)=>$table->dropColumn(['timezone','locale']));
    }
};

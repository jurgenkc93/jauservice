<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('catalog_state', function (Blueprint $table) {
            $table->unsignedInteger('seed_version')->default(0);
        });
        Schema::table('catalog_packages', function (Blueprint $table) {
            $table->unsignedInteger('position')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('catalog_packages', function (Blueprint $table) {
            $table->dropColumn('position');
        });
        Schema::table('catalog_state', function (Blueprint $table) {
            $table->dropColumn('seed_version');
        });
    }
};

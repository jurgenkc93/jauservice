<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('portfolios', function (Blueprint $table) {
            $table->id();
            $table->longText('draft')->nullable();
            $table->longText('published')->nullable();
            $table->string('password_hash')->nullable();
            $table->uuid('access_version')->nullable();
            $table->unsignedBigInteger('revision')->default(0);
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
        });

        // One shared document for the site. No public content or default password.
        DB::table('portfolios')->insert(['id' => 1, 'created_at' => now(), 'updated_at' => now()]);
    }

    public function down(): void
    {
        Schema::dropIfExists('portfolios');
    }
};

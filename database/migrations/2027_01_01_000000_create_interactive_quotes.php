<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quote_settings', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('months')->default(1);
            $table->unsignedInteger('revision')->default(1);
            $table->json('rules');
        });
        DB::table('quote_settings')->insert(['id' => 1, 'rules' => '{}']);

        Schema::create('interactive_quotes', function (Blueprint $table) {
            $table->id();
            $table->string('owner_key', 80)->index();
            $table->foreignId('previous_id')->nullable()->unique()->constrained('interactive_quotes');
            $table->unsignedInteger('version')->default(1);
            $table->unsignedInteger('revision')->default(1);
            $table->string('status', 16)->default('draft');
            $table->date('issued_on')->nullable();
            $table->date('valid_until')->nullable();
            $table->json('selection');
            $table->json('snapshot');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('interactive_quotes');
        Schema::dropIfExists('quote_settings');
    }
};

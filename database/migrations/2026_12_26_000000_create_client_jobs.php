<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quote_clients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('email')->nullable();
            $table->string('phone', 40)->nullable();
            $table->unsignedInteger('revision')->default(0);
            $table->timestamps();
        });

        Schema::create('client_jobs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained('quote_clients')->restrictOnDelete();
            $table->string('title');
            $table->string('status', 32);
            $table->text('internal_notes')->nullable();
            // Freeze the recipient and negotiated lines independently of later catalog changes.
            $table->string('recipient');
            $table->json('items');
            $table->text('terms')->nullable();
            $table->date('issued_on');
            $table->date('valid_until')->nullable();
            $table->char('share_token', 64)->nullable()->unique();
            $table->unsignedInteger('revision')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('client_jobs');
        Schema::dropIfExists('quote_clients');
    }
};

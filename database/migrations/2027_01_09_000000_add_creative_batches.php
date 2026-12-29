<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('creative_batches', function (Blueprint $table) {
            $table->uuid('uuid')->primary();
            $table->foreignId('grid_id')->constrained('creative_campaigns')->cascadeOnDelete();
            $table->char('authorization', 64);
            $table->unsignedInteger('estimate');
            $table->timestamp('authorized_until');
            $table->json('notice')->nullable();
            $table->timestamps();
        });
        Schema::table('creative_jobs', function (Blueprint $table) {
            $table->char('scope_hash', 64)->nullable();
            $table->char('budget_month', 7)->nullable();
            $table->unsignedSmallInteger('attempt')->default(1);
            $table->unsignedSmallInteger('claims')->default(0);
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('released_at')->nullable();
            $table->unsignedInteger('actual_usd_cents')->nullable();
            $table->char('evidence_hash', 64)->nullable();
            $table->index(['batch', 'state']);
            $table->index(['budget_month', 'provider']);
        });
    }

    public function down(): void
    {
        Schema::table('creative_jobs', function (Blueprint $table) {
            $table->dropIndex(['batch', 'state']);
            $table->dropIndex(['budget_month', 'provider']);
            $table->dropColumn(['scope_hash', 'budget_month', 'attempt', 'claims', 'sent_at', 'released_at', 'actual_usd_cents', 'evidence_hash']);
        });
        Schema::dropIfExists('creative_batches');
    }
};

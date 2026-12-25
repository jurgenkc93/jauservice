<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('client_jobs', function (Blueprint $table) {
            $table->foreignId('interactive_quote_id')->nullable()->constrained('interactive_quotes')->restrictOnDelete();
            $table->unsignedSmallInteger('quote_proposal')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('client_jobs', function (Blueprint $table) {
            $table->dropConstrainedForeignId('interactive_quote_id');
            $table->dropColumn('quote_proposal');
        });
    }
};

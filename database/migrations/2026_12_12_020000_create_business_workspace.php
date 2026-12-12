<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('business_ledgers', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $t->unsignedInteger('revision')->default(0);
            $t->string('operation_id', 80)->nullable();
            $t->string('request_hash', 64)->nullable();
            $t->timestamps();
        });
        Schema::create('business_projects', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->unsignedBigInteger('client_id');
            $t->longText('content');
            $t->timestamps();
            $t->unique(['user_id','client_id']);
        });
        Schema::create('business_products', function (Blueprint $t) {
            $this->record($t);
            $t->unsignedBigInteger('price_cents');
        });
        Schema::create('business_sales', function (Blueprint $t) {
            $this->record($t);
            $t->date('occurred_on');
            $t->unsignedBigInteger('total_cents');
        });
        Schema::create('business_movements', function (Blueprint $t) {
            $this->record($t);
            $t->foreignId('sale_id')->nullable()->unique()->constrained('business_sales');
            $t->date('occurred_on');
            $t->string('type', 10);
            $t->unsignedBigInteger('amount_cents');
        });
        Schema::create('business_closings', function (Blueprint $t) {
            $this->record($t);
            $t->date('starts_on');
            $t->date('ends_on');
            $t->string('status', 10);
            $t->unsignedBigInteger('opening_cents');
            $t->bigInteger('expected_cents');
        });
        Schema::create('business_imports', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('source', 64);
            $t->string('entity', 20);
            $t->string('source_id', 80);
            $t->string('target_id', 80);
            $t->timestamps();
            $t->unique(['user_id','source','entity','source_id'], 'business_import_identity');
        });
    }

    private function record(Blueprint $t): void
    {
        $t->id();
        $t->foreignId('user_id')->constrained()->cascadeOnDelete();
        $t->foreignId('project_id')->constrained('business_projects')->cascadeOnDelete();
        $t->string('client_id', 80);
        // Immutable sales include their item/name/price snapshots; closings include movement IDs.
        $t->longText('content');
        $t->timestamps();
        $t->unique(['user_id','client_id']);
    }

    public function down(): void
    {
        foreach (['business_imports','business_closings','business_movements','business_sales',
            'business_products','business_projects','business_ledgers'] as $table) Schema::dropIfExists($table);
    }
};

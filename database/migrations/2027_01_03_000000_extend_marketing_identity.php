<?php

use App\Models\Brand;
use App\Services\BrandHistory;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    private const EXISTING = ['brands', 'brand_assets', 'brand_audiences'];

    public function up(): void
    {
        foreach (self::EXISTING as $name) {
            Schema::table($name, fn (Blueprint $t) => $t->uuid('uuid')->nullable());
            DB::table($name)->select('id')->chunkById(200, function ($rows) use ($name) {
                foreach ($rows as $row) {
                    DB::table($name)->where('id', $row->id)->update(['uuid' => (string) Str::uuid()]);
                }
            });
            Schema::table($name, fn (Blueprint $t) => $t->uuid('uuid')->nullable(false)->change());
            Schema::table($name, fn (Blueprint $t) => $t->unique('uuid'));
        }
        Schema::table('brand_assets', function (Blueprint $t) {
            $t->string('classification', 24)->default('reference');
            $t->string('author')->nullable();
            $t->text('license')->nullable();
            $t->date('rights_until')->nullable();
            $t->unsignedInteger('width')->nullable();
            $t->unsignedInteger('height')->nullable();
            $t->char('sha256', 64)->nullable();
            $t->boolean('allow_local')->default(false);
            $t->boolean('allow_external')->default(false);
            $t->boolean('allow_training')->default(false);
            $t->boolean('in_identity')->default(true);
        });

        Schema::create('brand_versions', function (Blueprint $t) {
            $t->id();
            $t->uuid('uuid')->unique();
            $t->foreignId('brand_id')->constrained()->restrictOnDelete();
            $t->unsignedInteger('number');
            $t->string('schema_version', 16);
            $t->json('snapshot');
            $t->char('fingerprint', 64);
            $t->foreignId('author_id')->nullable()->constrained('users')->restrictOnDelete();
            $t->string('description');
            $t->unsignedInteger('restored_from')->nullable();
            $t->timestamp('created_at');
            $t->unique(['brand_id', 'number']);
        });
        Schema::create('brand_preferences', function (Blueprint $t) {
            $t->id();
            $t->uuid('uuid')->unique();
            $t->foreignId('brand_id')->constrained()->restrictOnDelete();
            $t->string('category', 32);
            $t->string('name', 140);
            $t->text('description');
            $t->string('priority', 20);
            $t->string('origin', 24);
            $t->string('status', 16)->default('proposed');
            $t->date('starts_on')->nullable();
            $t->date('ends_on')->nullable();
            $t->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $t->foreignId('approved_by')->nullable()->constrained('users')->restrictOnDelete();
            $t->timestamp('approved_at')->nullable();
            $t->text('notes')->nullable();
            $t->timestamps();
            $t->index(['brand_id', 'status']);
        });

        // Every row is an explicit decision. No decision means deny by default.
        Schema::create('brand_ai_policies', function (Blueprint $t) {
            $t->id();
            $t->foreignId('brand_id')->constrained()->restrictOnDelete();
            $t->unsignedInteger('revision');
            $t->json('settings');
            $t->foreignId('author_id')->constrained('users')->restrictOnDelete();
            $t->timestamp('created_at');
            $t->unique(['brand_id', 'revision']);
        });
        Schema::create('brand_changes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('brand_id')->constrained()->restrictOnDelete();
            $t->unsignedInteger('revision');
            $t->string('reason', 40);
            $t->foreignId('actor_id')->nullable()->constrained('users')->restrictOnDelete();
            $t->json('detail')->nullable();
            $t->timestamp('created_at');
            $t->unique(['brand_id', 'revision']);
        });

        foreach (['brand_versions', 'brand_ai_policies'] as $table) {
            foreach (['update', 'delete'] as $action) {
                $sql = "CREATE TRIGGER {$table}_deny_{$action} BEFORE {$action} ON {$table} FOR EACH ROW ";
                DB::unprepared($sql.(DB::getDriverName() === 'sqlite'
                    ? "BEGIN SELECT RAISE(ABORT, 'Immutable marketing history'); END"
                    : "SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Immutable marketing history'"));
            }
        }

        // No filesystem or external requests during migration.
        Brand::query()->chunkById(50, function ($brands) {
            foreach ($brands as $brand) {
                BrandHistory::record($brand, null, 'Identidad previa a la fase 1.1');
                BrandHistory::invalidate($brand, 'baseline');
            }
        });
    }

    public function down(): void
    {
        foreach (['brand_changes', 'brand_ai_policies', 'brand_preferences', 'brand_versions'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('brand_assets', fn (Blueprint $t) => $t->dropColumn([
            'classification', 'author', 'license', 'rights_until', 'width', 'height', 'sha256',
            'allow_local', 'allow_external', 'allow_training', 'in_identity',
        ]));
        foreach (array_reverse(self::EXISTING) as $name) {
            Schema::table($name, fn (Blueprint $t) => $t->dropUnique(['uuid']));
            Schema::table($name, fn (Blueprint $t) => $t->dropColumn('uuid'));
        }
    }
};

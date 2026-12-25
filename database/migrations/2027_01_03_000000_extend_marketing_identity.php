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
            if (! Schema::hasColumn($name, 'uuid')) {
                Schema::table($name, fn (Blueprint $t) => $t->uuid('uuid')->nullable());
            }
            DB::table($name)->whereNull('uuid')->select('id')->chunkById(200, function ($rows) use ($name) {
                foreach ($rows as $row) {
                    DB::table($name)->where('id', $row->id)->update(['uuid' => (string) Str::uuid()]);
                }
            });
            Schema::table($name, fn (Blueprint $t) => $t->uuid('uuid')->nullable(false)->change());
            if (! Schema::hasIndex($name, ['uuid'], 'unique')) {
                Schema::table($name, fn (Blueprint $t) => $t->unique('uuid'));
            }
        }
        foreach ([
            'classification' => fn (Blueprint $table) => $table->string('classification', 24)->default('reference'),
            'author' => fn (Blueprint $table) => $table->string('author')->nullable(),
            'license' => fn (Blueprint $table) => $table->text('license')->nullable(),
            'rights_until' => fn (Blueprint $table) => $table->date('rights_until')->nullable(),
            'width' => fn (Blueprint $table) => $table->unsignedInteger('width')->nullable(),
            'height' => fn (Blueprint $table) => $table->unsignedInteger('height')->nullable(),
            'sha256' => fn (Blueprint $table) => $table->char('sha256', 64)->nullable(),
            'allow_local' => fn (Blueprint $table) => $table->boolean('allow_local')->default(false),
            'allow_external' => fn (Blueprint $table) => $table->boolean('allow_external')->default(false),
            'allow_training' => fn (Blueprint $table) => $table->boolean('allow_training')->default(false),
            'in_identity' => fn (Blueprint $table) => $table->boolean('in_identity')->default(true),
        ] as $column => $definition) {
            if (! Schema::hasColumn('brand_assets', $column)) {
                Schema::table('brand_assets', $definition);
            }
        }

        $this->createHistoryTable('brand_versions', function (Blueprint $t) {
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
        $this->createHistoryTable('brand_preferences', function (Blueprint $t) {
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
        $this->createHistoryTable('brand_ai_policies', function (Blueprint $t) {
            $t->id();
            $t->foreignId('brand_id')->constrained()->restrictOnDelete();
            $t->unsignedInteger('revision');
            $t->json('settings');
            $t->foreignId('author_id')->constrained('users')->restrictOnDelete();
            $t->timestamp('created_at');
            $t->unique(['brand_id', 'revision']);
        });
        $this->createHistoryTable('brand_changes', function (Blueprint $t) {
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
                $name = "{$table}_deny_{$action}";
                $sqlite = DB::getDriverName() === 'sqlite';
                $sql = "CREATE TRIGGER {$name} BEFORE {$action} ON {$table} FOR EACH ROW ";
                $body = $sqlite
                    ? "BEGIN SELECT RAISE(ABORT, 'Immutable marketing history'); END"
                    : "SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Immutable marketing history'";
                $existing = $sqlite
                    ? DB::selectOne("SELECT sql AS definition FROM sqlite_master WHERE type = 'trigger' AND name = ?", [$name])
                    : DB::selectOne('SELECT ACTION_STATEMENT AS definition, EVENT_OBJECT_TABLE AS target_table, ACTION_TIMING AS timing, EVENT_MANIPULATION AS event FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA = DATABASE() AND TRIGGER_NAME = ?', [$name]);
                if ($existing) {
                    $normalize = fn (string $value) => strtolower(preg_replace('/\s+/', ' ', trim($value)));
                    if ($normalize($existing->definition) !== $normalize($sqlite ? $sql.$body : $body)
                        || (! $sqlite && ($existing->target_table !== $table || $existing->timing !== 'BEFORE' || strtolower($existing->event) !== $action))) {
                        throw new RuntimeException('Unexpected marketing history trigger definition: '.$name);
                    }
                    continue;
                }
                DB::unprepared($sql.$body);
            }
        }

        // No filesystem or external requests during migration.
        Brand::query()->chunkById(50, function ($brands) {
            foreach ($brands as $brand) {
                DB::transaction(function () use ($brand) {
                    if (! $brand->versions()->exists()) {
                        BrandHistory::record($brand, null, 'Identidad previa a la fase 1.1');
                    }
                    if (! DB::table('brand_changes')->where('brand_id', $brand->id)->where('revision', $brand->revision)->exists()) {
                        BrandHistory::invalidate($brand, 'baseline');
                    }
                });
            }
        });
    }

    private function createHistoryTable(string $name, Closure $definition): void
    {
        if (! Schema::hasTable($name)) {
            Schema::create($name, $definition);

            return;
        }
        $blueprint = new Blueprint(DB::connection(), $name);
        $definition($blueprint);
        $columns = array_map(fn ($column) => $column->name, $blueprint->getColumns());
        if (! Schema::hasColumns($name, $columns)) {
            throw new RuntimeException('Incomplete marketing history table: '.$name);
        }
        foreach ($blueprint->getCommands() as $command) {
            if ($command->name === 'unique' && ! Schema::hasIndex($name, $command->columns, 'unique')) {
                throw new RuntimeException('Missing unique index on marketing history table: '.$name);
            }
        }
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

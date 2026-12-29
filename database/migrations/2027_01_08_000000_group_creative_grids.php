<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('marketing_campaigns', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('brand_id')->constrained()->cascadeOnDelete();
            $table->foreignId('owner_id')->constrained('users')->cascadeOnDelete();
            $table->json('strategy');
            $table->timestamps();
        });

        Schema::table('creative_campaigns', function (Blueprint $table) {
            $table->foreignId('marketing_campaign_id')->nullable()->constrained()->cascadeOnDelete();
        });

        // Preserve grid UUIDs, job references and service tokens. Names alone cannot identify a campaign.
        DB::table('creative_campaigns')->select('id', 'brand_id', 'owner_id', 'brief', 'created_at', 'updated_at')
            ->chunkById(100, function ($rows) {
                foreach ($rows as $row) {
                    $brief = json_decode($row->brief, true, 512, JSON_THROW_ON_ERROR);
                    $strategy = array_intersect_key($brief, array_flip(['name', 'objective', 'audience', 'offer', 'cta']));
                    $id = DB::table('marketing_campaigns')->insertGetId([
                        'uuid' => (string) Str::uuid(), 'brand_id' => $row->brand_id, 'owner_id' => $row->owner_id,
                        'strategy' => json_encode($strategy, JSON_THROW_ON_ERROR),
                        'created_at' => $row->created_at, 'updated_at' => $row->updated_at,
                    ]);
                    DB::table('creative_campaigns')->where('id', $row->id)->update(['marketing_campaign_id' => $id]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('creative_campaigns', fn (Blueprint $table) => $table->dropConstrainedForeignId('marketing_campaign_id'));
        Schema::dropIfExists('marketing_campaigns');
    }
};

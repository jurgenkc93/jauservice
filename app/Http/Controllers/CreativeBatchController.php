<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\CreativeCampaign;
use App\Services\Creative\BatchAuthorization;
use App\Services\Creative\BatchQueue;
use App\Services\Creative\GenerationStatus;
use App\Services\Creative\Studio;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

final class CreativeBatchController
{
    private function selection(Request $request): array
    {
        return $request->validate([
            'kind' => 'required|in:image,text', 'mode' => 'required|in:selected,missing,replace,retry,regenerate',
            'slots' => 'required_if:mode,selected,replace,regenerate|array|list|max:'.(count(Studio::VARIANTS) * max(3, config('creative.grid_capacity'))),
            'slots.*' => 'string|distinct|regex:/^P[0-9]{2,6}['.implode('', Studio::VARIANTS).']$/D',
            'retry' => 'required_if:mode,retry|uuid',
        ]);
    }

    private function grid(Brand $brand, string $campaign, bool $lock = false): CreativeCampaign
    {
        Gate::authorize('integrate', $brand);

        return CreativeCampaign::where('owner_id', auth()->id())->where('brand_id', $brand->id)
            ->whereUuid($campaign)->when($lock, fn ($q) => $q->lockForUpdate())->firstOrFail();
    }

    // El navegador puede volver al POST de vista previa si la validación falla.
    public function back(Brand $brand, string $campaign)
    {
        session()->keep('errors');

        return redirect()->route('creative.show', [$brand, $campaign])->withFragment('batches');
    }

    public function preview(Request $request, Brand $brand, string $campaign)
    {
        $item = $this->grid($brand, $campaign);
        $preview = BatchAuthorization::preview($brand, $item, $this->selection($request));

        return response()->view('marketing.creative.preview', compact('item', 'brand', 'preview') + ['plan' => $item->marketingCampaign])
            ->header('Cache-Control', 'private, no-store');
    }

    public static function history(CreativeCampaign $item)
    {
        $batches = DB::table('creative_batches')->where('grid_id', $item->id)->latest('created_at')->orderByDesc('uuid')->get();
        $groups = BatchQueue::jobs($item)->whereIn('batch', $batches->pluck('uuid'))->orderBy('slot')
            ->get(['batch', 'uuid', 'slot', 'kind', 'state', 'version', 'provider', 'model', 'attempt', 'released_at',
                'reserved_usd_cents', 'actual_usd_cents'])->groupBy('batch');

        foreach ($batches as $batch) {
            $batch->jobs = $groups->get($batch->uuid, collect());
            $batch->counts = BatchQueue::counts($batch->jobs);
            $batch->reserved = $batch->jobs->whereNull('released_at')->whereNull('actual_usd_cents')->sum('reserved_usd_cents');
        }

        return $batches;
    }

    public function progress(Brand $brand, string $campaign)
    {
        return DB::transaction(function () use ($brand, $campaign) {
            $brand = Brand::lockForUpdate()->findOrFail($brand->id);
            $item = $this->grid($brand, $campaign, true);
            BatchQueue::sweep($brand, $item);
            $batches = self::history($item);
            $snapshot = GenerationStatus::snapshot($item);

            return response()->view('marketing.creative.progress', compact('brand', 'item', 'batches', 'snapshot'))
                ->header('Cache-Control', 'private, no-store');
        }, 3);
    }

    public function change(Request $request, Brand $brand, string $campaign)
    {
        $input = $request->validate(['operation' => 'required|in:confirm,cancel,reconcile', 'uuid' => 'required|uuid']);

        return DB::transaction(function () use ($request, $brand, $campaign, $input) {
            $brand = Brand::lockForUpdate()->findOrFail($brand->id);
            $item = $this->grid($brand, $campaign, true);
            $id = $input['uuid'];
            $back = redirect()->route('creative.show', [$brand, $campaign])->withFragment('batch-'.$id);
            $batch = DB::table('creative_batches')->where('grid_id', $item->id)->where('uuid', $id)->first();
            if ($input['operation'] === 'confirm') {
                $data = $this->selection($request) + $request->validate([
                    'signature' => 'required|string|size:64', 'until' => 'required|integer', 'consent' => 'accepted',
                    'budget' => 'required|integer|between:1,6000000', 'replace' => 'required_if:mode,replace,regenerate|accepted_if:mode,replace,regenerate',
                ]);
                if ($batch) {
                    abort_unless(hash_equals($batch->authorization, $data['signature']), 409);

                    return $back;
                }
                BatchAuthorization::confirm($brand, $item, $input + $data);
            } else {
                if ($input['operation'] === 'cancel') {
                    abort_unless($batch, 404);
                    BatchQueue::cancel($item, $id);
                } else {
                    $data = $request->validate(['job' => 'required|uuid', 'actual' => 'required_without:usd|prohibits:usd|integer|between:0,1000000000',
                        'usd' => ['required_without:actual', 'numeric', 'between:0,10000000', 'decimal:0,2'],
                        'reference' => 'required|string|min:4|max:120', 'verified' => 'accepted']);
                    $amount = isset($data['usd']) ? (int) round($data['usd'] * 100) : (int) $data['actual'];
                    $query = $batch ? BatchQueue::jobs($item)->whereIn('state', ['uncertain', 'done'])
                        : BatchQueue::manualLedger($item);
                    $query->where('batch', $id)->where('uuid', $data['job'])->whereNull('actual_usd_cents');
                    $job = (clone $query)->lockForUpdate()->first();
                    abort_unless($job, 409);
                    $query->update([
                        'state' => $job->state === 'uncertain' ? ($amount ? 'charged' : 'error') : $job->state,
                        'actual_usd_cents' => $amount, 'released_at' => $amount ? null : now(),
                        'evidence_hash' => hash('sha256', $data['reference']), 'updated_at' => now(),
                    ]);
                    $item->increment('revision');
                }
            }
            Audit::write('creative.batch.'.$input['operation'], ['resource' => $item->id, 'correlation_id' => $id]);

            return $back;
        }, 3);
    }
}

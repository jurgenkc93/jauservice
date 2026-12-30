<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\CreativeCampaign;
use App\Models\MarketingCampaign;
use App\Services\BrandHistory;
use App\Services\Creative\BatchQueue;
use App\Services\Creative\ArtDirection;
use App\Services\Creative\DesignEditor;
use App\Services\Creative\Generation;
use App\Services\Creative\CommercialValidator;
use App\Services\Creative\CreativeRevision;
use App\Services\Creative\Dispatch;
use App\Services\Creative\GridPlanner;
use App\Services\Creative\Studio;
use App\Support\Audit;
use App\View\Components\CreativeMenu;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

final class EditorialController
{
    public static function variantCount(Request $request): int
    {
        $request->validate(['variants' => 'sometimes|integer|min:1|max:'.count(Studio::VARIANTS)]);
        $count = $request->integer('variants', 2);
        Dispatch::check($count === 2 || $request->input('compare') !== 'providers', 'Para comparar dos proveedores elige dos variantes.');

        return $count;
    }

    private function inventory(Brand $brand)
    {
        return DB::table('business_products')->where('project_id', $brand->project_id)->where('user_id', auth()->id());
    }

    public function createView(Brand $brand, ?MarketingCampaign $plan, ?array $draft = null)
    {
        $catalog = CommercialValidator::catalog($brand);
        $generation = Generation::settings($brand);
        $links = CommercialValidator::links($brand);
        $families = Gate::allows('manage-catalog') ? DB::table('service_catalogs')->whereNotIn('id', $links->pluck('catalog_id')->filter())->get(['id', 'label']) : [];
        $flags = $brand->controls();
        $canUseInventory = $flags['local'] && $flags['commercial'];
        $inventory = $this->inventory($brand)
            ->whereNotIn('id', $links->pluck('business_product_id')->filter())->get(['id', 'content'])->mapWithKeys(fn ($p) => [$p->id => json_decode($p->content, true)['name']]);

        $campaignGrids = $plan && !request()->boolean('editar') && !request()->boolean('nueva')
            ? CreativeMenu::gridPage($brand, $plan)->fragment('campaign-grids') : null;

        return response()->view('marketing.creative.index', compact('generation', 'campaignGrids', 'canUseInventory', 'inventory', 'brand', 'plan', 'catalog', 'links', 'families', 'draft'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function plan(Request $r, Brand $brand, ?MarketingCampaign $plan)
    {
        return DB::transaction(function () use ($r, $brand, $plan) {
            $brand = Brand::lockForUpdate()->findOrFail($brand->id);
            Gate::authorize('integrate', $brand);
            abort_if($r->has('brand_revision') && $brand->revision !== $r->integer('brand_revision'), 409);
            $rules = ['starts' => 'required|date_format:Y-m-d', 'ends' => 'required|date_format:Y-m-d|after_or_equal:starts',
                'channel' => 'nullable|in:Instagram,Facebook,Ambos', 'direction' => 'nullable|in:auto,A,B,C,D,E,F'];
            $catalog = CommercialValidator::catalog($brand);
            $context = GridPlanner::context($brand);
            $generation = Generation::settings($brand);
            if ($plan) {
                $plan = MarketingCampaign::where('brand_id', $brand->id)->where('owner_id', auth()->id())->lockForUpdate()->findOrFail($plan->id);
                if ($r->has('strategy_revision') || $r->boolean('update_strategy')) {
                    abort_unless($r->has('strategy_revision') && $r->integer('strategy_revision') === ($plan->strategy['revision'] ?? 1), 409);
                }
            }
            if (! $plan || $r->boolean('update_strategy')) {
                $extra = ['name' => 'required|string|max:90', 'objective' => 'required|string|max:250', 'instructions' => 'nullable|string|max:500',
                    'subjects' => 'nullable|string|max:500',
                    'products' => 'sometimes|array|list', 'products.*' => 'string|distinct|max:512'];
                foreach (GridPlanner::STRATEGY as $key => $label) {
                    $extra[$key] = 'nullable|string|max:'.($key === 'cta' ? 40 : 500);
                }
                $input = $r->validate($rules + $extra);
                if (($input['direction'] ?? '') === 'auto') {
                    unset($input['direction']);
                }
                if ($r->boolean('choose_products')) {
                    $input['products'] ??= [];
                }
                Dispatch::check(! array_diff($input['products'] ?? [], array_keys($catalog['products'])), 'Revisa los productos autorizados.');
                if ($r->has('inventory') && $r->boolean('accept')) {
                    $ids = $this->authorizeInventory($r, $brand);
                    $catalog = CommercialValidator::catalog($brand);
                    $input['products'] = array_merge($input['products'] ?? [], $ids);
                    Dispatch::check(! array_diff($ids, array_keys($catalog['products'])), 'No se pudo verificar el inventario.');
                }
                $strategy = GridPlanner::strategy($input, $context, $catalog['products']);
                $strategy['provider'] = $generation['image'];
                $strategy['text_provider'] = $generation['text'];
                if ($plan) {
                    $r->validate(['accept' => 'accepted']);
                    Dispatch::check(! DB::table('creative_jobs')->whereIn('campaign_id', $plan->grids()->select('id'))
                        ->whereIn('state', BatchQueue::LIVE)->exists(), 'Finaliza los trabajos pendientes antes de cambiar la estrategia.');
                    $strategy['revision'] = ($plan->strategy['revision'] ?? 1) + 1;
                    $plan->update(['strategy' => $strategy]);
                    Audit::write('creative.strategy', ['entity' => 'marketing_campaign', 'resource' => $plan->id, 'revision' => $strategy['revision']]);

                    return redirect()->route('creative.index', [$brand, 'campana' => $plan->uuid]);
                }
                if (! $r->boolean('accept')) {
                    return $this->createView($brand, null, $strategy);
                }
            } else {
                $strategy = $plan->strategy;
            }
            $grid = $r->validate($rules + ['grid_name' => 'nullable|string|max:90', 'count' => 'required|integer|min:1|max:'.config('creative.grid_capacity'),
                'notes' => 'nullable|string|max:500', 'compare' => 'nullable|in:concepts,providers', 'provider' => 'nullable|in:gemini,openai,local',
                'text_provider'=>'nullable|in:gemini,local','explore'=>'sometimes|boolean']);
            $grid['count'] = (int) $grid['count'];
            $grid['variants'] = $r->has('variants') ? self::variantCount($r) : $generation['variants'];
            $grid['provider'] ??= $generation['image'];
            $grid['text_provider'] ??= $generation['text'];
            Dispatch::check(($grid['compare'] ?? '') !== 'providers' || ($grid['variants'] === 2 && $grid['provider'] !== 'local'), 'Elige dos variantes y un proveedor de imágenes para comparar proveedores.');
            $grid['grid_name'] ??= 'Parrilla '.(($plan?->grids()->count() ?? 0) + 1).' · '.$grid['starts'];
            if ($plan && isset($strategy['starts'],$strategy['ends'])) {
                Dispatch::check($grid['starts'] >= $strategy['starts'] && $grid['ends'] <= $strategy['ends'], 'Elige fechas dentro de la campaña.');
            }
            $brief = GridPlanner::brief($brand, $strategy, $grid, $catalog, $context);
            $owner = ['owner_id' => auth()->id(), 'brand_id' => $brand->id];
            $campaign = $plan ?? MarketingCampaign::create($owner + ['strategy' => $strategy]);
            $item = $campaign->grids()->create($owner + ArtDirection::initialize($brand,$brief,$context));
            Audit::write('creative.plan', ['entity' => 'creative_campaign', 'resource' => $item->id]);

            return redirect()->route('creative.show', [$brand, $item->uuid]);
        });
    }

    // La autorización se guarda junto con la estrategia, dentro de la misma transacción.
    private function authorizeInventory(Request $r, Brand $brand): array
    {
        $flags = $brand->controls();
        abort_unless($flags['local'] && $flags['commercial'], 403);
        $data = $r->validate([
            'inventory' => 'required|array|list|max:100',
            'inventory.*' => 'integer|distinct|min:1',
            'inventory_currency' => 'required|in:'.implode(',', CommercialValidator::CURRENCIES),
            'confirm_inventory' => 'accepted',
        ]);
        $ids = $this->inventory($brand)->whereIn('id', $data['inventory'])->lockForUpdate()->pluck('id');
        abort_unless($ids->count() === count($data['inventory']), 404);
        abort_if(DB::table('brand_catalogs')->where('brand_id', $brand->id)->whereIn('business_product_id', $ids)->exists(), 409);
        DB::table('brand_catalogs')->insert($ids->map(fn ($id) => [
            'brand_id' => $brand->id, 'business_product_id' => $id, 'currency' => $data['inventory_currency'],
            'authorized_by' => auth()->id(), 'created_at' => now(),
        ])->all());
        Audit::write('creative.commercial.link', ['entity' => 'brand', 'resource' => $brand->id]);

        return $ids->map(fn ($id) => 'business/'.$id)->all();
    }

    public function commercial(Request $r, Brand $brand)
    {
        return DB::transaction(function () use ($r, $brand) {
            $brand = Brand::lockForUpdate()->findOrFail($brand->id);
            Gate::authorize('integrate', $brand);
            abort_unless($brand->revision === $r->integer('brand_revision'), 409);
            $action = $r->validate(['operation' => 'required|in:link,unlink,propose,approve,revoke'])['operation'];
            $links = DB::table('brand_catalogs')->where('brand_id', $brand->id);
            if (in_array($action, ['link', 'unlink'])) {
                $r->validate(['source' => ['required', 'regex:/^(catalog|product)-[1-9][0-9]*$/D'], 'confirm' => 'accepted']);
                [$type,$id] = explode('-', $r->input('source'));
                if ($type === 'catalog') {
                    Gate::authorize('manage-catalog');
                    $column = 'catalog_id';
                    abort_unless(DB::table('service_catalogs')->where('id', $id)->exists(), 404);
                } else {
                    $column = 'business_product_id';
                    abort_unless($this->inventory($brand)->where('id', $id)->exists(), 404);
                }
                $links->where($column, $id);
                if ($action === 'link') {
                    $r->validate(['currency' => 'required|in:'.implode(',', CommercialValidator::CURRENCIES)]);
                    abort_if($links->exists(), 409);
                    $links->insert(['brand_id' => $brand->id, $column => $id,
                        'currency' => $r->input('currency'), 'authorized_by' => auth()->id(), 'created_at' => now()]);
                } else {
                    abort_unless($links->delete(), 404);
                }
            } else {
                $catalog = CommercialValidator::catalog($brand);
                if ($action === 'propose') {
                    $data = $r->validate(['product' => 'required|string|max:512', 'terms' => 'required|string|max:110',
                        'starts_on' => 'required|date_format:Y-m-d', 'ends_on' => 'required|date_format:Y-m-d|after_or_equal:starts_on']);
                    $product = $catalog['products'][$data['product']] ?? null;
                    abort_unless($product, 404);
                    DB::table('catalog_promotions')->insert($data + ['brand_catalog_id' => $product['link'],
                        'source_hash' => $product['hash'], 'created_at' => now()]);
                } else {
                    $r->validate(['promotion' => 'required|integer', 'confirm' => 'accepted']);
                    $promo = $catalog['promotions'][$r->integer('promotion')] ?? null;
                    abort_unless($promo, 404);
                    if ($action === 'approve') {
                        abort_if($promo->approved_at || $promo->ends_on < $brand->today() ||
                            ($catalog['products'][$promo->product]['hash'] ?? null) !== $promo->source_hash, 409);
                    }
                    DB::table('catalog_promotions')->where('id', $promo->id)->update($action === 'approve'
                        ? ['approved_by' => auth()->id(), 'approved_at' => now()] : ['revoked_at' => now()]);
                }
            }
            Audit::write('creative.commercial.'.$action, ['entity' => 'brand', 'resource' => $brand->id]);

            return redirect()->route('creative.index', $brand)->withFragment('commercial');
        });
    }

    public function change(Request $r, Brand $brand, CreativeCampaign $grid, string $action)
    {
        $cards = $grid->cards;
        $order = $grid->order();
        $key = 'studio.'.$grid->uuid;
        $fragment = 'feed';
        if ($action === 'move') {
            $r->validate(['piece' => 'required|string', 'position' => 'required|integer|min:0|max:'.(count($order) - 1)]);
            $from = array_search($r->input('piece'), $order, true);
            abort_if($from === false, 404);
            array_splice($order, $r->integer('position'), 0, array_splice($order, $from, 1));
            foreach ($order as $i => $piece) {
                DB::table('creative_posts')->where('grid_id', $grid->id)->where('piece', $piece)->update(['position' => $i]);
            }
        } elseif ($action === 'suggest') {
            Gate::authorize('preferences', $brand);
            abort_unless($brand->controls()['feedback'], 403);
            $note = $cards[$r->input('slot')]['note'] ?? '';
            abort_unless($note, 422);
            $row = $brand->preferences()->make(['name' => Str::limit($note, 100), 'description' => $note, 'category' => 'composition',
                'priority' => 'medium', 'origin' => 'feedback']);
            $row->created_by = auth()->id();
            $row->status = 'proposed';
            $row->save();
            $brand->increment('revision');
            BrandHistory::invalidate($brand, 'preferences', auth()->id());

            return redirect()->route('marketing.control', [$brand, 'preferences']);
        } elseif (in_array($action, ['apply', 'discard'], true)) {
            $preview = session()->get($key);
            abort_unless($preview && $preview['revision'] === $grid->revision && $preview['brand'] === $brand->revision &&
                $preview['owner'] === auth()->id() && hash_equals($preview['token'], (string) $r->input('proposal')), 409);
            if ($action === 'discard') {
                session()->forget($key);

                return redirect()->route('creative.show', [$brand, $grid->uuid])->withFragment('feed');
            }
            if(isset($preview['design_count'])){
                $slot=array_key_first($preview['changes']);
                $r->merge(['version'=>$cards[$slot]['version'],'count'=>$preview['design_count']]);
                $result=DesignEditor::change($brand,$grid,$r,$slot,'design_variants');
                session()->forget($key);
                return $result;
            }
            foreach ($preview['changes'] as $slot => $next) {
                $old = $cards[$slot];
                abort_if($old['state'] === 'queued' || BatchQueue::uncertain($grid, $slot), 409);
                Dispatch::check(! $old['approval'] || $r->boolean('replace'), 'Confirma la sustitución de la versión aprobada.');
                if(isset($grid->brief['master'])){
                    $next=ArtDirection::direct($grid->brief,$cards,$order,$slot,$next);
                }
                $cards[$slot] = ['version' => $old['version'] + 1, 'approval' => null, 'state' => 'review', 'selected' => $old['selected']] + $next;
            }
            $grid->cards = $cards;
            session()->forget($key);
        } else {
            $individual = $r->filled('slot');
            $slot = $r->input('slot');
            if ($individual) {
                abort_unless(is_string($slot) && isset($cards[$slot]), 404);
                abort_unless($cards[$slot]['version'] === $r->integer('version'), 409);
            }
            if ($action === 'restore') {
                abort_unless($individual, 422);
                $changes = [$slot => CreativeRevision::restore($grid, $slot, $r->integer('restore'))];
                $note = 'Recuperar versión '.$r->integer('restore');
            } else {
                $r->validate(['note' => 'required_without:direction|nullable|string|max:240', 'direction' => 'nullable|in:A,B,C,D,E,F',
                    'targets' => 'sometimes|array|list', 'targets.*' => 'string|distinct|max:8']);
                $direction = $r->input('direction');
                $note = $direction ? 'Dirección '.GridPlanner::DIRECTIONS[$direction] : $r->input('note');
                $targets = $individual ? [$slot] : $r->input('targets', array_values(Studio::feed($order, $cards)));
                $text=Str::lower(Str::ascii($note));
                if(isset($grid->brief['master']))ArtDirection::checkInstruction($grid->brief['master'],$note);
                if($individual && preg_match('/\b(tres|dos|una|[123])\s+(?:composiciones|composicion|disenos)\b/',$text,$match)){
                    $designCount=['tres'=>3,'dos'=>2,'una'=>1][$match[1]]??(int)$match[1];
                    $source=$cards[$slot];
                    Dispatch::check($source['image'] && empty($source['asset']) && $source['state']!=='queued'
                        && count(Studio::variantsByPiece($cards)[substr($slot,0,-1)])+$designCount<=count(Studio::VARIANTS),
                        'Se requiere una fotografía generada y suficientes espacios para las alternativas.');
                    $changes=[$slot=>$source];
                }elseif($individual && preg_match('/(cambia|corrige|actualiza).{0,24}precio/',$text) && !str_contains($text,'inferior')){
                    $source=$cards[$slot];
                    $product=CommercialValidator::catalog($brand)['products'][$source['product']??'']??null;
                    Dispatch::check(!empty($product['display']),'Se necesita una modalidad con precio autorizado. Revisa el catálogo.');
                    $changes=[$slot=>array_replace($source,['show_price'=>true,'source_hash'=>$product['hash'],'product_name'=>$product['name'],'note'=>$note])];
                }else{
                    $changes = CreativeRevision::propose($grid, $targets, $note, $direction, $individual);
                }
            }
            foreach ($changes as $next) {
                Dispatch::check(mb_strlen($next['titular']) <= Studio::LIMITS['titular'] && mb_strlen($next['cta'] ?? '') <= 40,
                    'Acorta el titular o el llamado a la acción.');
            }
            $preview = ['revision' => $grid->revision, 'brand' => $brand->revision, 'owner' => auth()->id(),
                'changes' => $changes, 'note' => $note, 'token' => Str::random(40)];
            if(isset($designCount))$preview['design_count']=$designCount;
            session()->put($key, $preview);

            return redirect()->route('creative.show', [$brand, $grid->uuid])->with('studio_preview',$grid->uuid)->withFragment('proposal');
        }
        $grid->revision++;
        $grid->save();
        Audit::write('creative.'.$action,['entity' => 'creative_campaign', 'resource' => $grid->id, 'revision' => $grid->revision]);

        return redirect()->route('creative.show',[$brand, $grid->uuid])->withFragment($fragment);
    }
}

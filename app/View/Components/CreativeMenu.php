<?php

namespace App\View\Components;

use App\Models\Brand;
use App\Models\CreativeCampaign;
use App\Models\MarketingCampaign;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\Component;
use Illuminate\View\View;

final class CreativeMenu extends Component
{
    public function __construct(
        public Brand $brand,
        public ?MarketingCampaign $plan = null,
        public ?CreativeCampaign $grid = null,
        public ?LengthAwarePaginator $campaignGrids = null,
    ) {}

    public static function navigation(?MarketingCampaign $plan = null): array
    {
        $uuid = $plan->uuid ?? request()->query('campana');
        if (is_string($uuid) && Str::isUuid($uuid)) {
            return ['campana' => $uuid];
        }

        return request()->query('vista') === 'todas' ? ['vista' => 'todas'] : [];
    }

    public static function gridPage(Brand $brand, ?MarketingCampaign $plan, ?CreativeCampaign $grid = null): LengthAwarePaginator
    {
        $scope = ['owner_id' => auth()->id(), 'brand_id' => $brand->id];

        // Contar claves del objeto JSON sin cargar todas las imágenes y los textos del historial.
        $count = DB::connection()->getDriverName() === 'sqlite'
            ? '(select count(*) from json_each(creative_campaigns.cards))'
            : 'JSON_LENGTH(cards)';

        return CreativeCampaign::where($scope)
            ->select(['id', 'uuid', 'marketing_campaign_id', 'brief', 'created_at'])
            ->selectRaw($count.' as proposal_count')
            ->when($plan, fn ($q) => $q->where('marketing_campaign_id', $plan->id),
                fn ($q) => $q->with(['marketingCampaign' => fn ($p) => $p->where($scope)->select('id', 'strategy')]))
            ->when($grid, fn ($q) => $q->orderByRaw('case when id = ? then 0 else 1 end', [$grid->id]))
            ->latest('id')->paginate(12, ['*'],
                request()->routeIs('creative.index') ? 'page' : 'parrillas')
            ->withQueryString();
    }

    public function render(): View
    {
        $scope = ['owner_id' => auth()->id(), 'brand_id' => $this->brand->id];
        $campaigns = MarketingCampaign::where($scope);
        $navigation = self::navigation($this->plan);
        if (! $this->plan && ! $this->grid && isset($navigation['campana'])) {
            $this->plan = (clone $campaigns)->whereUuid($navigation['campana'])->first();
        }
        $plans = $campaigns->select(['id', 'uuid', 'strategy'])->withCount('grids')
            ->when($this->plan, fn ($query, $plan) => $query->orderByRaw('case when id = ? then 0 else 1 end', [$plan->id]))
            ->latest('id')->paginate(10, ['*'], 'lista')->withQueryString()->fragment('menu-campanas');

        $grids = null;
        $notices = collect();
        if ($this->plan || isset($navigation['vista'])) {
            $query = CreativeCampaign::where($scope)
                ->when($this->plan, fn ($q, $plan) => $q->where('marketing_campaign_id', $plan->id));
            $notices = DB::table('creative_batches')->whereIn('grid_id', (clone $query)->select('id'))
                ->whereNotNull('notice')->latest('creative_batches.updated_at')->limit(5)
                ->join('creative_campaigns as g', 'g.id', 'creative_batches.grid_id')
                ->get(['creative_batches.uuid', 'notice', 'g.uuid as grid']);
            $grids = $this->campaignGrids ? clone $this->campaignGrids : self::gridPage($this->brand, $this->plan, $this->grid);
            $grids->fragment('menu-parrillas');
        }

        // La vista previa de lote es un POST. Sus paginadores deben volver al GET de la parrilla.
        if (request()->routeIs('creative.batches.preview')) {
            $url = route('creative.show', [$this->brand, request()->route('campaign')]);
            $plans->withPath($url);
            $grids?->withPath($url);
        }

        return view('components.creative-menu', compact('plans', 'grids', 'notices'));
    }
}

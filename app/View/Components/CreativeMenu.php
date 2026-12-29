<?php

namespace App\View\Components;

use App\Models\Brand;
use App\Models\CreativeCampaign;
use App\Models\MarketingCampaign;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\Component;
use Illuminate\View\View;

final class CreativeMenu extends Component
{
    public function __construct(
        public Collection $brands,
        public ?MarketingCampaign $plan = null,
        public ?CreativeCampaign $grid = null,
    ) {
        $this->brands = $brands->filter(fn (Brand $brand) => auth()->user()->can('integrate', $brand))->keyBy('id');
    }

    public function shouldRender(): bool
    {
        return $this->brands->isNotEmpty();
    }

    public function render(): View
    {
        $ids = $this->brands->keys();
        $owner = auth()->id();
        $plans = MarketingCampaign::where('owner_id', $owner)->whereIn('brand_id', $ids)
            ->select(['id', 'uuid', 'strategy', 'brand_id'])->withCount('grids')
            ->when($this->plan, fn ($query, $plan) => $query->orderByRaw('case when id = ? then 0 else 1 end', [$plan->id]))
            ->latest('id')->paginate(10, ['*'], 'lista')->withQueryString()->fragment('menu-campanas');

        // El historial de memoria de la marca ya utiliza el parámetro page.
        $page = request()->routeIs('creative.index') ? 'page' : 'parrillas';
        $grids = CreativeCampaign::where('owner_id', $owner)->whereIn('brand_id', $ids)
            ->when($this->plan, fn ($query, $plan) => $query->where('marketing_campaign_id', $plan->id))
            ->when($this->grid, fn ($query, $grid) => $query->orderByRaw('case when id = ? then 0 else 1 end', [$grid->id]))
            ->latest('id')->paginate(12, ['id', 'brand_id', 'uuid', 'brief', 'created_at'], $page)
            ->withQueryString()->fragment('menu-parrillas');

        $notices = DB::table('creative_batches as b')->join('creative_campaigns as g', 'g.id', 'b.grid_id')
            ->whereIn('g.brand_id', $ids)->where('g.owner_id', $owner)->whereNotNull('b.notice')
            ->when($this->plan, fn ($q, $plan) => $q->where('g.marketing_campaign_id', $plan->id))
            ->latest('b.updated_at')->limit(5)->get(['b.uuid', 'b.notice', 'g.uuid as grid', 'g.brand_id']);

        return view('components.creative-menu', compact('plans', 'grids', 'notices'));
    }
}

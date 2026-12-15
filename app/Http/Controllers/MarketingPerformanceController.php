<?php

namespace App\Http\Controllers;

use App\Models\CrmMarketingExpense;
use App\Models\CrmMarketingRevenue;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class MarketingPerformanceController extends Controller
{
    private function activeUnit(Request $request)
    {
        $unit = $request->attributes->get('activeUnit');
        abort_unless($unit, 404, 'Active clinic not found.');

        return $unit;
    }

    public function index(Request $request)
    {
        $unit = $this->activeUnit($request);
        abort_unless($request->user()->can('crm.view'), 403);

        $campaigns = $unit->crmCampaigns()
            ->orderByDesc('created_at')
            ->get(['id', 'name', 'channel', 'status', 'created_at']);

        $performance = $campaigns->map(function ($campaign) use ($unit) {
            $leads = $unit->crmLeads()->where('crm_campaign_id', $campaign->id);

            $converted = (clone $leads)
                ->where('stage', 'converted')
                ->count();

            $leadCount = (clone $leads)->count();

            $expenseGroups = CrmMarketingExpense::query()
                ->where('unit_id', $unit->id)
                ->where('crm_campaign_id', $campaign->id)
                ->selectRaw('currency, SUM(amount) as total')
                ->groupBy('currency')
                ->get()
                ->keyBy('currency');

            $revenueGroups = CrmMarketingRevenue::query()
                ->where('unit_id', $unit->id)
                ->where('crm_campaign_id', $campaign->id)
                ->selectRaw('currency, SUM(amount) as total')
                ->groupBy('currency')
                ->get()
                ->keyBy('currency');

            $currencies = $expenseGroups->keys()
                ->merge($revenueGroups->keys())
                ->unique()
                ->values();

            $financials = $currencies->map(function ($currency) use (
                $expenseGroups,
                $revenueGroups,
                $converted
            ) {
                $spend = (float) ($expenseGroups[$currency]->total ?? 0);
                $revenue = (float) ($revenueGroups[$currency]->total ?? 0);

                return [
                    'currency' => $currency,
                    'spend' => round($spend, 2),
                    'revenue' => round($revenue, 2),
                    'cac' => $converted > 0 ? round($spend / $converted, 2) : null,
                    'roi' => $spend > 0
                        ? round((($revenue - $spend) / $spend) * 100, 2)
                        : null,
                ];
            });

            return [
                'id' => $campaign->id,
                'name' => $campaign->name,
                'channel' => $campaign->channel,
                'status' => $campaign->status,
                'lead_count' => $leadCount,
                'converted_count' => $converted,
                'financials' => $financials,
            ];
        });

        $expenses = CrmMarketingExpense::query()
            ->where('unit_id', $unit->id)
            ->with('campaign:id,name')
            ->orderByDesc('spent_on')
            ->orderByDesc('id')
            ->limit(50)
            ->get();

        $revenues = CrmMarketingRevenue::query()
            ->where('unit_id', $unit->id)
            ->with('campaign:id,name')
            ->orderByDesc('received_on')
            ->orderByDesc('id')
            ->limit(50)
            ->get();

        return Inertia::render('Clinic/CRM/MarketingPerformance', [
            'unit' => $unit->only(['id', 'name']),
            'campaigns' => $campaigns,
            'performance' => $performance,
            'expenses' => $expenses,
            'revenues' => $revenues,
            'canManageSpend' => $request->user()->can('crm.manage_marketing_spend'),
        ]);
    }

    public function storeExpense(Request $request)
    {
        $unit = $this->activeUnit($request);
        abort_unless($request->user()->can('crm.manage_marketing_spend'), 403);

        $validated = $request->validate([
            'crm_campaign_id' => [
                'nullable',
                'integer',
                Rule::exists('crm_campaigns', 'id')->where(
                    fn ($query) => $query->where('unit_id', $unit->id)
                ),
            ],
            'source' => ['nullable', 'string', 'max:100', 'required_without:crm_campaign_id'],
            'amount' => ['required', 'numeric', 'gt:0', 'max:999999999999'],
            'currency' => ['required', 'string', 'size:3', 'regex:/^[A-Z]{3}$/'],
            'spent_on' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        CrmMarketingExpense::create([
            ...$validated,
            'unit_id' => $unit->id,
            'recorded_by' => $request->user()->id,
        ]);

        return back()->with('success', 'Marketing expense recorded.');
    }

    public function storeRevenue(Request $request)
    {
        $unit = $this->activeUnit($request);
        abort_unless($request->user()->can('crm.manage_marketing_spend'), 403);

        $validated = $request->validate([
            'crm_campaign_id' => [
                'required',
                'integer',
                Rule::exists('crm_campaigns', 'id')->where(
                    fn ($query) => $query->where('unit_id', $unit->id)
                ),
            ],
            'amount' => ['required', 'numeric', 'gt:0', 'max:999999999999'],
            'currency' => ['required', 'string', 'size:3', 'regex:/^[A-Z]{3}$/'],
            'received_on' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        CrmMarketingRevenue::create([
            ...$validated,
            'unit_id' => $unit->id,
            'recorded_by' => $request->user()->id,
        ]);

        return back()->with('success', 'Revenue attribution recorded.');
    }
}

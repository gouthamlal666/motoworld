<?php

namespace App\Services;

use App\Models\BusinessCost;
use App\Models\Car;
use App\Models\Enquiry;
use App\Models\PurchaseInvoice;
use App\Models\Sale;
use App\Models\SellerSubmission;
use App\Models\VehicleRequest;
use App\Support\DateRange;
use Illuminate\Support\Collection;

/**
 * Read-only reporting over sales, purchasing, stock and demand.
 * Volumes for a single dealership are small (hundreds of rows a year), so we
 * favour clear PHP aggregation over clever SQL that differs between MySQL and SQLite.
 */
class BusinessIntelligence
{
    public function __construct(private DateRange $range) {}

    public static function for(string $preset): self
    {
        return new self(DateRange::preset($preset));
    }

    public function range(): DateRange
    {
        return $this->range;
    }

    /* ------------------------------------------------------------ requests */

    public function vehicleRequests(): array
    {
        $rows = VehicleRequest::whereBetween('created_at', $this->range->timestamps())->get(['status', 'matched_car_id']);
        $total = $rows->count();
        $count = fn (string $s) => $rows->where('status', $s)->count();
        $matched = $rows->whereNotNull('matched_car_id')->count() + $rows->where('status', 'matched')->whereNull('matched_car_id')->count();
        $open = $rows->whereIn('status', VehicleRequest::OPEN);

        return [
            'total' => $total,
            'new' => $count('new'),
            'active' => $open->count(),
            'matched' => $matched,
            'unmatched' => $open->whereNull('matched_car_id')->where('status', '!=', 'matched')->count(),
            'completed' => $count('completed'),
            'cancelled' => $count('cancelled'),
            'overdue' => VehicleRequest::overdue()->count(), // live position, not period-bound
            'match_rate' => $this->pct($matched, $total),
            'completion_rate' => $this->pct($count('completed'), $total),
            'cancellation_rate' => $this->pct($count('cancelled'), $total),
        ];
    }

    /* --------------------------------------------------------------- sales */

    public function sales(): array
    {
        $sales = $this->bookedSales($this->range);
        $prev = $this->bookedSales($this->range->previous());

        $revenue = $sales->sum('total');
        $withProfit = $sales->filter(fn ($s) => $s->profit !== null);
        $gross = $withProfit->sum('profit');

        $days = $sales->filter(fn ($s) => $s->car)->map(fn ($s) => $s->car->created_at->diffInDays($s->sale_date));

        return [
            'count' => $sales->count(),
            'revenue' => $revenue,
            'average' => $sales->count() ? $revenue / $sales->count() : 0,
            'gross_profit' => $gross,
            'margin' => $this->pct($gross, $withProfit->sum('total')),
            'avg_profit' => $withProfit->count() ? $gross / $withProfit->count() : 0,
            'profit_coverage' => $sales->count() ? $withProfit->count().' of '.$sales->count() : '0',
            'avg_days_to_sell' => $days->count() ? (int) round($days->avg()) : null,
            'finance_penetration' => $this->pct($sales->where('payment_method', 'finance')->count(), $sales->count()),
            'part_exchanges' => $sales->where('part_exchange_allowance', '>', 0)->count(),
            'revenue_change' => $this->change($revenue, $prev->sum('total')),
            'count_change' => $this->change($sales->count(), $prev->count()),
            'by_payment' => collect(Sale::PAYMENT_METHODS)->map(fn ($label, $key) => [
                'label' => $label, 'count' => $sales->where('payment_method', $key)->count(), 'value' => $sales->where('payment_method', $key)->sum('total'),
            ])->values(),
            'by_provider' => $sales->where('payment_method', 'finance')->groupBy(fn ($s) => $s->financeProvider?->name ?? 'Not recorded')
                ->map(fn ($g, $name) => ['label' => $name, 'count' => $g->count(), 'value' => $g->sum('finance_amount')])->sortByDesc('count')->values(),
            'top_makes' => $sales->groupBy(fn ($s) => $s->car?->make ?? \Illuminate\Support\Str::before($s->vehicle_description, ' '))
                ->map(fn ($g, $make) => ['label' => $make ?: 'Other', 'count' => $g->count(), 'value' => $g->sum('total')])->sortByDesc('count')->take(6)->values(),
            'best' => $withProfit->sortByDesc('profit')->take(5)->values(),
        ];
    }

    /** Booked sales in a range, each with `total` and `profit` resolved in two queries. */
    public function bookedSales(DateRange $range): Collection
    {
        $sales = Sale::booked()->with(['items', 'car', 'financeProvider'])
            ->whereBetween('sale_date', $range->dates())->orderBy('sale_date')->get();

        return self::withProfit($sales);
    }

    /**
     * Resolve `total` and `profit` on a set of sales in two extra queries.
     * Profit = total − purchase price − vehicle costs; null when the purchase price is unknown.
     */
    public static function withProfit(Collection $sales): Collection
    {
        $carIds = $sales->pluck('car_id')->filter()->unique();
        $bought = PurchaseInvoice::whereIn('car_id', $carIds)->selectRaw('car_id, sum(amount) a')->groupBy('car_id')->pluck('a', 'car_id');
        $costs = BusinessCost::whereIn('car_id', $carIds)->selectRaw('car_id, sum(amount) a')->groupBy('car_id')->pluck('a', 'car_id');

        return $sales->each(function (Sale $s) use ($bought, $costs) {
            $s->setAttribute('total', $s->total);
            $cost = (float) ($bought[$s->car_id] ?? 0);
            $s->setAttribute('purchase_cost', $cost ?: null);
            $s->setAttribute('vehicle_costs', (float) ($costs[$s->car_id] ?? 0));
            $s->setAttribute('profit', $cost > 0 ? round($s->total - $cost - (float) ($costs[$s->car_id] ?? 0), 2) : null);
        });
    }

    /* ---------------------------------------------------------- purchasing */

    public function purchasing(): array
    {
        $purchases = PurchaseInvoice::whereBetween('purchase_date', $this->range->dates())->get();
        $costs = BusinessCost::whereBetween('incurred_on', $this->range->dates())->get();
        $recon = collect(BusinessCost::CATEGORIES)->filter(fn ($c) => $c[1])->keys();

        $overheads = $costs->whereNotIn('category', $recon)->sum('amount');

        return [
            'purchases_count' => $purchases->count(),
            'purchases_value' => $purchases->sum('amount'),
            'avg_purchase' => $purchases->count() ? $purchases->sum('amount') / $purchases->count() : 0,
            'outstanding' => PurchaseInvoice::where('payment_status', '!=', 'paid')->get()->sum('balance'),
            'outstanding_count' => PurchaseInvoice::where('payment_status', '!=', 'paid')->count(),
            'costs_total' => $costs->sum('amount'),
            'costs_vat' => $costs->sum('vat_amount'),
            'reconditioning' => $costs->whereIn('category', $recon)->sum('amount'),
            'overheads' => $overheads,
            'by_category' => $costs->groupBy('category')->map(fn ($g, $cat) => ['label' => BusinessCost::CATEGORIES[$cat][0] ?? $cat, 'value' => $g->sum('amount')])->sortByDesc('value')->values(),
            'from_sellers' => $purchases->whereNotNull('seller_submission_id')->count(),
        ];
    }

    /** Gross profit on cars sold in the period less overheads incurred in it. */
    public function netProfit(array $sales, array $purchasing): float
    {
        return round($sales['gross_profit'] - $purchasing['overheads'], 2);
    }

    /* --------------------------------------------------------------- stock */

    public function stock(): array
    {
        $cars = Car::where('status', 'available')->get(['id', 'make', 'price', 'created_at']);
        $buckets = ['0–30 days' => [0, 30], '31–60 days' => [31, 60], '61–90 days' => [61, 90], '90+ days' => [91, PHP_INT_MAX]];

        return [
            'available' => $cars->count(),
            'reserved' => Car::where('status', 'reserved')->count(),
            'drafts' => Car::where('status', 'draft')->count(),
            'value' => $cars->sum('price'),
            'avg_age' => $cars->count() ? (int) round($cars->avg(fn ($c) => $c->created_at->diffInDays(now()))) : 0,
            'ageing' => collect($buckets)->map(fn ($b, $label) => [
                'label' => $label,
                'count' => $cars->filter(fn ($c) => ($d = (int) $c->created_at->diffInDays(now())) >= $b[0] && $d <= $b[1])->count(),
            ])->values(),
            'by_make' => $cars->groupBy('make')->map->count(),
        ];
    }

    /* -------------------------------------------------------------- demand */

    public function leads(): array
    {
        $enq = Enquiry::whereBetween('created_at', $this->range->timestamps())->get(['status']);
        $sellers = SellerSubmission::whereBetween('created_at', $this->range->timestamps())->get(['status']);

        return [
            'enquiries' => $enq->count(),
            'enquiries_converted' => $enq->where('status', 'converted')->count(),
            'enquiry_conversion' => $this->pct($enq->where('status', 'converted')->count(), $enq->count()),
            'sellers' => $sellers->count(),
            'sellers_purchased' => $sellers->where('status', 'purchased')->count(),
            'seller_conversion' => $this->pct($sellers->where('status', 'purchased')->count(), $sellers->count()),
        ];
    }

    /**
     * Which makes customers ask for (vehicle requests + buyer enquiries) against
     * what is on the forecourt — the gaps are what to buy next.
     */
    public function demandVsSupply(array $stockByMake): Collection
    {
        $requested = VehicleRequest::whereBetween('created_at', $this->range->timestamps())->pluck('make');
        $enquired = Enquiry::whereBetween('enquiries.created_at', $this->range->timestamps())
            ->join('cars', 'cars.id', '=', 'enquiries.car_id')->pluck('cars.make');

        return $requested->merge($enquired)->map(fn ($m) => ucwords(strtolower(trim($m))))
            ->countBy()->sortDesc()->take(8)
            ->map(fn ($demand, $make) => [
                'make' => $make,
                'demand' => $demand,
                'stock' => (int) collect($stockByMake)->first(fn ($c, $m) => strcasecmp($m, $make) === 0, 0),
            ])->values();
    }

    /** Revenue and gross profit for the last 12 calendar months. */
    public function monthlyTrend(): Collection
    {
        $from = now()->subMonths(11)->startOfMonth();
        $sales = $this->bookedSales(new DateRange($from, now()->endOfMonth(), '12 months'));

        return collect(range(0, 11))->map(function ($i) use ($from, $sales) {
            $month = $from->copy()->addMonths($i);
            $in = $sales->filter(fn ($s) => $s->sale_date->isSameMonth($month));

            return ['month' => $month, 'revenue' => $in->sum('total'), 'profit' => $in->sum(fn ($s) => $s->profit ?? 0), 'count' => $in->count()];
        });
    }

    private function pct(float|int $part, float|int $whole): float
    {
        return $whole > 0 ? round($part / $whole * 100, 1) : 0.0;
    }

    private function change(float|int $now, float|int $before): ?float
    {
        return $before > 0 ? round(($now - $before) / $before * 100, 1) : null;
    }
}


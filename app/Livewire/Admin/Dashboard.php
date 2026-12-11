<?php

namespace App\Livewire\Admin;

use App\Models\BusinessCost;
use App\Models\Car;
use App\Models\Enquiry;
use App\Models\FinanceProvider;
use App\Models\PurchaseInvoice;
use App\Models\Sale;
use App\Models\SellerSubmission;
use App\Models\Supplier;
use App\Models\Testimonial;
use App\Models\VehicleRequest;
use App\Services\BusinessIntelligence;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.admin')]
#[Title('Dashboard')]
class Dashboard extends Component
{
    public function render()
    {
        $start = now()->subDays(29)->startOfDay();
        $daily = fn ($model) => $model::where('created_at', '>=', $start)
            ->selectRaw('DATE(created_at) d, count(*) c')->groupBy('d')->pluck('c', 'd');
        $enq = $daily(Enquiry::class);
        $sell = $daily(SellerSubmission::class);
        $chart = collect(range(0, 29))->map(function ($i) use ($start, $enq, $sell) {
            $d = $start->copy()->addDays($i)->toDateString();

            return ['date' => Carbon::parse($d), 'enquiries' => (int) ($enq[$d] ?? 0), 'sellers' => (int) ($sell[$d] ?? 0)];
        });

        $bi = BusinessIntelligence::for('this_month');
        $month = $bi->sales();
        $monthCosts = $bi->purchasing();

        $carCounts = Car::selectRaw('status, count(*) c')->groupBy('status')->pluck('c', 'status');
        $total = $carCounts->sum();
        $available = (int) ($carCounts['available'] ?? 0);

        $booked = Sale::booked()->with('items', 'payments')->get();
        $unpaidPurchases = PurchaseInvoice::where('payment_status', '!=', 'paid')->get();

        $can = fn (string $p) => auth()->user()->can($p);
        $attention = collect([
            ['New buyer enquiries', Enquiry::where('status', 'new')->count(), 'inbox', route('admin.enquiries', ['status' => 'new']), 'Reply while they’re hot', 'enquiries.view'],
            ['New seller enquiries', SellerSubmission::where('status', 'new')->count(), 'tag', route('admin.sellers', ['status' => 'new']), 'Review and send an offer', 'sellers.view'],
            ['Offers awaiting reply', SellerSubmission::where('status', 'offer_made')->count(), 'send', route('admin.sellers', ['status' => 'offer_made']), 'Chase sellers before offers expire', 'sellers.view'],
            ['Overdue follow-ups', VehicleRequest::overdue()->count(), 'bell', route('admin.vehicle-requests', ['status' => 'overdue']), 'Customers waiting on a call', 'requests.view'],
            ['Sellers to pay', $unpaidPurchases->count(), 'document', route('admin.purchasing.invoices', ['status' => 'unpaid']), '£'.number_format($unpaidPurchases->sum(fn ($i) => $i->balance)).' outstanding', 'purchasing.view'],
            ['Customer balances due', $booked->filter(fn ($s) => $s->balance_due > 0)->count(), 'pound', route('admin.sales.index', ['status' => 'confirmed']), '£'.number_format($booked->sum('balance_due')).' to collect', 'sales.view'],
            ['Draft sales', Sale::where('status', 'draft')->count(), 'receipt', route('admin.sales.index', ['status' => 'draft']), 'Confirm or delete', 'sales.view'],
            ['Cars to price & publish', (int) ($carCounts['draft'] ?? 0), 'car', route('admin.cars.index', ['status' => 'draft']), 'Drafts not on the website', 'cars.view'],
            ['Ageing stock (60+ days)', Car::where('status', 'available')->where('created_at', '<=', now()->subDays(60))->count(), 'clock', route('admin.cars.index', ['sort' => 'oldest']), 'Consider a price review', 'cars.view'],
        ])->filter(fn ($row) => $can($row[5]) && $row[1] > 0)->map(fn ($row) => array_slice($row, 0, 5))->values();

        return view('livewire.admin.dashboard', [
            'stock' => [
                'total' => $total,
                'available' => $available,
                'unavailable' => $total - $available,
                'value' => Car::where('status', 'available')->sum('price'),
                'reserved' => (int) ($carCounts['reserved'] ?? 0),
                'sold' => (int) ($carCounts['sold'] ?? 0),
            ],
            'month' => $month,
            'monthNet' => $bi->netProfit($month, $monthCosts),
            'attention' => $attention,
            'quick' => collect([
                ['Buyer enquiries', 'Customer interest', 'inbox', route('admin.enquiries'), Enquiry::where('status', 'new')->count().' new', 'text-sky-600 bg-sky-50', 'enquiries.view'],
                ['Seller enquiries', 'Vehicle sellers', 'tag', route('admin.sellers'), SellerSubmission::whereNotIn('status', ['purchased', 'declined'])->count().' pending', 'text-cyan-600 bg-cyan-50', 'sellers.view'],
                ['Vehicle requests', 'Find vehicles', 'search', route('admin.vehicle-requests'), VehicleRequest::open()->count().' active', 'text-amber-600 bg-amber-50', 'requests.view'],
                ['Sales', 'Sale records & invoices', 'receipt', route('admin.sales.index'), $booked->count().' sales', 'text-emerald-600 bg-emerald-50', 'sales.view'],
                ['Business intelligence', 'Demand, stock and sales insights', 'chart', route('admin.insights'), null, 'text-ink-900 bg-neutral-100', 'reports.view'],
                ['Finance', 'Providers', 'bank', route('admin.finance-providers'), FinanceProvider::where('is_active', true)->count().' active', 'text-violet-600 bg-violet-50', 'finance.manage'],
                ['Reviews', 'Customer feedback', 'star', route('admin.testimonials'), number_format(Testimonial::where('is_published', true)->avg('rating') ?? 0, 1).' ★', 'text-amber-500 bg-amber-50', 'reviews.manage'],
                ['Cars', 'Stock & listings', 'car', route('admin.cars.index'), $available.' live', 'text-brand-600 bg-brand-50', 'cars.view'],
            ])->filter(fn ($r) => $can($r[6]))->map(fn ($r) => array_slice($r, 0, 6))->values(),
            'purchasing' => $can('purchasing.view') ? [
                ['Purchase invoices', 'Cars bought & payments to sellers', 'document', route('admin.purchasing.invoices'), PurchaseInvoice::whereMonth('purchase_date', now()->month)->whereYear('purchase_date', now()->year)->count().' this month'],
                ['Business costs', 'Reconditioning & overheads', 'wrench', route('admin.purchasing.costs'), '£'.number_format(BusinessCost::whereBetween('incurred_on', [now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()])->sum('amount')).' this month'],
                ['Suppliers', 'Trade, auctions & garages', 'building', route('admin.purchasing.suppliers'), Supplier::where('is_active', true)->count().' active'],
            ] : [],
            'chart' => $chart,
            'chartMax' => max(1, $chart->max(fn ($r) => $r['enquiries'] + $r['sellers'])),
            'recentSales' => Sale::with(['car.primaryImage', 'items', 'payments'])->whereIn('status', ['draft', 'confirmed', 'completed'])->latest('sale_date')->latest('id')->limit(5)->get(),
            'recentEnquiries' => Enquiry::with('car')->latest()->limit(5)->get(),
            'recentSellers' => SellerSubmission::latest()->limit(5)->get(),
            'topCars' => Car::forSale()->with('primaryImage')->withCount('enquiries')->orderByDesc('views')->limit(5)->get(),
        ]);
    }
}

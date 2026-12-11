<?php

namespace App\Services;

use App\Models\Sale;
use App\Support\DateRange;
use Illuminate\Database\Eloquent\Builder;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Downloadable reports (CSV opens directly in Excel / Numbers / Google Sheets).
 * The sales list on screen and the sales export share one query, so a download
 * always contains exactly what the admin filtered to.
 */
class Reports
{
    /** @param array{period?:string,status?:string,payment?:string,search?:string} $f */
    public static function salesQuery(array $f): Builder
    {
        $term = trim($f['search'] ?? '');
        $range = DateRange::preset(self::period($f['period'] ?? 'all'));
        $status = $f['status'] ?? '';
        $payment = $f['payment'] ?? '';

        return Sale::query()
            ->when(($f['period'] ?? 'all') !== 'all', fn ($q) => $q->whereBetween('sale_date', $range->dates()))
            ->when(array_key_exists($status, Sale::STATUSES), fn ($q) => $q->where('status', $status))
            ->when(array_key_exists($payment, Sale::PAYMENT_METHODS), fn ($q) => $q->where('payment_method', $payment))
            ->when($term !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('invoice_number', 'like', "%{$term}%")->orWhere('customer_name', 'like', "%{$term}%")
                ->orWhere('customer_email', 'like', "%{$term}%")->orWhere('customer_phone', 'like', "%{$term}%")
                ->orWhere('registration', 'like', '%'.str_replace(' ', '', $term).'%')->orWhere('registration', 'like', "%{$term}%")
                ->orWhere('vin', 'like', "%{$term}%")->orWhere('vehicle_description', 'like', "%{$term}%")));
    }

    public static function period(?string $key): string
    {
        return array_key_exists((string) $key, DateRange::PRESETS) ? $key : 'all';
    }

    /* ---------------------------------------------------------------- sales */

    public function salesCsv(array $filters): StreamedResponse
    {
        $sales = BusinessIntelligence::withProfit(
            self::salesQuery($filters)->with(['items', 'payments', 'financeProvider', 'car'])
                ->orderBy('sale_date')->orderBy('id')->get()
        );
        $label = DateRange::PRESETS[self::period($filters['period'] ?? 'all')];

        return $this->csv('motoworld-sales-'.str($label)->slug().'-'.now()->format('Y-m-d').'.csv', function ($out) use ($sales) {
            fputcsv($out, ['Invoice', 'Sale date', 'Status', 'Customer', 'Email', 'Phone', 'Postcode', 'Vehicle', 'Registration', 'VIN', 'Mileage',
                'Sale price', 'Discount', 'Extras', 'Invoice total', 'Part exchange', 'Finance amount', 'Finance provider', 'Payment method',
                'Paid', 'Balance due', 'Purchase cost', 'Vehicle costs', 'Gross profit', 'Margin %', 'Handover', 'Warranty (months)', 'Invoice emailed']);

            foreach ($sales as $s) {
                fputcsv($out, $this->clean([
                    $s->invoice_number, $s->sale_date->format('Y-m-d'), Sale::STATUSES[$s->status] ?? $s->status,
                    $s->customer_name, $s->customer_email, $s->customer_phone, $s->postcode,
                    $s->vehicle_description, $s->registration, $s->vin, $s->mileage,
                    $this->n($s->sale_price), $this->n($s->discount), $this->n($s->extras_total), $this->n($s->total),
                    $this->n($s->part_exchange_allowance), $this->n($s->finance_amount), $s->financeProvider?->name,
                    Sale::PAYMENT_METHODS[$s->payment_method] ?? $s->payment_method,
                    $this->n($s->paid_total), $s->status === 'cancelled' ? '' : $this->n($s->balance_due),
                    $s->purchase_cost !== null ? $this->n($s->purchase_cost) : '', $this->n($s->vehicle_costs),
                    $s->profit !== null ? $this->n($s->profit) : '',
                    $s->profit !== null && $s->total > 0 ? round($s->profit / $s->total * 100, 1) : '',
                    Sale::HANDOVER[$s->handover] ?? $s->handover, $s->warranty_months, $s->invoice_sent_at?->format('Y-m-d H:i'),
                ]));
            }

            $booked = $sales->whereIn('status', Sale::BOOKED);
            fputcsv($out, []);
            fputcsv($out, ['Totals (confirmed & completed only)', '', '', $booked->count().' sales', '', '', '', '', '', '', '',
                '', '', '', $this->n($booked->sum('total')), '', '', '', '', $this->n($booked->sum('paid_total')), $this->n($booked->sum('balance_due')),
                '', '', $this->n($booked->sum(fn ($s) => $s->profit ?? 0))]);
        });
    }

    /* ------------------------------------------------------------- insights */

    /** Everything the Business intelligence page shows, as one array (also feeds the printable report). */
    public function insights(string $period): array
    {
        $bi = BusinessIntelligence::for(self::insightsPeriod($period));
        $sales = $bi->sales();
        $purchasing = $bi->purchasing();
        $stock = $bi->stock();

        return [
            'range' => $bi->range(),
            'sales' => $sales,
            'purchasing' => $purchasing,
            'net' => $bi->netProfit($sales, $purchasing),
            'stock' => $stock,
            'leads' => $bi->leads(),
            'requests' => $bi->vehicleRequests(),
            'demand' => $bi->demandVsSupply($stock['by_make']->all()),
            'trend' => $bi->monthlyTrend(),
            'list' => $bi->bookedSales($bi->range()),
        ];
    }

    public static function insightsPeriod(?string $key): string
    {
        return array_key_exists((string) $key, DateRange::PRESETS) ? $key : 'this_month';
    }

    public function insightsCsv(string $period): StreamedResponse
    {
        $d = $this->insights($period);
        $r = $d['range'];
        $s = $d['sales'];
        $p = $d['purchasing'];

        return $this->csv('motoworld-insights-'.str($r->label)->slug().'-'.now()->format('Y-m-d').'.csv', function ($out) use ($d, $r, $s, $p) {
            $row = fn (...$cells) => fputcsv($out, $this->clean($cells));
            $section = function (string $title) use ($out) {
                fputcsv($out, []);
                fputcsv($out, [mb_strtoupper($title)]);
            };

            $row(config('motoworld.company_name').' — Business report');
            $row('Period', $r->label, $r->from->format('Y-m-d').' to '.$r->to->format('Y-m-d'));
            $row('Generated', now()->format('Y-m-d H:i'), auth()->user()?->name);

            $section('Sales & profit');
            $row('Metric', 'Value', 'Change vs previous period %');
            $row('Cars sold', $s['count'], $s['count_change']);
            $row('Revenue', $this->n($s['revenue']), $s['revenue_change']);
            $row('Gross profit', $this->n($s['gross_profit']));
            $row('Gross margin %', $s['margin']);
            $row('Overheads', $this->n($p['overheads']));
            $row('Net profit', $this->n($d['net']));
            $row('Average sale', $this->n($s['average']));
            $row('Average profit per car', $this->n($s['avg_profit']));
            $row('Sales with known purchase cost', $s['profit_coverage']);
            $row('Average days to sell', $s['avg_days_to_sell']);
            $row('Finance penetration %', $s['finance_penetration']);
            $row('Part exchanges', $s['part_exchanges']);

            $section('Sales by payment method');
            $row('Method', 'Sales', 'Value');
            foreach ($s['by_payment'] as $x) {
                $row($x['label'], $x['count'], $this->n($x['value']));
            }

            $section('Finance providers');
            $row('Provider', 'Sales', 'Amount financed');
            foreach ($s['by_provider'] as $x) {
                $row($x['label'], $x['count'], $this->n($x['value']));
            }

            $section('Top selling makes');
            $row('Make', 'Sales', 'Revenue');
            foreach ($s['top_makes'] as $x) {
                $row($x['label'], $x['count'], $this->n($x['value']));
            }

            $section('Purchasing & costs');
            $row('Cars bought', $p['purchases_count']);
            $row('Spent on stock', $this->n($p['purchases_value']));
            $row('Average purchase price', $this->n($p['avg_purchase']));
            $row('Bought from website sellers', $p['from_sellers']);
            $row('Owed to sellers (all time)', $this->n($p['outstanding']), $p['outstanding_count'].' '.str('invoice')->plural($p['outstanding_count']));
            $row('Business costs (net)', $this->n($p['costs_total']));
            $row('  of which reconditioning', $this->n($p['reconditioning']));
            $row('  of which overheads', $this->n($p['overheads']));
            $row('VAT paid on costs', $this->n($p['costs_vat']));
            $row('Cost category', 'Net');
            foreach ($p['by_category'] as $x) {
                $row($x['label'], $this->n($x['value']));
            }

            $section('Stock (today)');
            $row('Available', $d['stock']['available']);
            $row('Reserved', $d['stock']['reserved']);
            $row('Drafts', $d['stock']['drafts']);
            $row('Retail value', $this->n($d['stock']['value']));
            $row('Average age (days)', $d['stock']['avg_age']);
            foreach ($d['stock']['ageing'] as $x) {
                $row('Aged '.$x['label'], $x['count']);
            }

            $section('Leads & demand');
            $l = $d['leads'];
            $q = $d['requests'];
            $row('Buyer enquiries', $l['enquiries'], $l['enquiries_converted'].' sold ('.$l['enquiry_conversion'].'%)');
            $row('Seller submissions', $l['sellers'], $l['sellers_purchased'].' bought ('.$l['seller_conversion'].'%)');
            $row('Vehicle requests', $q['total'], $q['match_rate'].'% matched');
            $row('Requests completed', $q['completed'], $q['completion_rate'].'%');
            $row('Requests cancelled', $q['cancelled'], $q['cancellation_rate'].'%');
            $row('Requests overdue (today)', $q['overdue']);
            $row('Make', 'Demand', 'In stock');
            foreach ($d['demand'] as $x) {
                $row($x['make'], $x['demand'], $x['stock']);
            }

            $section('Monthly trend (last 12 months)');
            $row('Month', 'Cars sold', 'Revenue', 'Gross profit');
            foreach ($d['trend'] as $x) {
                $row($x['month']->format('M Y'), $x['count'], $this->n($x['revenue']), $this->n($x['profit']));
            }

            $section('Sales in period');
            $row('Invoice', 'Date', 'Customer', 'Vehicle', 'Registration', 'Payment', 'Total', 'Gross profit');
            foreach ($d['list'] as $x) {
                $row($x->invoice_number, $x->sale_date->format('Y-m-d'), $x->customer_name, $x->vehicle_description, $x->registration,
                    Sale::PAYMENT_METHODS[$x->payment_method] ?? $x->payment_method, $this->n($x->total), $x->profit !== null ? $this->n($x->profit) : '');
            }
        });
    }

    /* -------------------------------------------------------------- helpers */

    private function csv(string $filename, callable $write): StreamedResponse
    {
        return response()->streamDownload(function () use ($write) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel shows £ and accents correctly
            $write($out);
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'no-store']);
    }

    private function n(float|int|string|null $v): string
    {
        return number_format((float) $v, 2, '.', '');
    }

    /** Neutralise spreadsheet formula injection from customer-entered text. */
    private function clean(array $cells): array
    {
        return array_map(fn ($c) => is_string($c) && $c !== '' && ! is_numeric($c) && in_array($c[0], ['=', '+', '-', '@', "\t", "\r"], true) ? "'".$c : $c, $cells);
    }
}

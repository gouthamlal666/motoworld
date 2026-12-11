{{-- Printable business report (Business intelligence → Download report → PDF). Inline styles so it prints identically everywhere. --}}
@php
    $gbp = fn ($v) => '£'.number_format((float) $v, 0);
    $chg = fn ($v) => $v === null ? '' : (($v >= 0 ? '▲ ' : '▼ ').abs($v).'% vs previous');
    $th = 'text-align:left;padding:7px 8px;font-size:10px;letter-spacing:.06em;text-transform:uppercase;color:#737373;border-bottom:1px solid #e5e5e5;';
    $td = 'padding:7px 8px;border-bottom:1px solid #f0f0f0;font-size:12px;';
    $h2 = 'font-size:13px;font-weight:800;text-transform:uppercase;letter-spacing:.06em;color:#b32927;margin:26px 0 8px;';
    $s = $sales; $p = $purchasing;
    $max = max(1, $trend->max('revenue'));
@endphp
<div style="font-size:12px;color:#262626;line-height:1.45;">
    <table width="100%" style="border-collapse:collapse;">
        <tr>
            <td><div style="font-size:10px;letter-spacing:.12em;text-transform:uppercase;color:#737373;">Business report</div>
                <div style="font-size:22px;font-weight:800;color:#0a0a0a;">{{ $range->label }}</div>
                <div style="color:#737373;">{{ $range->from->format('j M Y') }} – {{ $range->to->format('j M Y') }}</div></td>
            <td style="text-align:right;vertical-align:top;color:#737373;"><strong style="color:#0a0a0a;">{{ config('motoworld.company_name') }}</strong><br>Generated {{ now()->format('j M Y, H:i') }}@auth<br>by {{ auth()->user()->name }}@endauth</td>
        </tr>
    </table>

    {{-- KPI tiles --}}
    <table width="100%" style="border-collapse:separate;border-spacing:6px;margin:16px -6px 0;">
        <tr>
            @foreach ([
                ['Revenue', $gbp($s['revenue']), $s['count'].' cars sold · '.$chg($s['revenue_change'])],
                ['Gross profit', $gbp($s['gross_profit']), $s['margin'].'% margin'],
                ['Net profit', $gbp($net), 'after '.$gbp($p['overheads']).' overheads'],
                ['Average sale', $gbp($s['average']), $gbp($s['avg_profit']).' profit / car'],
            ] as [$label, $value, $sub])
                <td style="width:25%;background:#fafafa;border:1px solid #ececec;border-radius:10px;padding:10px 12px;vertical-align:top;">
                    <div style="font-size:10px;text-transform:uppercase;letter-spacing:.06em;color:#737373;">{{ $label }}</div>
                    <div style="font-size:18px;font-weight:800;color:{{ $label === 'Net profit' && $net < 0 ? '#b32927' : '#0a0a0a' }};">{{ $value }}</div>
                    <div style="font-size:10px;color:#737373;">{{ $sub }}</div>
                </td>
            @endforeach
        </tr>
    </table>

    <table width="100%" style="border-collapse:collapse;margin-top:6px;">
        <tr>
            <td style="width:50%;vertical-align:top;padding-right:12px;">
                <div style="{{ $h2 }}">Sales</div>
                <table width="100%" style="border-collapse:collapse;">
                    @foreach ([
                        ['Cars sold', $s['count'].($s['count_change'] !== null ? '  ('.$chg($s['count_change']).')' : '')],
                        ['Average days to sell', $s['avg_days_to_sell'] !== null ? $s['avg_days_to_sell'].' days' : '—'],
                        ['Finance penetration', $s['finance_penetration'].'%'],
                        ['Part exchanges taken', $s['part_exchanges']],
                        ['Sales with known cost', $s['profit_coverage']],
                    ] as [$k, $v])
                        <tr><td style="{{ $td }}color:#525252;">{{ $k }}</td><td style="{{ $td }}text-align:right;font-weight:700;">{{ $v }}</td></tr>
                    @endforeach
                    @foreach ($s['by_payment'] as $x)
                        <tr><td style="{{ $td }}color:#525252;">{{ $x['label'] }}</td><td style="{{ $td }}text-align:right;">{{ $x['count'] }} · {{ $gbp($x['value']) }}</td></tr>
                    @endforeach
                </table>
            </td>
            <td style="width:50%;vertical-align:top;padding-left:12px;">
                <div style="{{ $h2 }}">Purchasing & costs</div>
                <table width="100%" style="border-collapse:collapse;">
                    @foreach ([
                        ['Cars bought', $p['purchases_count'].' ('.$p['from_sellers'].' from website sellers)'],
                        ['Spent on stock', $gbp($p['purchases_value'])],
                        ['Average purchase', $gbp($p['avg_purchase'])],
                        ['Reconditioning', $gbp($p['reconditioning'])],
                        ['Overheads', $gbp($p['overheads'])],
                        ['VAT paid on costs', '£'.number_format($p['costs_vat'], 2)],
                        ['Owed to sellers (all time)', $gbp($p['outstanding']).' · '.$p['outstanding_count'].' '.Str::plural('invoice', $p['outstanding_count'])],
                    ] as [$k, $v])
                        <tr><td style="{{ $td }}color:#525252;">{{ $k }}</td><td style="{{ $td }}text-align:right;font-weight:700;">{{ $v }}</td></tr>
                    @endforeach
                </table>
            </td>
        </tr>
    </table>

    <div style="{{ $h2 }}">Last 12 months</div>
    <table width="100%" style="border-collapse:collapse;">
        <tr><th style="{{ $th }}">Month</th><th style="{{ $th }}text-align:right;">Sold</th><th style="{{ $th }}text-align:right;">Revenue</th><th style="{{ $th }}text-align:right;">Gross profit</th><th style="{{ $th }}width:38%;"></th></tr>
        @foreach ($trend as $m)
            <tr>
                <td style="{{ $td }}">{{ $m['month']->format('M Y') }}</td>
                <td style="{{ $td }}text-align:right;">{{ $m['count'] }}</td>
                <td style="{{ $td }}text-align:right;">{{ $gbp($m['revenue']) }}</td>
                <td style="{{ $td }}text-align:right;">{{ $gbp($m['profit']) }}</td>
                <td style="{{ $td }}"><div style="height:8px;border-radius:4px;background:#b32927;width:{{ round($m['revenue'] / $max * 100) }}%;-webkit-print-color-adjust:exact;print-color-adjust:exact;"></div></td>
            </tr>
        @endforeach
    </table>

    <table width="100%" style="border-collapse:collapse;margin-top:6px;">
        <tr>
            <td style="width:50%;vertical-align:top;padding-right:12px;">
                <div style="{{ $h2 }}">Stock today</div>
                <table width="100%" style="border-collapse:collapse;">
                    <tr><td style="{{ $td }}color:#525252;">Available / reserved / drafts</td><td style="{{ $td }}text-align:right;font-weight:700;">{{ $stock['available'] }} / {{ $stock['reserved'] }} / {{ $stock['drafts'] }}</td></tr>
                    <tr><td style="{{ $td }}color:#525252;">Retail value</td><td style="{{ $td }}text-align:right;font-weight:700;">{{ $gbp($stock['value']) }}</td></tr>
                    <tr><td style="{{ $td }}color:#525252;">Average age</td><td style="{{ $td }}text-align:right;font-weight:700;">{{ $stock['avg_age'] }} days</td></tr>
                    @foreach ($stock['ageing'] as $a)
                        <tr><td style="{{ $td }}color:#525252;">{{ $a['label'] }}</td><td style="{{ $td }}text-align:right;">{{ $a['count'] }}</td></tr>
                    @endforeach
                </table>
            </td>
            <td style="width:50%;vertical-align:top;padding-left:12px;">
                <div style="{{ $h2 }}">Leads & demand</div>
                <table width="100%" style="border-collapse:collapse;">
                    <tr><td style="{{ $td }}color:#525252;">Buyer enquiries</td><td style="{{ $td }}text-align:right;font-weight:700;">{{ $leads['enquiries'] }} · {{ $leads['enquiry_conversion'] }}% sold</td></tr>
                    <tr><td style="{{ $td }}color:#525252;">Seller submissions</td><td style="{{ $td }}text-align:right;font-weight:700;">{{ $leads['sellers'] }} · {{ $leads['seller_conversion'] }}% bought</td></tr>
                    <tr><td style="{{ $td }}color:#525252;">Vehicle requests</td><td style="{{ $td }}text-align:right;font-weight:700;">{{ $requests['total'] }} · {{ $requests['match_rate'] }}% matched</td></tr>
                    <tr><td style="{{ $td }}color:#525252;">Requests overdue</td><td style="{{ $td }}text-align:right;font-weight:700;">{{ $requests['overdue'] }}</td></tr>
                    @foreach ($demand as $d)
                        <tr><td style="{{ $td }}color:#525252;">{{ $d['make'] }} — demand vs stock</td><td style="{{ $td }}text-align:right;{{ $d['stock'] < $d['demand'] ? 'color:#b32927;font-weight:700;' : '' }}">{{ $d['demand'] }} / {{ $d['stock'] }}</td></tr>
                    @endforeach
                </table>
            </td>
        </tr>
    </table>

    <div style="{{ $h2 }}page-break-before:auto;">Sales in this period</div>
    <table width="100%" style="border-collapse:collapse;">
        <tr><th style="{{ $th }}">Invoice</th><th style="{{ $th }}">Date</th><th style="{{ $th }}">Customer</th><th style="{{ $th }}">Vehicle</th><th style="{{ $th }}text-align:right;">Total</th><th style="{{ $th }}text-align:right;">Profit</th></tr>
        @forelse ($list as $x)
            <tr style="page-break-inside:avoid;">
                <td style="{{ $td }}font-weight:700;white-space:nowrap;">{{ $x->invoice_number }}</td>
                <td style="{{ $td }}white-space:nowrap;">{{ $x->sale_date->format('d/m/Y') }}</td>
                <td style="{{ $td }}">{{ $x->customer_name }}</td>
                <td style="{{ $td }}">{{ $x->vehicle_description }} <span style="color:#737373;">{{ $x->registration }}</span></td>
                <td style="{{ $td }}text-align:right;white-space:nowrap;">£{{ number_format($x->total, 2) }}</td>
                <td style="{{ $td }}text-align:right;white-space:nowrap;{{ ($x->profit ?? 0) < 0 ? 'color:#b32927;' : '' }}">{{ $x->profit !== null ? '£'.number_format($x->profit, 2) : '—' }}</td>
            </tr>
        @empty
            <tr><td colspan="6" style="{{ $td }}text-align:center;color:#a3a3a3;padding:18px;">No confirmed sales in this period.</td></tr>
        @endforelse
        @if ($list->count())
            <tr><td colspan="4" style="padding:8px;font-weight:800;">Total</td><td style="padding:8px;text-align:right;font-weight:800;">£{{ number_format($list->sum('total'), 2) }}</td><td style="padding:8px;text-align:right;font-weight:800;">£{{ number_format($list->sum(fn ($x) => $x->profit ?? 0), 2) }}</td></tr>
        @endif
    </table>

    <p style="margin-top:20px;font-size:10px;color:#a3a3a3;">Gross profit = sale total − purchase price − vehicle reconditioning costs (sales without a recorded purchase price are excluded). Net profit = gross profit − overheads incurred in the period. Stock figures are as of today. Confidential — for internal use.</p>
</div>

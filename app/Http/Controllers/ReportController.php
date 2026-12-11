<?php

namespace App\Http\Controllers;

use App\Services\Reports;
use Illuminate\Http\Request;

class ReportController
{
    public function __construct(private Reports $reports) {}

    /** CSV of the sales list, honouring the same filters as the Sales page. */
    public function salesCsv(Request $request)
    {
        return $this->reports->salesCsv($request->only('period', 'status', 'payment', 'search'));
    }

    public function insightsCsv(Request $request)
    {
        return $this->reports->insightsCsv((string) $request->query('period'));
    }

    /** Printable business report — "Print / save as PDF" from the browser. */
    public function insightsPrint(Request $request)
    {
        $period = Reports::insightsPeriod($request->query('period'));
        $data = $this->reports->insights($period);

        return view('documents.print', [
            'title' => 'Business report · '.$data['range']->label,
            'document' => 'documents.insights-report',
            'data' => $data,
            'back' => route('admin.insights', $period === 'this_month' ? [] : ['period' => $period]),
        ]);
    }
}

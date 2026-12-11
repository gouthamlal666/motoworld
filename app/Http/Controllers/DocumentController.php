<?php

namespace App\Http\Controllers;

use App\Models\PurchaseInvoice;
use App\Models\Sale;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Printable invoices. Admin routes sit behind the `admin` middleware; customer
 * routes use expiring signed URLs (sent in e-mails), so no login is needed and
 * IDs cannot be guessed.
 */
class DocumentController
{
    public function sale(Request $request, Sale $sale): View
    {
        return view('documents.print', [
            'title' => 'Invoice '.$sale->invoice_number,
            'document' => 'documents.sale-invoice',
            'data' => ['sale' => $sale->load('items', 'payments', 'financeProvider')],
            'back' => $request->routeIs('admin.*') ? route('admin.sales.edit', $sale) : null,
        ]);
    }

    public function purchase(Request $request, PurchaseInvoice $purchaseInvoice): View
    {
        return view('documents.print', [
            'title' => 'Purchase invoice '.$purchaseInvoice->reference,
            'document' => 'documents.purchase-invoice',
            'data' => ['invoice' => $purchaseInvoice->load('supplier'), 'compact' => false],
            'back' => $request->routeIs('admin.*') ? route('admin.purchasing.invoices', ['id' => $purchaseInvoice->id]) : null,
        ]);
    }
}

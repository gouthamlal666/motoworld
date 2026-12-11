<?php

use App\Http\Controllers\DocumentController;
use App\Livewire;
use App\Models\Car;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

/* ---------- Public site ---------- */
Route::get('/', Livewire\Home::class)->name('home');
Route::get('/cars/{car:slug}', Livewire\CarShow::class)->name('cars.show');
Route::get('/cars/{car:slug}/enquire', Livewire\EnquiryForm::class)->name('enquiry');
Route::get('/sell-your-car', Livewire\SellCar::class)->name('sell');
Route::get('/contact', Livewire\Contact::class)->name('contact');
Route::view('/about', 'pages.about')->name('about');
Route::get('/gallery', function () {
    $items = \App\Models\GalleryItem::published()->with('car')->ordered()->get();

    return view('pages.gallery', [
        'items' => $items,
        'counts' => $items->countBy('type')->all() + ['image' => 0, 'video' => 0],
        'categories' => $items->whereNotNull('category')->countBy('category')->sortKeys(),
    ]);
})->name('gallery');
Route::get('/privacy', fn () => view('pages.legal', require resource_path('views/pages/privacy.php')))->name('privacy');
Route::get('/terms', fn () => view('pages.legal', require resource_path('views/pages/terms.php')))->name('terms');

Route::get('/sitemap.xml', function () {
    $cars = Car::forSale()->latest('updated_at')->get(['slug', 'updated_at']);

    return response()->view('sitemap', compact('cars'))->header('Content-Type', 'application/xml');
})->name('sitemap');

/* ---------- Customer documents (expiring signed links sent by e-mail) ---------- */
Route::middleware('signed')->prefix('documents')->name('documents.')->group(function () {
    Route::get('/invoice/{sale}', [DocumentController::class, 'sale'])->name('sale');
    Route::get('/purchase/{purchaseInvoice}', [DocumentController::class, 'purchase'])->name('purchase');
});

/* ---------- Legacy URLs from the old ASP.NET site (keep links & SEO working) ---------- */
Route::permanentRedirect('/Home/About', '/about');
Route::permanentRedirect('/Home/Privacy', '/privacy');
Route::permanentRedirect('/Seller/Submit', '/sell-your-car');
Route::permanentRedirect('/Account/Login', '/admin/login');
Route::get('/Home/CarDetails/{id}', fn (int $id) => redirect()->route('cars.show', Car::findOrFail($id), 301));
Route::get('/Enquiry/Create/{id}', fn (int $id) => redirect()->route('enquiry', Car::findOrFail($id), 301));

/* ---------- Admin ---------- */
Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/login', Livewire\Admin\Login::class)->middleware('guest')->name('login');

    Route::middleware('admin')->group(function () {
        Route::get('/', Livewire\Admin\Dashboard::class)->name('dashboard');
        Route::get('/cars', Livewire\Admin\Cars\Index::class)->name('cars.index')->middleware('can:cars.view');
        Route::get('/cars/create', Livewire\Admin\Cars\Form::class)->name('cars.create')->middleware('can:cars.manage');
        Route::get('/cars/{car}/edit', Livewire\Admin\Cars\Form::class)->name('cars.edit')->middleware('can:cars.manage');
        Route::get('/enquiries', Livewire\Admin\Enquiries::class)->name('enquiries')->middleware('can:enquiries.view');
        Route::get('/sellers', Livewire\Admin\Sellers::class)->name('sellers')->middleware('can:sellers.view');
        Route::get('/gallery', Livewire\Admin\Gallery::class)->name('gallery')->middleware('can:gallery.manage');
        Route::get('/testimonials', Livewire\Admin\Testimonials::class)->name('testimonials')->middleware('can:reviews.manage');

        // Sales & invoicing
        Route::get('/sales', Livewire\Admin\Sales\Index::class)->name('sales.index')->middleware('can:sales.view');
        Route::get('/sales/export', [\App\Http\Controllers\ReportController::class, 'salesCsv'])->name('sales.export')->middleware('can:sales.view');
        Route::get('/sales/create', Livewire\Admin\Sales\Form::class)->name('sales.create')->middleware('can:sales.manage');
        Route::get('/sales/{sale}/edit', Livewire\Admin\Sales\Form::class)->name('sales.edit')->middleware('can:sales.manage');
        Route::get('/sales/{sale}/invoice', [DocumentController::class, 'sale'])->name('sales.invoice')->middleware('can:sales.view');

        // Purchasing
        Route::get('/purchasing/invoices', Livewire\Admin\Purchasing\Invoices::class)->name('purchasing.invoices')->middleware('can:purchasing.view');
        Route::get('/purchasing/invoices/{purchaseInvoice}/print', [DocumentController::class, 'purchase'])->name('purchasing.print')->middleware('can:purchasing.view');
        Route::get('/purchasing/costs', Livewire\Admin\Purchasing\Costs::class)->name('purchasing.costs')->middleware('can:purchasing.view');
        Route::get('/purchasing/costs/{cost}/receipt', function (\App\Models\BusinessCost $cost) {
            abort_unless($cost->receipt_path && \Illuminate\Support\Facades\Storage::disk('local')->exists($cost->receipt_path), 404);

            return \Illuminate\Support\Facades\Storage::disk('local')->response($cost->receipt_path);
        })->name('purchasing.receipt')->middleware('can:purchasing.view');
        Route::get('/purchasing/suppliers', Livewire\Admin\Purchasing\Suppliers::class)->name('purchasing.suppliers')->middleware('can:purchasing.view');

        Route::get('/vehicle-requests', Livewire\Admin\VehicleRequests::class)->name('vehicle-requests')->middleware('can:requests.view');
        Route::get('/finance-providers', Livewire\Admin\FinanceProviders::class)->name('finance-providers')->middleware('can:finance.manage');
        Route::get('/insights', Livewire\Admin\BusinessIntelligence::class)->name('insights')->middleware('can:reports.view');
        Route::get('/insights/export', [\App\Http\Controllers\ReportController::class, 'insightsCsv'])->name('insights.export')->middleware('can:reports.view');
        Route::get('/insights/report', [\App\Http\Controllers\ReportController::class, 'insightsPrint'])->name('insights.report')->middleware('can:reports.view');
        Route::get('/account', Livewire\Admin\Account::class)->name('account');
        Route::get('/staff', Livewire\Admin\Staff::class)->name('staff')->middleware('can:staff.manage');
        Route::get('/roles', Livewire\Admin\Roles::class)->name('roles')->middleware('can:staff.manage');
        Route::post('/logout', function (Request $request) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('admin.login');
        })->name('logout');
    });
});

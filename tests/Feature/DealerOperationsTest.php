<?php

namespace Tests\Feature;

use App\Mail\SaleInvoice;
use App\Mail\SellerPurchaseInvoice;
use App\Mail\SellerSubmissionReceived;
use App\Models\Car;
use App\Models\EmailLog;
use App\Models\Enquiry;
use App\Models\PurchaseInvoice;
use App\Models\Sale;
use App\Models\SellerSubmission;
use App\Models\User;
use App\Services\BusinessIntelligence;
use App\Services\SaleService;
use App\Services\SellerPipeline;
use App\Support\DocumentNumber;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class DealerOperationsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::create(['name' => 'Admin User', 'email' => 'admin@test.local', 'password' => 'password', 'role_id' => \App\Models\Role::owner()->id]);
        $this->actingAs($this->admin);
    }

    private function car(array $attrs = []): Car
    {
        return Car::create($attrs + ['make' => 'Skoda', 'model' => 'Rapid', 'year' => 2017, 'price' => 3250, 'mileage' => 64000,
            'fuel_type' => 'Petrol', 'transmission' => 'Manual', 'registration' => 'GJ17 GYW', 'status' => 'available']);
    }

    private function submission(array $attrs = []): SellerSubmission
    {
        return SellerSubmission::create($attrs + [
            'name' => 'Sam Seller', 'email' => 'sam@example.com', 'phone' => '07700 900111', 'address_line1' => '1 High St', 'town' => 'Chelmsford',
            'postcode' => 'CM1 1AA', 'make' => 'Mitsubishi', 'model' => 'ASX', 'year' => 2011, 'registration' => 'AB11 CDE', 'mileage' => 90000,
            'fuel_type' => 'Diesel', 'transmission' => 'Manual', 'outstanding_finance' => true, 'asking_price' => 3000,
            'terms_version' => '2026-11', 'terms_accepted_at' => now(),
        ]);
    }

    private function saleData(Car $car, array $extra = []): array
    {
        return $extra + ['car_id' => $car->id, 'customer_name' => 'Harshal Mittal', 'customer_email' => 'h@example.com', 'sale_date' => today()->toDateString(),
            'sale_price' => 3250, 'discount' => 0, 'part_exchange_allowance' => 0, 'finance_amount' => 0, 'payment_method' => 'full_amount', 'handover' => 'collection'];
    }

    public function test_document_numbers_are_sequential_per_type_and_year(): void
    {
        $yy = now()->format('y');
        $this->assertSame("MWC{$yy}001", DocumentNumber::next('sale'));
        $this->assertSame("MWC{$yy}002", DocumentNumber::next('sale'));
        $this->assertSame("MWP{$yy}001", DocumentNumber::next('purchase'));
        $this->assertSame("VR-{$yy}0001", DocumentNumber::next('vehicle_request'));
    }

    public function test_confirming_a_sale_marks_car_sold_and_enquiry_converted_and_cancel_reverses_it(): void
    {
        $car = $this->car();
        $enquiry = Enquiry::create(['car_id' => $car->id, 'name' => 'Harshal', 'email' => 'h@example.com', 'phone' => '07700900000']);
        $service = app(SaleService::class);

        $sale = $service->save($this->saleData($car, ['enquiry_id' => $enquiry->id]), [['description' => 'Delivery', 'amount' => 99.5]]);
        $this->assertSame('draft', $sale->status);
        $this->assertSame('GJ17 GYW', $sale->registration);
        $this->assertEquals(3349.50, $sale->total);

        $service->confirm($sale);
        $this->assertSame('sold', $car->fresh()->status);
        $this->assertSame('converted', $enquiry->fresh()->status);

        $service->cancel($sale->fresh());
        $this->assertSame('available', $car->fresh()->status);
        $this->assertSame('contacted', $enquiry->fresh()->status);
    }

    public function test_balance_accounts_for_part_exchange_finance_and_payments_and_blocks_early_completion(): void
    {
        $service = app(SaleService::class);
        $sale = $service->save($this->saleData($this->car(), ['sale_price' => 10000, 'part_exchange_allowance' => 1500, 'payment_method' => 'finance', 'finance_amount' => 6000]));
        $service->confirm($sale);
        $this->assertEquals(2500, $sale->fresh()->balance_due);

        try {
            $service->complete($sale->fresh());
            $this->fail('Completing an unpaid sale should fail.');
        } catch (ValidationException) {
        }

        $service->addPayment($sale, 2500, 'card', today()->toDateString());
        $service->complete($sale->fresh(['items', 'payments']));
        $this->assertSame('completed', $sale->fresh()->status);
    }

    public function test_a_car_cannot_be_on_two_booked_sales(): void
    {
        $car = $this->car();
        $service = app(SaleService::class);
        $service->confirm($service->save($this->saleData($car)));

        $this->expectException(ValidationException::class);
        $service->save($this->saleData($car, ['customer_name' => 'Someone Else']));
    }

    public function test_sale_invoice_email_is_sent_and_logged(): void
    {
        Mail::fake();
        $service = app(SaleService::class);
        $sale = $service->save($this->saleData($this->car()));

        $this->assertTrue($service->sendInvoice($sale));
        Mail::assertSent(SaleInvoice::class, fn ($m) => $m->hasTo('h@example.com'));
        $this->assertNotNull($sale->fresh()->invoice_sent_at);
        $this->assertDatabaseHas('email_logs', ['type' => 'sale_invoice', 'recipient' => 'h@example.com', 'status' => 'sent', 'sent_by' => $this->admin->id]);
    }

    public function test_purchasing_from_a_seller_raises_invoice_creates_draft_stock_and_emails_seller(): void
    {
        Mail::fake();
        $s = $this->submission();
        $pipeline = app(SellerPipeline::class);
        $pipeline->makeOffer($s, 2800, today()->addWeek()->toDateString(), 'Thanks!', email: true);
        $this->assertSame('offer_made', $s->fresh()->status);

        $invoice = $pipeline->purchase($s->fresh(), ['amount' => 2800, 'purchase_date' => today()->toDateString(), 'finance_settlement' => 1200,
            'payment_method' => 'bank_transfer', 'amount_paid' => 0, 'mileage' => 90100, 'vin' => 'JMBXTGA2WBE123456']);

        $this->assertSame('purchased', $s->fresh()->status);
        $this->assertEquals(1600, $invoice->net_to_seller);
        $this->assertSame('unpaid', $invoice->payment_status);
        $this->assertSame('draft', $invoice->car->status);
        $this->assertSame('AB11 CDE', $invoice->car->registration);
        Mail::assertSent(SellerPurchaseInvoice::class, fn ($m) => $m->hasTo('sam@example.com') && $m->invoice->is($invoice));
        $this->assertSame(2, EmailLog::where('emailable_id', $s->id)->count()); // offer + invoice

        $this->expectException(ValidationException::class);
        $pipeline->purchase($s->fresh(), ['amount' => 1, 'purchase_date' => today()->toDateString(), 'payment_method' => 'cash', 'mileage' => 1]);
    }

    public function test_purchase_invoice_payment_status_follows_amount_paid(): void
    {
        $inv = PurchaseInvoice::create(['reference' => 'MWP-T', 'seller_name' => 'X', 'vehicle_description' => 'Car', 'purchase_date' => today(), 'amount' => 1000]);
        $this->assertSame('unpaid', $inv->payment_status);
        $inv->update(['amount_paid' => 400]);
        $this->assertSame('part_paid', $inv->payment_status);
        $inv->update(['amount_paid' => 1000]);
        $this->assertSame('paid', $inv->payment_status);
        $this->assertNotNull($inv->paid_on);
    }

    public function test_seller_email_renders_invoice_details(): void
    {
        $s = $this->submission();
        $invoice = app(SellerPipeline::class)->purchase($s, ['amount' => 2800, 'purchase_date' => today()->toDateString(), 'finance_settlement' => 1200,
            'payment_method' => 'bank_transfer', 'amount_paid' => 0, 'mileage' => 90100], addToStock: false, emailSeller: false);

        $html = (new SellerPurchaseInvoice($invoice))->render();
        foreach ([$invoice->reference, 'AB11 CDE', '£2,800.00', '£1,200.00', '£1,600.00', 'VAT No'] as $needle) {
            $this->assertStringContainsString(e($needle), $html, "Missing {$needle}");
        }

        $received = (new SellerSubmissionReceived($s))->render();
        $this->assertStringContainsString('What happens next', $received);
    }

    public function test_customer_document_links_require_a_valid_signature(): void
    {
        $sale = app(SaleService::class)->save($this->saleData($this->car()));
        auth()->logout();

        $this->get(route('documents.sale', $sale))->assertForbidden();
        $this->get($sale->publicInvoiceUrl())->assertOk()->assertSee($sale->invoice_number)->assertSee('margin scheme');
    }

    public function test_public_sell_form_sends_acknowledgement(): void
    {
        Mail::fake();
        $s = $this->submission();
        app(SellerPipeline::class)->received($s);
        Mail::assertSent(SellerSubmissionReceived::class, fn ($m) => $m->hasTo('sam@example.com'));
        $this->assertNotNull($s->fresh()->acknowledged_at);
    }

    public function test_business_intelligence_calculates_profit(): void
    {
        $car = $this->car(['price' => 10000]);
        PurchaseInvoice::create(['reference' => 'P1', 'car_id' => $car->id, 'seller_name' => 'A', 'vehicle_description' => 'x', 'purchase_date' => today(), 'amount' => 7000, 'amount_paid' => 7000]);
        \App\Models\BusinessCost::create(['category' => 'repairs', 'description' => 'Brakes', 'car_id' => $car->id, 'amount' => 500, 'incurred_on' => today()]);
        \App\Models\BusinessCost::create(['category' => 'rent', 'description' => 'Rent', 'amount' => 1000, 'incurred_on' => today()]);
        $service = app(SaleService::class);
        $service->confirm($service->save($this->saleData($car, ['sale_price' => 10000])));

        $bi = BusinessIntelligence::for('this_month');
        $sales = $bi->sales();
        $this->assertEquals(10000, $sales['revenue']);
        $this->assertEquals(2500, $sales['gross_profit']);
        $this->assertEquals(1500, $bi->netProfit($sales, $bi->purchasing()));
    }

    public function test_all_admin_pages_render(): void
    {
        $car = $this->car();
        $sale = app(SaleService::class)->save($this->saleData($car));
        $inv = PurchaseInvoice::create(['reference' => 'P1', 'seller_name' => 'A', 'vehicle_description' => 'x', 'purchase_date' => today(), 'amount' => 100]);
        $this->submission();

        foreach (['admin.dashboard', 'admin.insights', 'admin.sales.index', 'admin.sales.create', 'admin.purchasing.invoices', 'admin.purchasing.costs',
            'admin.purchasing.suppliers', 'admin.vehicle-requests', 'admin.finance-providers', 'admin.enquiries', 'admin.sellers', 'admin.testimonials', 'admin.staff', 'admin.roles', 'admin.account'] as $route) {
            $this->get(route($route))->assertOk();
        }
        $this->get(route('admin.sales.edit', $sale))->assertOk()->assertSee($sale->invoice_number);
        $this->get(route('admin.sales.invoice', $sale))->assertOk();
        $this->get(route('admin.purchasing.print', $inv))->assertOk()->assertSee('P1');
    }

    public function test_sales_report_downloads_as_csv_honouring_filters(): void
    {
        $service = app(SaleService::class);
        $car = $this->car(['price' => 10000]);
        PurchaseInvoice::create(['reference' => 'P1', 'car_id' => $car->id, 'seller_name' => 'A', 'vehicle_description' => 'x', 'purchase_date' => today(), 'amount' => 7000]);
        $service->confirm($service->save($this->saleData($car, ['sale_price' => 10000, 'customer_name' => '=HYPERLINK("x")'])));
        $service->save($this->saleData($this->car(['registration' => 'AB12 CDE']), ['customer_name' => 'Draft Person']));

        $res = $this->get(route('admin.sales.export', ['status' => 'confirmed']));
        $res->assertOk()->assertDownload();
        $csv = $res->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $this->assertStringContainsString('Gross profit', $csv);
        $this->assertStringContainsString('3000.00', $csv);              // profit
        $this->assertStringContainsString("'=HYPERLINK", $csv);          // formula neutralised
        $this->assertStringNotContainsString('Draft Person', $csv);      // status filter applied

        $this->assertStringContainsString('Draft Person', $this->get(route('admin.sales.export'))->streamedContent());
    }

    public function test_insights_report_downloads_as_csv_and_printable_pdf_page(): void
    {
        $service = app(SaleService::class);
        $service->confirm($service->save($this->saleData($this->car())));

        $csv = $this->get(route('admin.insights.export', ['period' => 'this_year']))->assertOk()->assertDownload()->streamedContent();
        foreach (['SALES & PROFIT', 'PURCHASING & COSTS', 'MONTHLY TREND', 'SALES IN PERIOD', 'This year'] as $needle) {
            $this->assertStringContainsString($needle, $csv);
        }

        $this->get(route('admin.insights.report', ['period' => 'bogus']))->assertOk()
            ->assertSee('Business report')->assertSee('This month')->assertSee('Print / save as PDF')->assertSee('Harshal Mittal');
    }

    public function test_guests_cannot_reach_admin_modules(): void
    {
        auth()->logout();
        $this->get(route('admin.sales.index'))->assertRedirect(route('admin.login'));
        $this->get(route('admin.insights'))->assertRedirect(route('admin.login'));
        $this->get(route('admin.sales.export'))->assertRedirect(route('admin.login'));
        $this->get(route('admin.insights.report'))->assertRedirect(route('admin.login'));
    }
}

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Dealer back-office: sales & invoicing, purchasing (suppliers, purchase invoices,
 * business costs), finance providers, vehicle sourcing requests and an e-mail audit log.
 *
 * Money in these tables is stored as DECIMAL(10,2) — invoices, VAT and costs need pence.
 * (Advertised car prices on `cars` remain whole pounds.)
 */
return new class extends Migration
{
    public function up(): void
    {
        // Gap-free, concurrency-safe document numbers (MWC26001, MWP26001, VR-260001 …)
        Schema::create('sequences', function (Blueprint $table) {
            $table->id();
            $table->string('key', 30);
            $table->unsignedSmallInteger('year');
            $table->unsignedInteger('value')->default(0);
            $table->unique(['key', 'year']);
        });

        Schema::create('finance_providers', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('contact_name', 100)->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('email', 150)->nullable();
            $table->string('website')->nullable();
            $table->decimal('commission_rate', 5, 2)->nullable(); // % of amount financed
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('suppliers', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('type', 20)->default('trade')->index(); // trade, auction, garage, private, services
            $table->string('contact_name', 100)->nullable();
            $table->string('email', 150)->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('address')->nullable();
            $table->string('vat_number', 20)->nullable();
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('cars', function (Blueprint $table) {
            $table->string('vin', 17)->nullable()->after('registration');
        });

        Schema::table('enquiries', function (Blueprint $table) {
            $table->timestamp('reviewed_at')->nullable()->after('status');
            $table->foreignId('reviewed_by')->nullable()->after('reviewed_at')->constrained('users')->nullOnDelete();
        });

        Schema::table('seller_submissions', function (Blueprint $table) {
            $table->string('vin', 17)->nullable()->after('registration');
            $table->timestamp('reviewed_at')->nullable()->after('status');
            $table->foreignId('reviewed_by')->nullable()->after('reviewed_at')->constrained('users')->nullOnDelete();
            $table->date('offer_valid_until')->nullable()->after('offer_amount');
            $table->timestamp('offer_sent_at')->nullable()->after('offer_valid_until');
            $table->timestamp('acknowledged_at')->nullable()->after('offer_sent_at');
        });

        Schema::table('testimonials', function (Blueprint $table) {
            $table->string('vehicle', 120)->nullable()->after('location');
            $table->boolean('is_featured')->default(false)->after('is_published');
        });

        Schema::create('sales', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_number', 20)->unique();
            $table->foreignId('car_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('enquiry_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('finance_provider_id')->nullable()->constrained()->nullOnDelete();

            // Customer (snapshot at time of sale)
            $table->string('customer_name', 120);
            $table->string('customer_email', 150)->nullable();
            $table->string('customer_phone', 30)->nullable();
            $table->string('address_line1')->nullable();
            $table->string('address_line2')->nullable();
            $table->string('town', 80)->nullable();
            $table->string('county', 80)->nullable();
            $table->string('postcode', 10)->nullable();

            // Vehicle (snapshot — the invoice must not change if the car record is edited later)
            $table->string('vehicle_description', 200);
            $table->string('registration', 12)->nullable();
            $table->string('vin', 17)->nullable();
            $table->unsignedInteger('mileage')->nullable();

            $table->date('sale_date')->index();
            $table->decimal('sale_price', 10, 2);
            $table->decimal('discount', 10, 2)->default(0);
            $table->decimal('part_exchange_allowance', 10, 2)->default(0);
            $table->string('part_exchange_registration', 12)->nullable();
            $table->string('part_exchange_description', 200)->nullable();
            $table->decimal('finance_amount', 10, 2)->default(0);
            $table->string('payment_method', 20)->default('full_amount'); // full_amount, finance, deposit_balance

            $table->unsignedTinyInteger('warranty_months')->nullable();
            $table->string('warranty_provider', 80)->nullable();
            $table->string('handover', 20)->default('collection'); // collection, delivery
            $table->timestamp('handed_over_at')->nullable();

            $table->string('status', 20)->default('draft')->index(); // draft, confirmed, completed, cancelled
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamp('invoice_sent_at')->nullable();

            $table->text('notes')->nullable();           // printed on the invoice
            $table->text('internal_notes')->nullable();  // admin only
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('sale_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_id')->constrained()->cascadeOnDelete();
            $table->string('description', 150);
            $table->decimal('amount', 10, 2);
            $table->timestamps();
        });

        Schema::create('sale_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_id')->constrained()->cascadeOnDelete();
            $table->decimal('amount', 10, 2);
            $table->string('method', 20); // cash, card, bank_transfer, finance, part_exchange
            $table->string('reference', 80)->nullable();
            $table->date('paid_on');
            $table->timestamps();
        });

        Schema::create('purchase_invoices', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 20)->unique();
            $table->string('supplier_reference', 60)->nullable(); // the supplier's own invoice no.
            $table->foreignId('supplier_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('seller_submission_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('car_id')->nullable()->constrained()->nullOnDelete();

            // Seller snapshot (private sellers have no supplier record)
            $table->string('seller_name', 120);
            $table->string('seller_email', 150)->nullable();
            $table->string('seller_phone', 30)->nullable();
            $table->string('seller_address')->nullable();

            $table->string('vehicle_description', 200);
            $table->string('registration', 12)->nullable();
            $table->string('vin', 17)->nullable();
            $table->unsignedInteger('mileage')->nullable();

            $table->date('purchase_date')->index();
            $table->decimal('amount', 10, 2);                         // agreed purchase price (gross)
            $table->decimal('vat_amount', 10, 2)->default(0);         // only for VAT-qualifying trade purchases
            $table->decimal('finance_settlement', 10, 2)->default(0); // paid directly to seller's finance company
            $table->decimal('amount_paid', 10, 2)->default(0);
            $table->string('payment_method', 20)->default('bank_transfer');
            $table->string('payment_status', 20)->default('unpaid')->index(); // unpaid, part_paid, paid
            $table->date('paid_on')->nullable();
            $table->string('payment_reference', 80)->nullable();
            $table->date('due_on')->nullable();

            $table->text('notes')->nullable();
            $table->timestamp('seller_notified_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('business_costs', function (Blueprint $table) {
            $table->id();
            $table->string('category', 30)->index();
            $table->string('description', 200);
            $table->foreignId('car_id')->nullable()->constrained()->nullOnDelete();      // reconditioning cost for a vehicle
            $table->foreignId('supplier_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('amount', 10, 2);       // net
            $table->decimal('vat_amount', 10, 2)->default(0);
            $table->date('incurred_on')->index();
            $table->string('payment_method', 20)->nullable();
            $table->string('reference', 80)->nullable();
            $table->string('receipt_path')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('vehicle_requests', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 20)->unique();
            $table->string('customer_name', 120);
            $table->string('customer_email', 150)->nullable();
            $table->string('customer_phone', 30)->nullable();
            $table->string('make', 60)->index();
            $table->string('model', 80)->nullable();
            $table->unsignedSmallInteger('year_from')->nullable();
            $table->unsignedSmallInteger('year_to')->nullable();
            $table->unsignedInteger('max_mileage')->nullable();
            $table->unsignedInteger('budget_min')->nullable();
            $table->unsignedInteger('budget_max')->nullable();
            $table->string('fuel_type', 30)->nullable();
            $table->string('transmission', 20)->nullable();
            $table->string('body_type', 30)->nullable();
            $table->string('colour', 40)->nullable();
            $table->text('notes')->nullable();
            $table->string('status', 20)->default('new')->index(); // new, searching, matched, completed, cancelled
            $table->string('priority', 10)->default('normal')->index(); // normal, high, urgent
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('matched_car_id')->nullable()->constrained('cars')->nullOnDelete();
            $table->date('follow_up_on')->nullable()->index();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();
        });

        Schema::create('email_logs', function (Blueprint $table) {
            $table->id();
            $table->morphs('emailable');
            $table->string('type', 40);
            $table->string('recipient', 150);
            $table->string('subject');
            $table->string('status', 10)->default('sent'); // sent, failed
            $table->text('error')->nullable();
            $table->foreignId('sent_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('email_logs');
        Schema::dropIfExists('vehicle_requests');
        Schema::dropIfExists('business_costs');
        Schema::dropIfExists('purchase_invoices');
        Schema::dropIfExists('sale_payments');
        Schema::dropIfExists('sale_items');
        Schema::dropIfExists('sales');

        Schema::table('testimonials', fn (Blueprint $t) => $t->dropColumn(['vehicle', 'is_featured']));
        Schema::table('seller_submissions', function (Blueprint $t) {
            $t->dropConstrainedForeignId('reviewed_by');
            $t->dropColumn(['vin', 'reviewed_at', 'offer_valid_until', 'offer_sent_at', 'acknowledged_at']);
        });
        Schema::table('enquiries', function (Blueprint $t) {
            $t->dropConstrainedForeignId('reviewed_by');
            $t->dropColumn('reviewed_at');
        });
        Schema::table('cars', fn (Blueprint $t) => $t->dropColumn('vin'));

        Schema::dropIfExists('suppliers');
        Schema::dropIfExists('finance_providers');
        Schema::dropIfExists('sequences');
    }
};

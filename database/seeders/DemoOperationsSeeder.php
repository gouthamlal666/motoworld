<?php

namespace Database\Seeders;

use App\Models\BusinessCost;
use App\Models\Car;
use App\Models\Enquiry;
use App\Models\FinanceProvider;
use App\Models\PurchaseInvoice;
use App\Models\Sale;
use App\Models\SellerSubmission;
use App\Models\Supplier;
use App\Models\User;
use App\Models\VehicleRequest;
use App\Services\SaleService;
use App\Services\SellerPipeline;
use App\Support\DocumentNumber;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;

/**
 * Demo data for the back-office modules (sales, purchasing, finance, requests).
 * Safe to run on top of DatabaseSeeder: `php artisan db:seed --class=DemoOperationsSeeder`.
 * Sends no e-mails.
 */
class DemoOperationsSeeder extends Seeder
{
    public function run(): void
    {
        if (Sale::exists()) {
            $this->command?->warn('Sales already exist — skipping demo operations data.');

            return;
        }

        Auth::login(User::staff()->first());

        $providers = collect([
            ['Zuto Limited', '01625 619 944', null, 'zuto.com', 1.50],
            ['Vizion Finance', '0203 322 1905', 'sales@vizionfinance.co.uk', 'vizionfinance.co.uk', 2.00],
            ['Presto Finance Ltd', '0117 463 9854', 'sales@prestofinance.co.uk', 'prestofinance.co.uk', 1.75],
        ])->map(fn ($p) => FinanceProvider::create(['name' => $p[0], 'phone' => $p[1], 'email' => $p[2], 'website' => $p[3], 'commission_rate' => $p[4]]));

        $suppliers = collect([
            ['Essex Trade Auctions (demo)', 'auction', 'Auction desk', 'trade@example.com', '01245 000 101'],
            ['Chelmsford Motor Repairs (demo)', 'garage', 'Dave', 'workshop@example.com', '01245 000 202'],
            ['Shine Mobile Valeting (demo)', 'services', 'Priya', 'valet@example.com', '07700 900 303'],
            ['Trade Partner Motors (demo)', 'trade', 'Sam', 'sam@example.com', '01268 000 404'],
        ])->map(fn ($s) => Supplier::create(['name' => $s[0], 'type' => $s[1], 'contact_name' => $s[2], 'email' => $s[3], 'phone' => $s[4]]));
        [$auction, $garage, $valet, $trade] = $suppliers->all();

        // Back-fill purchase invoices + prep costs for current stock so margins are calculable.
        foreach (Car::all() as $i => $car) {
            $bought = Carbon::parse($car->created_at)->subDays(3);
            $cost = round($car->price * (0.74 + ($i % 4) * 0.02), -1);
            PurchaseInvoice::create([
                'reference' => DocumentNumber::next('purchase'), 'supplier_id' => ($i % 2 ? $auction : $trade)->id, 'car_id' => $car->id,
                'seller_name' => ($i % 2 ? $auction : $trade)->name, 'vehicle_description' => $car->full_title, 'registration' => $car->registration,
                'mileage' => $car->mileage, 'purchase_date' => $bought, 'amount' => $cost, 'amount_paid' => $cost, 'payment_method' => 'bank_transfer',
                'payment_reference' => 'BACS '.strtoupper(substr(md5((string) $car->id), 0, 6)),
            ]);
            BusinessCost::create(['category' => 'preparation', 'description' => 'Full valet & machine polish', 'car_id' => $car->id, 'supplier_id' => $valet->id, 'amount' => 85, 'vat_amount' => 17, 'incurred_on' => $bought->copy()->addDay(), 'payment_method' => 'card']);
            if ($i % 3 === 0) {
                BusinessCost::create(['category' => 'mot_service', 'description' => 'Service & MOT', 'car_id' => $car->id, 'supplier_id' => $garage->id, 'amount' => 189, 'vat_amount' => 37.80, 'incurred_on' => $bought->copy()->addDays(2), 'payment_method' => 'bank_transfer']);
            }
        }

        // Historic sold cars across the last 10 months (fills the trend chart).
        $history = [
            ['Ford', 'Fiesta', '1.0 EcoBoost Zetec', 2018, 7495, 9], ['Vauxhall', 'Astra', '1.4T SRi', 2017, 6995, 8], ['Toyota', 'Yaris', '1.5 Hybrid Icon', 2019, 10495, 7],
            ['Honda', 'Civic', '1.0 VTEC SR', 2018, 9995, 6], ['Kia', 'Sportage', '1.6 GDi 2', 2016, 8995, 5], ['Skoda', 'Fabia', '1.0 TSI SE', 2019, 8250, 4],
            ['Volkswagen', 'Tiguan', '2.0 TDI SE Nav', 2017, 13995, 3], ['Nissan', 'Juke', '1.6 Acenta', 2016, 6495, 2], ['Smart', 'ForTwo', '1.0 Passion', 2014, 2000, 1],
            ['Skoda', 'Rapid Spaceback', '1.0 TSI SE', 2017, 3250, 0],
        ];
        $customers = [['Harshal Mittal', 'CM1 2AB'], ['Abdur Rahman', 'CM2 7QT'], ['Jeevan Thomas', 'CM3 4LP'], ['Robin George', 'SS1 1AA'], ['Anna Clarke', 'CO1 1BX'], ['Tom Reeves', 'CM8 2DD'], ['Leah Patel', 'RM1 3HJ'], ['Gary Holt', 'CM7 1PL'], ['Nina Ford', 'SS14 3RF'], ['Oscar Lane', 'CM9 5QN']];
        $service = app(SaleService::class);
        foreach ($history as $n => [$make, $model, $variant, $year, $price, $monthsAgo]) {
            $soldOn = now()->subMonths($monthsAgo)->startOfMonth()->addDays(3 + $n % 20)->min(now());
            $car = Car::create(['make' => $make, 'model' => $model, 'variant' => $variant, 'year' => $year, 'price' => $price, 'mileage' => 40000 + $n * 5100,
                'fuel_type' => 'Petrol', 'transmission' => 'Manual', 'body_type' => 'Hatchback', 'registration' => strtoupper(substr($make, 0, 2)).($year - 2000).' '.chr(65 + $n).'XY',
                'status' => 'available', 'description' => 'Sold vehicle (demo history).']);
            $car->forceFill(['created_at' => $soldOn->copy()->subDays(18 + $n * 3)])->save();
            PurchaseInvoice::create(['reference' => DocumentNumber::next('purchase'), 'supplier_id' => $auction->id, 'car_id' => $car->id, 'seller_name' => $auction->name,
                'vehicle_description' => $car->full_title, 'registration' => $car->registration, 'mileage' => $car->mileage, 'purchase_date' => $car->created_at->subDays(2),
                'amount' => round($price * 0.78, -1), 'amount_paid' => round($price * 0.78, -1), 'payment_method' => 'bank_transfer']);
            BusinessCost::create(['category' => $n % 2 ? 'repairs' : 'tyres', 'description' => $n % 2 ? 'Brake pads & discs' : '2 × front tyres', 'car_id' => $car->id, 'supplier_id' => $garage->id,
                'amount' => 120 + $n * 15, 'vat_amount' => round((120 + $n * 15) * .2, 2), 'incurred_on' => $car->created_at->addDay(), 'payment_method' => 'card']);

            [$name, $postcode] = $customers[$n];
            $finance = $n % 3 === 1;
            $sale = $service->save([
                'car_id' => $car->id, 'customer_name' => $name, 'customer_email' => strtolower(str_replace(' ', '.', $name)).'@example.com', 'customer_phone' => '07700 9'.str_pad((string) (10000 + $n * 731), 5, '0'),
                'address_line1' => (10 + $n).' Station Road', 'town' => 'Chelmsford', 'postcode' => $postcode,
                'sale_date' => $soldOn->toDateString(), 'sale_price' => $price, 'discount' => $n % 4 === 0 ? 100 : 0,
                'part_exchange_allowance' => $n === 6 ? 1500 : 0, 'part_exchange_registration' => $n === 6 ? 'AB12 CDE' : null, 'part_exchange_description' => $n === 6 ? '2012 Ford Focus' : null,
                'payment_method' => $finance ? 'finance' : 'full_amount', 'finance_provider_id' => $finance ? $providers[$n % 3]->id : null, 'finance_amount' => $finance ? round($price * 0.8) : 0,
                'warranty_months' => 3, 'warranty_provider' => config('motoworld.warranty_provider'), 'handover' => $n % 2 ? 'delivery' : 'collection',
            ], $n % 3 === 0 ? [['description' => 'Extended 12-month warranty', 'amount' => 249]] : []);
            $sale->forceFill(['created_at' => $soldOn])->save();
            $service->confirm($sale);
            $sale->load('items', 'payments');
            if ($n !== 0) { // leave the most recent sale with a balance due
                $service->addPayment($sale, $sale->customer_payable, $n % 2 ? 'bank_transfer' : 'card', $soldOn->toDateString(), 'INV '.$sale->invoice_number);
                $service->complete($sale->fresh(['items', 'payments']));
            } else {
                $service->addPayment($sale, 500, 'card', $soldOn->toDateString(), 'Deposit');
            }
        }

        // A draft sale from a real enquiry.
        if ($enquiry = Enquiry::whereNotNull('car_id')->where('status', 'new')->first()) {
            $service->save($service->draftFromEnquiry($enquiry) + ['sale_date' => today()->toDateString(), 'handover' => 'collection', 'warranty_months' => 3, 'warranty_provider' => config('motoworld.warranty_provider')]);
        }

        // Seller journey: one offer sent, one purchased with invoice.
        $pipeline = app(SellerPipeline::class);
        if ($mark = SellerSubmission::where('status', 'new')->first()) {
            $pipeline->makeOffer($mark, 6800, today()->addDays(7)->toDateString(), 'Thanks for the photos — we have allowed for the scuff on the rear bumper.', email: false);
        }
        $lyju = SellerSubmission::create([
            'name' => 'Lyju Urmies', 'email' => 'lyju@example.com', 'phone' => '07733 811092', 'contact_preference' => 'email',
            'address_line1' => '4 Mill Lane', 'town' => 'Chelmsford', 'postcode' => 'CM2 0AB', 'make' => 'Land Rover', 'model' => 'Range Rover Evoque',
            'year' => 2016, 'registration' => 'LR16 EVQ', 'mileage' => 71200, 'fuel_type' => 'Diesel', 'transmission' => 'Automatic', 'outstanding_finance' => true,
            'asking_price' => 12500, 'terms_version' => config('motoworld.terms_version'), 'terms_accepted_at' => now()->subDays(8), 'created_at' => now()->subDays(8),
        ]);
        $pipeline->makeOffer($lyju, 11800, today()->addDays(2)->toDateString(), email: false);
        $pipeline->purchase($lyju, ['amount' => 11800, 'purchase_date' => today()->subDay()->toDateString(), 'finance_settlement' => 4210.55, 'payment_method' => 'bank_transfer', 'amount_paid' => 4210.55, 'mileage' => 71250, 'vin' => 'SALVA2AE4GH123456', 'notes' => 'Collected with 2 keys, V5C and full Land Rover service history.'], addToStock: true, emailSeller: false);

        // Vehicle requests.
        $staff = User::staff()->first();
        $reqs = [
            ['Libin', 'Honda', 'HR-V', 2016, null, 60000, null, 12000, 'Automatic', 'searching', 'normal', true, -2],
            ['Libin', 'Volkswagen', 'Tiguan', 2017, null, 70000, 10000, 15000, null, 'new', 'normal', false, 1],
            ['Arun c/o Tijo Scotland', 'Nissan', 'Qashqai', 2015, 2019, 90000, null, 9000, null, 'new', 'high', false, -1],
            ['Sophie Turner', 'Toyota', null, 2018, null, 50000, null, 15000, 'Automatic', 'searching', 'urgent', true, 0],
            ['Mo Ahmed', 'BMW', '3 Series', 2018, null, null, 12000, 17000, null, 'new', 'normal', false, 4],
            ['Kate Long', 'Ford', 'Kuga', 2019, null, 45000, null, 18000, null, 'completed', 'normal', true, null],
            ['Ian Brooks', 'Audi', 'A3', 2017, null, null, null, 11000, 'Manual', 'cancelled', 'normal', false, null],
        ];
        foreach ($reqs as $k => [$name, $make, $model, $yf, $yt, $mm, $bmin, $bmax, $trans, $status, $prio, $assigned, $follow]) {
            VehicleRequest::create([
                'reference' => DocumentNumber::next('vehicle_request'), 'customer_name' => $name, 'customer_phone' => '07700 90'.str_pad((string) (1000 + $k * 37), 4, '0'),
                'customer_email' => strtolower(explode(' ', $name)[0]).'@example.com', 'make' => $make, 'model' => $model, 'year_from' => $yf, 'year_to' => $yt,
                'max_mileage' => $mm, 'budget_min' => $bmin, 'budget_max' => $bmax, 'transmission' => $trans, 'status' => $status, 'priority' => $prio,
                'assigned_to' => $assigned ? $staff->id : null, 'follow_up_on' => $follow !== null ? today()->addDays($follow) : null,
                'created_at' => now()->subDays(20 - $k * 2),
            ]);
        }

        // Overheads this month.
        foreach ([['advertising', 'AutoTrader listing package', 399], ['rent', 'Forecourt rent', 1250], ['insurance', 'Motor trade insurance', 186.40], ['software', 'Dealer management & HPI credits', 59]] as [$cat, $desc, $amt]) {
            BusinessCost::create(['category' => $cat, 'description' => $desc, 'amount' => $amt, 'vat_amount' => $cat === 'insurance' ? 0 : round($amt * .2, 2), 'incurred_on' => now()->startOfMonth()->addDays(2), 'payment_method' => 'direct_debit']);
        }

        // Reviews: tie a few to vehicles and feature them.
        \App\Models\Testimonial::orderBy('sort_order')->limit(4)->get()->each(fn ($t, $i) => $t->update(['is_featured' => true, 'vehicle' => ['Honda Civic', 'Volkswagen Tiguan', 'Nissan Qashqai', 'Toyota C-HR'][$i]]));

        Auth::logout();
    }
}

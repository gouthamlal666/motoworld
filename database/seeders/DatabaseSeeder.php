<?php

namespace Database\Seeders;

use App\Models\Car;
use App\Models\Enquiry;
use App\Models\SellerSubmission;
use App\Models\Testimonial;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => env('ADMIN_EMAIL', 'admin@motoworld.test')],
            ['name' => 'Motoworld Admin', 'password' => env('ADMIN_PASSWORD', 'change-me-now'), 'role_id' => \App\Models\Role::owner()->id, 'is_active' => true]
        );

        // Placeholder stock photography (hotlinked). Replace via Admin → Cars → Edit → Photos.
        $pool = [
            '1494976388531-d1058494cdd8', '1503376780353-7e6692767b70', '1552519507-da3b142c6e3d',
            '1580273916550-e323be2ae537', '1617531653332-bd46c24f2068', '1606664515524-ed2f786a0bd6',
            '1549317661-bd32c8ce0db2', '1541899481282-d53bffe3c35d', '1502877338535-766e1452684a',
            '1533473359331-0135ef1b58bf', '1525609004556-c46c7d6cf023', '1542362567-b07e54358753',
            '1511919884226-fd3cad34687c', '1485291571150-772bcfc10da5', '1617814076367-b759c7d7e738',
            '1609521263047-f8f205293f24', '1606016159991-dfe4f2746ad5', '1555215695-3004980ad54e',
            '1618843479313-40f8afb4b4d8', '1590362891991-f776e747a588', '1583121274602-3e2820c69888',
            '1560958089-b8a1929cea89', '1568605117036-5fe5e7bab0b7', '1571607388263-1044f9ea01dd',
            '1544636331-e26879cd4d9b', '1514316454349-750a7fd3da3a', '1503736334956-4c8f8e92946d',
            '1519641471654-76ce0107ad1b', '1494905998402-395d579af36f', '1616422285623-13ff0162193c',
        ];

        $cars = [
            ['Land Rover', 'Range Rover Velar', 'D240 R-Dynamic SE', 2018, 18000, 68400, 'Diesel', 'Automatic', 'SUV', 'Santorini Black', 2.0, 5, 5, 3, 23, 190, 44.1, 167, true],
            ['BMW', '3 Series', '330e M Sport', 2019, 15995, 52100, 'Plug-in Hybrid', 'Automatic', 'Saloon', 'Mineral White', 2.0, 4, 5, 2, 31, 10, 166.2, 39, true],
            ['Toyota', 'C-HR', '1.8 Hybrid Design', 2020, 14250, 38900, 'Hybrid', 'Automatic', 'SUV', 'Nebula Blue', 1.8, 5, 5, 1, 15, 180, 54.3, 118, true],
            ['Audi', 'A3 Sportback', '35 TFSI S line', 2021, 16450, 29800, 'Petrol', 'Manual', 'Hatchback', 'Glacier White', 1.5, 5, 5, 1, 25, 190, 47.1, 135, false],
            ['Mercedes-Benz', 'C-Class', 'C220d AMG Line', 2017, 11995, 74200, 'Diesel', 'Automatic', 'Estate', 'Obsidian Black', 2.1, 5, 5, 2, 30, 190, 58.9, 119, false],
            ['Volkswagen', 'Golf', '1.5 TSI Life', 2020, 12750, 41500, 'Petrol', 'Manual', 'Hatchback', 'Moonstone Grey', 1.5, 5, 5, 2, 18, 190, 50.4, 127, false],
            ['Ford', 'Kuga', '2.5 PHEV ST-Line', 2021, 17495, 33200, 'Plug-in Hybrid', 'Automatic', 'SUV', 'Magnetic Grey', 2.5, 5, 5, 1, 22, 10, 201.8, 32, false],
            ['Nissan', 'Qashqai', '1.5 dCi N-Connecta', 2017, 8495, 81300, 'Diesel', 'Manual', 'SUV', 'Pearl White', 1.5, 5, 5, 3, 14, 35, 64.2, 103, false],
            ['Vauxhall', 'Corsa', '1.2 SE', 2016, 4995, 59800, 'Petrol', 'Manual', 'Hatchback', 'Flaming Red', 1.2, 5, 5, 3, 4, 165, 44.1, 133, false],
            ['Honda', 'Jazz', '1.3 i-VTEC EX', 2013, 3995, 92400, 'Petrol', 'Automatic', 'Hatchback', 'Alabaster Silver', 1.3, 5, 5, 4, 7, 165, 51.4, 126, false],
            ['Fiat', 'Bravo', '1.4 Active', 2008, 1500, 104600, 'Petrol', 'Manual', 'Hatchback', 'Bossa Nova White', 1.4, 5, 5, 6, 6, 325, 41.5, 159, false],
        ];

        $allFeatures = collect(Car::FEATURES)->flatten()->all();
        $descriptions = [
            'Presented in excellent condition inside and out, this car has been fully inspected by our team and comes with a fresh valet. It drives beautifully with no warning lights, and has been owned by careful keepers.',
            'A well-specified example with a great history file. Every car we sell is HPI checked, inspected and road tested before it goes on sale, so you can buy with confidence.',
        ];

        foreach ($cars as $i => [$make, $model, $variant, $year, $price, $miles, $fuel, $trans, $body, $colour, $engine, $doors, $seats, $owners, $ig, $tax, $mpg, $co2, $featured]) {
            $car = Car::create([
                'make' => $make, 'model' => $model, 'variant' => $variant, 'year' => $year,
                'price' => $price, 'mileage' => $miles, 'fuel_type' => $fuel, 'transmission' => $trans,
                'body_type' => $body, 'colour' => $colour, 'engine_size' => $engine, 'doors' => $doors, 'seats' => $seats,
                'registration' => null, 'owners' => $owners, 'keys' => $year > 2012 ? 2 : 1, 'logbook' => true,
                'service_history' => $year >= 2016 ? 'Full' : 'Partial',
                'mot_expiry' => now()->addMonths(3 + $i)->startOfMonth(),
                'ulez_compliant' => ($fuel === 'Diesel' && $year >= 2016) || ($fuel !== 'Diesel' && $year >= 2006),
                'imported' => false, 'write_off_category' => null, 'hpi_clear' => true,
                'insurance_group' => $ig, 'road_tax' => $tax, 'mpg' => $mpg, 'co2' => $co2,
                'features' => collect($allFeatures)->shuffle()->take(max(6, 22 - $i * 2))->values()->all(),
                'description' => $descriptions[$i % 2]."\n\nPart exchange welcome. Nationwide home delivery available. Call or send an enquiry to arrange a viewing.",
                'inspection_notes' => "Multi-point inspection completed.\n• Tyres: all above 4mm\n• Brakes: pads & discs within tolerance\n• Bodywork: minor age-related marks only\n• Interior: clean, no tears or stains\n• Road test: drives straight, no knocks or warning lights",
                'warranty_info' => null,
                'video_url' => $i === 0 ? 'https://www.youtube.com/@vibesofuklife' : null,
                'status' => $i === 4 ? 'reserved' : 'available',
                'is_featured' => $featured,
                'views' => random_int(20, 400),
            ]);
            foreach ([0, 1, 2] as $k) {
                $car->images()->create([
                    'path' => 'https://images.unsplash.com/photo-'.$pool[($i * 3 + $k) % count($pool)].'?auto=format&fit=crop&w=1600&q=80',
                    'sort_order' => $k,
                ]);
            }
        }
        Car::first()->update(['video_url' => null]);

        $reviews = [
            ['James Pearson', 'Chelmsford', 5, 'Bought a Golf from Motoworld and the whole process was easy. Car was exactly as described and they even delivered it to my door.', 9],
            ['Sarah Khan', 'Colchester', 5, 'Honest, friendly and no pressure. They answered every question and sorted the finance quickly. Highly recommend.', 16],
            ['Daniel Reid', 'Brentwood', 5, 'Sold my old car to them — fair offer, paid same day, no messing around. Will definitely use again.', 24],
            ['Priya Mehta', 'Basildon', 5, 'Great communication from start to finish. The 90-day warranty gave me real peace of mind.', 35],
            ['Oliver Grant', 'Southend-on-Sea', 5, 'Really impressed. The car was spotless when I collected it, with a fresh MOT and full service. The team took the time to walk me through everything and even followed up a week later to check I was happy. Proper old-school customer service.', 48],
            ['Emma Collins', 'Braintree', 5, 'First time buying a car on my own and they made it so easy. No hard sell at all.', 63],
            ['Mohammed Ali', 'Romford', 4, 'Good choice of cars and fair prices. Delivery took a couple of days longer than planned but they kept me updated the whole time.', 80],
            ['Hannah Wright', 'Witham', 5, 'Part-exchanged my old Corsa and drove away in a lovely C-HR. Fair price for my car and the whole thing took less than an hour.', 97],
        ];
        foreach ($reviews as $n => [$name, $loc, $rating, $body, $daysAgo]) {
            $t = Testimonial::create(['name' => $name, 'location' => $loc, 'rating' => $rating, 'body' => $body, 'sort_order' => $n]);
            $t->forceFill(['created_at' => now()->subDays($daysAgo), 'updated_at' => now()->subDays($daysAgo)])->save();
        }

        $car = Car::where('make', 'BMW')->first();
        Enquiry::create(['car_id' => $car->id, 'name' => 'Tom Baker', 'email' => 'tom@example.com', 'phone' => '07700 900456', 'preferred_call_time' => 'Evening (5–8)', 'finance_interest' => 'Interested in finance', 'town' => 'Chelmsford', 'postcode' => 'CM1 1AA', 'message' => 'Is the car still available for a viewing this weekend?']);
        Enquiry::create(['car_id' => Car::where('make', 'Toyota')->first()->id, 'name' => 'Lucy Hart', 'email' => 'lucy@example.com', 'phone' => '07700 900789', 'preferred_call_time' => 'Any time', 'finance_interest' => 'Paying cash', 'postcode' => 'CM2 6AB', 'status' => 'contacted', 'created_at' => now()->subDays(3)]);

        SellerSubmission::create([
            'name' => 'Mark Ellis', 'email' => 'mark@example.com', 'phone' => '07700 900111', 'contact_preference' => 'phone',
            'address_line1' => '12 High Street', 'town' => 'Chelmsford', 'postcode' => 'CM1 1BE',
            'make' => 'Skoda', 'model' => 'Octavia', 'year' => 2018, 'registration' => 'AB18 CDE', 'mileage' => 61000,
            'fuel_type' => 'Diesel', 'transmission' => 'Manual', 'outstanding_finance' => false, 'asking_price' => 7500,
            'known_issues' => 'Small scuff on rear bumper.', 'terms_version' => config('motoworld.terms_version'), 'terms_accepted_at' => now(),
        ]);
    
        $this->call(DemoOperationsSeeder::class);
        $this->call(GallerySeeder::class);
    }
}

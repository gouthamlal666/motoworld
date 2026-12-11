<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cars', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('make', 60)->index();
            $table->string('model', 80);
            $table->string('variant', 120)->nullable();
            $table->unsignedSmallInteger('year')->index();
            $table->unsignedInteger('price')->index();
            $table->unsignedInteger('mileage');
            $table->string('fuel_type', 30)->index();
            $table->string('transmission', 20)->index();
            $table->string('body_type', 30)->nullable();
            $table->string('colour', 40)->nullable();
            $table->decimal('engine_size', 3, 1)->nullable();
            $table->unsignedTinyInteger('doors')->nullable();
            $table->unsignedTinyInteger('seats')->nullable();
            $table->string('registration', 12)->nullable();

            // Ownership & history
            $table->unsignedTinyInteger('owners')->nullable();
            $table->unsignedTinyInteger('keys')->nullable();
            $table->boolean('logbook')->default(true);
            $table->string('service_history', 20)->nullable(); // Full, Partial, None
            $table->date('mot_expiry')->nullable();

            // Costs & checks
            $table->boolean('ulez_compliant')->default(false);
            $table->boolean('imported')->default(false);
            $table->string('write_off_category', 5)->nullable(); // null = not recorded, S, N
            $table->boolean('hpi_clear')->default(true);
            $table->unsignedTinyInteger('insurance_group')->nullable();
            $table->unsignedSmallInteger('road_tax')->nullable(); // £ per year
            $table->decimal('mpg', 4, 1)->nullable();
            $table->unsignedSmallInteger('co2')->nullable();

            $table->json('features')->nullable();
            $table->text('description')->nullable();
            $table->text('inspection_notes')->nullable();
            $table->text('warranty_info')->nullable();
            $table->string('video_url')->nullable();

            $table->string('status', 20)->default('available')->index(); // available, reserved, sold, draft
            $table->boolean('is_featured')->default(false);
            $table->unsignedInteger('views')->default(0);
            $table->timestamp('sold_at')->nullable();
            $table->timestamps();
        });

        Schema::create('car_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('car_id')->constrained()->cascadeOnDelete();
            $table->string('path');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('enquiries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('car_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('email');
            $table->string('phone', 30);
            $table->string('preferred_call_time', 30)->nullable();
            $table->string('finance_interest', 30)->nullable();
            $table->string('address_line1')->nullable();
            $table->string('address_line2')->nullable();
            $table->string('town', 80)->nullable();
            $table->string('county', 80)->nullable();
            $table->string('postcode', 10)->nullable();
            $table->text('message')->nullable();
            $table->string('status', 20)->default('new')->index(); // new, contacted, closed
            $table->text('admin_notes')->nullable();
            $table->timestamps();
        });

        Schema::create('seller_submissions', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email');
            $table->string('phone', 30);
            $table->string('contact_preference', 20)->default('phone');
            $table->string('address_line1');
            $table->string('address_line2')->nullable();
            $table->string('town', 80);
            $table->string('county', 80)->nullable();
            $table->string('postcode', 10);
            $table->string('make', 60);
            $table->string('model', 80);
            $table->unsignedSmallInteger('year');
            $table->string('registration', 12);
            $table->unsignedInteger('mileage');
            $table->string('fuel_type', 30);
            $table->string('transmission', 20);
            $table->boolean('outstanding_finance')->default(false);
            $table->unsignedInteger('asking_price')->nullable();
            $table->text('known_issues')->nullable();
            $table->json('photos')->nullable();
            $table->string('terms_version', 20);
            $table->timestamp('terms_accepted_at');
            $table->string('status', 20)->default('new')->index(); // new, contacted, offer_made, purchased, declined
            $table->unsignedInteger('offer_amount')->nullable();
            $table->text('admin_notes')->nullable();
            $table->timestamps();
        });

        Schema::create('testimonials', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('location')->nullable();
            $table->unsignedTinyInteger('rating')->default(5);
            $table->text('body');
            $table->boolean('is_published')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('testimonials');
        Schema::dropIfExists('seller_submissions');
        Schema::dropIfExists('enquiries');
        Schema::dropIfExists('car_images');
        Schema::dropIfExists('cars');
    }
};

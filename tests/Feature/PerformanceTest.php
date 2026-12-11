<?php

namespace Tests\Feature;

use App\Livewire\Admin\Cars\Form;
use App\Models\Car;
use App\Models\Role;
use App\Models\Testimonial;
use App\Models\User;
use App\Support\Img;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class PerformanceTest extends TestCase
{
    use RefreshDatabase;

    private function car(array $attrs = []): Car
    {
        return Car::create($attrs + ['make' => 'Skoda', 'model' => 'Rapid', 'year' => 2017, 'price' => 3250, 'mileage' => 64000,
            'fuel_type' => 'Petrol', 'transmission' => 'Manual', 'status' => 'available']);
    }

    public function test_unsplash_images_are_resized_and_local_files_pass_through(): void
    {
        $remote = 'https://images.unsplash.com/photo-123?auto=format&fit=crop&w=1600&q=80';

        $this->assertStringContainsString('w=720', Img::url($remote, 720));
        $this->assertStringContainsString('q=72', Img::url($remote, 720));
        $this->assertStringNotContainsString('w=1600', Img::url($remote, 720));
        $this->assertStringContainsString('1280w', Img::srcset($remote, [640, 1280]));

        $this->assertSame('/storage/cars/1/a.webp', Img::url('/storage/cars/1/a.webp', 720));
        $this->assertSame('', Img::srcset('/storage/cars/1/a.webp'));
        $this->assertNull(Img::url(null, 720));
    }

    public function test_car_cards_use_small_thumbnails(): void
    {
        $car = $this->car();
        $car->images()->create(['path' => 'https://images.unsplash.com/photo-123?auto=format&fit=crop&w=1600&q=80', 'sort_order' => 0]);

        $this->assertStringContainsString('w=720', $car->fresh()->cover_thumb_url);
        $this->get('/')->assertOk()->assertSee('w=720', false);
    }

    public function test_homepage_cache_is_cleared_when_stock_changes(): void
    {
        $this->car(['make' => 'Skoda']);
        $this->get('/')->assertOk()->assertSee('Skoda');
        $this->assertTrue(Cache::has('home:showcase'));

        $this->car(['make' => 'Volvo']);
        $this->assertFalse(Cache::has('home:showcase'));
        $this->assertFalse(Cache::has('home:facets'));
        $this->get('/')->assertOk()->assertSee('Volvo');
    }

    public function test_homepage_works_when_served_from_a_real_serializing_cache(): void
    {
        // The array store used in tests keeps PHP objects as-is; the database/file stores
        // used in production serialize them and refuse to restore objects. Mimic that.
        config(['cache.default' => 'database']);
        $car = $this->car(['make' => 'Skoda']);
        $car->images()->create(['path' => 'https://images.unsplash.com/photo-123?auto=format&fit=crop&w=1600&q=80', 'sort_order' => 0]);
        Testimonial::create(['name' => 'Sam', 'rating' => 5, 'body' => 'Great service', 'is_published' => true]);
        Cache::flush();

        $this->get('/')->assertOk(); // fills the cache
        $this->get('/')->assertOk()->assertSee('Skoda')->assertSee('Great service')->assertSee('fetchpriority="high"', false);
    }

    public function test_admin_car_photos_are_stored_as_webp_with_a_thumbnail(): void
    {
        Storage::fake('public');
        $this->actingAs(User::create(['name' => 'Owner', 'email' => 'o@test.local', 'password' => 'secret-pass-1', 'role_id' => Role::owner()->id]));
        $car = $this->car();

        Livewire::test(Form::class, ['car' => $car])
            ->set('uploads', [UploadedFile::fake()->image('IMG_0001.jpg', 4000, 3000)])
            ->call('save')->assertHasNoErrors();

        $image = $car->images()->first();
        $this->assertStringEndsWith('.webp', $image->path);
        $this->assertStringEndsWith('-sm.webp', $image->thumb_path);
        Storage::disk('public')->assertExists([$image->path, $image->thumb_path]);
        $this->assertLessThanOrEqual(1600, getimagesizefromstring(Storage::disk('public')->get($image->path))[0]);
        $this->assertLessThanOrEqual(720, getimagesizefromstring(Storage::disk('public')->get($image->thumb_path))[0]);
    }

    public function test_optimize_command_converts_old_full_size_uploads(): void
    {
        Storage::fake('public');
        $car = $this->car();
        $old = UploadedFile::fake()->image('old.jpg', 3000, 2000)->store('cars/'.$car->id, 'public');
        $image = $car->images()->create(['path' => $old, 'sort_order' => 0]);

        $this->artisan('images:optimize')->assertSuccessful();

        $image->refresh();
        $this->assertStringEndsWith('.webp', $image->path);
        $this->assertNotNull($image->thumb_path);
        Storage::disk('public')->assertMissing($old);
    }
}

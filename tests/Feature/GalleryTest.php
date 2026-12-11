<?php

namespace Tests\Feature;

use App\Livewire\Admin\Gallery;
use App\Models\GalleryItem;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class GalleryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->actingAs(User::create(['name' => 'Owner', 'email' => 'o@test.local', 'password' => 'secret-pass-1', 'role_id' => Role::owner()->id]));
    }

    private function item(array $attrs = []): GalleryItem
    {
        static $n = 0;

        return GalleryItem::create($attrs + ['type' => 'image', 'title' => 'Item '.++$n, 'path' => 'https://example.com/'.$n.'.jpg', 'sort_order' => $n]);
    }

    public function test_bulk_photo_upload_creates_optimised_webp_files_at_the_top(): void
    {
        $existing = $this->item(['sort_order' => 0]);

        Livewire::test(Gallery::class)
            ->set('photos', [UploadedFile::fake()->image('IMG_1234.jpg', 3000, 2000), UploadedFile::fake()->image('happy-customer.png', 800, 1200)])
            ->set('uploadCategory', 'Handovers')
            ->call('uploadPhotos')->assertHasNoErrors();

        $new = GalleryItem::where('type', 'image')->whereKeyNot($existing->id)->orderBy('sort_order')->get();
        $this->assertCount(2, $new);
        $this->assertNull($new[0]->title);                              // camera file name is not a title
        $this->assertSame('Happy Customer', $new[1]->title);
        $this->assertSame([2000, 1333], [$new[0]->width, $new[0]->height]); // capped at 2000px
        $this->assertTrue($new[1]->is_portrait);
        $this->assertStringEndsWith('.webp', $new[0]->path);
        Storage::disk('public')->assertExists([$new[0]->path, $new[0]->thumb_path]);
        $this->assertSame(2, $existing->fresh()->sort_order);            // pushed below the new uploads
        $this->assertSame('Handovers', $new[0]->category);
    }

    public function test_non_images_are_rejected(): void
    {
        Livewire::test(Gallery::class)->set('photos', [UploadedFile::fake()->create('notes.pdf', 100, 'application/pdf')])->assertHasErrors('photos.0');
    }

    public function test_youtube_video_link_is_parsed_and_thumbnailed(): void
    {
        Livewire::test(Gallery::class)->call('createVideo')->set('form.video_url', 'not a video')->call('save')->assertHasErrors('form.video_url');

        Livewire::test(Gallery::class)->call('createVideo')
            ->set('form.video_url', 'https://www.youtube.com/watch?v=dQw4w9WgXcQ&t=10s')->set('form.title', 'Showroom tour')
            ->call('save')->assertHasNoErrors();

        $v = GalleryItem::where('type', 'video')->first();
        $this->assertSame(['provider' => 'youtube', 'id' => 'dQw4w9WgXcQ'], $v->video);
        $this->assertSame('https://i.ytimg.com/vi/dQw4w9WgXcQ/hqdefault.jpg', $v->thumb_url);
        $this->assertStringContainsString('youtube-nocookie.com/embed/dQw4w9WgXcQ', $v->embed_url);
        $this->assertSame(['provider' => 'vimeo', 'id' => '76979871'], GalleryItem::parseVideoUrl('https://vimeo.com/76979871'));
        $this->assertSame('abcdefghijk', GalleryItem::parseVideoUrl('https://youtube.com/shorts/abcdefghijk')['id']);
    }

    public function test_uploaded_video_with_poster(): void
    {
        Livewire::test(Gallery::class)->call('createVideo')->set('videoSource', 'upload')->call('save')->assertHasErrors('videoFile');

        Livewire::test(Gallery::class)->call('createVideo')->set('videoSource', 'upload')
            ->set('videoFile', UploadedFile::fake()->create('tour.mp4', 2048, 'video/mp4'))
            ->set('poster', UploadedFile::fake()->image('cover.jpg', 1200, 800))
            ->call('save')->assertHasNoErrors();

        $v = GalleryItem::where('type', 'video')->first();
        Storage::disk('public')->assertExists([$v->path, $v->poster_path]);
        $this->assertNull($v->video_url);
        $this->assertSame($v->poster_url, $v->thumb_url);
    }

    public function test_edit_replace_and_delete_cleans_up_files(): void
    {
        Livewire::test(Gallery::class)->set('photos', [UploadedFile::fake()->image('a.jpg', 600, 400)])->call('uploadPhotos');
        $item = GalleryItem::first();
        $oldFiles = [$item->path, $item->thumb_path];

        Livewire::test(Gallery::class)->call('edit', $item->id)->set('form.title', 'Renamed')->set('form.is_featured', true)
            ->set('replacement', UploadedFile::fake()->image('b.jpg', 900, 600))->call('save')->assertHasNoErrors();
        $item->refresh();
        $this->assertSame('Renamed', $item->title);
        $this->assertTrue($item->is_featured);
        Storage::disk('public')->assertMissing($oldFiles);
        Storage::disk('public')->assertExists($item->path);

        Livewire::test(Gallery::class)->call('delete', $item->id);
        $this->assertDatabaseCount('gallery_items', 0);
        Storage::disk('public')->assertMissing([$item->path, $item->thumb_path]);
    }

    public function test_drag_reorder_and_bulk_actions(): void
    {
        [$a, $b, $c] = [$this->item(['sort_order' => 0]), $this->item(['sort_order' => 1]), $this->item(['sort_order' => 2])];

        Livewire::test(Gallery::class)->call('reorder', $c->id, 0);
        $this->assertSame([$c->id, $a->id, $b->id], GalleryItem::ordered()->pluck('id')->all());

        Livewire::test(Gallery::class)->set('selected', [(string) $a->id, (string) $b->id])->call('bulk', 'hide');
        $this->assertSame(1, GalleryItem::published()->count());

        Livewire::test(Gallery::class)->set('selected', [(string) $a->id])->call('bulk', 'delete');
        $this->assertDatabaseMissing('gallery_items', ['id' => $a->id]);
    }

    public function test_public_page_shows_only_published_items_and_is_in_the_menu(): void
    {
        $this->item(['title' => 'Visible photo', 'category' => 'Showroom']);
        $this->item(['title' => 'Secret photo', 'is_published' => false]);
        auth()->logout();

        $this->get(route('gallery'))->assertOk()->assertSee('Visible photo')->assertDontSee('Secret photo')->assertSee('Showroom');
        $this->get(route('about'))->assertSee(route('gallery'));
        $this->get(route('sitemap'))->assertSee(route('gallery'));

        GalleryItem::query()->delete();
        $this->get(route('gallery'))->assertOk()->assertSee('Gallery coming soon');
    }

    public function test_gallery_admin_requires_permission(): void
    {
        $readOnly = User::create(['name' => 'R', 'email' => 'r@test.local', 'password' => 'secret-pass-1', 'role_id' => Role::where('slug', 'read-only')->value('id')]);
        $this->actingAs($readOnly)->get(route('admin.gallery'))->assertForbidden();
        $item = $this->item();
        Livewire::test(Gallery::class)->call('delete', $item->id)->assertForbidden();
        $this->assertDatabaseHas('gallery_items', ['id' => $item->id]);

        $sales = User::create(['name' => 'S', 'email' => 's@test.local', 'password' => 'secret-pass-1', 'role_id' => Role::where('slug', 'sales')->value('id')]);
        $this->actingAs($sales)->get(route('admin.gallery'))->assertOk();
    }
}

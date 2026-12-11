<?php

namespace App\Livewire\Admin;

use App\Models\Car;
use App\Models\GalleryItem;
use App\Support\ImageProcessor;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('components.layouts.admin')]
#[Title('Gallery')]
class Gallery extends Component
{
    use WithFileUploads;

    public const MAX_IMAGE_KB = 15360;   // 15MB phone photos
    public const MAX_VIDEO_KB = 102400;  // 100MB

    #[Url(except: '')] public string $type = '';
    #[Url(except: '')] public string $category = '';
    #[Url(except: '')] public string $status = '';
    #[Url(except: '')] public string $search = '';

    /** Bulk photo upload */
    public array $photos = [];
    public string $uploadCategory = '';
    public bool $uploadPublish = true;

    /** Add / edit modal */
    public bool $showForm = false;
    public ?int $editingId = null;
    public array $form = [];
    public string $videoSource = 'link'; // link | upload
    public $videoFile = null;
    public $poster = null;
    public $replacement = null;          // replace an existing photo

    /** Bulk selection */
    public array $selected = [];

    private function blank(string $type = 'image'): array
    {
        return ['type' => $type, 'title' => '', 'caption' => '', 'category' => $this->category, 'video_url' => '', 'car_id' => '', 'is_published' => true, 'is_featured' => false];
    }

    /* -------------------------------------------------------- bulk photos */

    public function updatedPhotos(): void
    {
        $this->validate(['photos' => 'array|max:30', 'photos.*' => 'image|mimes:jpg,jpeg,png,webp|max:'.self::MAX_IMAGE_KB],
            ['photos.max' => 'Upload up to 30 photos at a time.', 'photos.*.max' => 'Each photo must be under 15MB.']);
    }

    public function removePhoto(int $i): void
    {
        array_splice($this->photos, $i, 1);
    }

    public function uploadPhotos(): void
    {
        $this->updatedPhotos();
        $this->validate(['photos' => 'required|array|min:1', 'uploadCategory' => 'nullable|string|max:60']);

        $files = array_values($this->photos);
        $stored = [];
        try {
            foreach ($files as $file) {
                $stored[] = ImageProcessor::store($file, 'gallery');
            }
        } catch (\Throwable $e) {
            Storage::disk('public')->delete(collect($stored)->flatMap(fn ($s) => [$s['path'], $s['thumb_path']])->all());
            report($e);
            throw ValidationException::withMessages(['photos' => 'One of the photos could not be processed. Try JPG or PNG.']);
        }

        DB::transaction(function () use ($stored, $files) {
            GalleryItem::query()->increment('sort_order', count($stored));
            foreach ($stored as $i => $img) {
                GalleryItem::create($img + [
                    'type' => 'image',
                    'title' => $this->titleFromFilename($files[$i]->getClientOriginalName()),
                    'category' => trim($this->uploadCategory) ?: null,
                    'is_published' => $this->uploadPublish,
                    'sort_order' => $i,
                    'created_by' => Auth::id(),
                ]);
            }
        });

        $count = count($stored);
        $this->reset('photos');
        $this->dispatch('toast', message: $count.' '.str('photo')->plural($count).' added'.($this->uploadPublish ? ' and live on the gallery.' : ' as hidden.'));
    }

    private function titleFromFilename(string $name): ?string
    {
        $base = trim(preg_replace('/[_\-]+/', ' ', pathinfo($name, PATHINFO_FILENAME)));

        // Camera / phone file names (IMG_1234, DSC01234, 20241130_101112, PXL_…) are not useful titles.
        return preg_match('/^(img|dsc|pxl|dcim|photo|image|screenshot)?\s*[\d\s]+$/i', $base) || preg_match('/^(img|dsc|pxl)\s/i', $base) ? null : str($base)->limit(150, '')->title()->toString();
    }

    /* ----------------------------------------------------- add / edit form */

    public function createVideo(): void
    {
        $this->resetForm();
        $this->form = $this->blank('video');
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $item = GalleryItem::findOrFail($id);
        $this->resetForm();
        $this->editingId = $id;
        $this->form = [
            'type' => $item->type, 'title' => (string) $item->title, 'caption' => (string) $item->caption, 'category' => (string) $item->category,
            'video_url' => (string) $item->video_url, 'car_id' => (string) $item->car_id, 'is_published' => $item->is_published, 'is_featured' => $item->is_featured,
        ];
        $this->videoSource = $item->type === 'video' && ! $item->video_url ? 'upload' : 'link';
        $this->showForm = true;
    }

    private function resetForm(): void
    {
        $this->resetValidation();
        $this->reset('editingId', 'videoFile', 'poster', 'replacement');
        $this->videoSource = 'link';
    }

    public function save(): void
    {
        $item = $this->editingId ? GalleryItem::findOrFail($this->editingId) : null;
        $isVideo = ($item?->type ?? $this->form['type']) === 'video';
        $needsFile = $isVideo && $this->videoSource === 'upload' && ! ($item && ! $item->video_url && $item->path);

        $data = $this->validate([
            'form.title' => 'nullable|string|max:150',
            'form.caption' => 'nullable|string|max:500',
            'form.category' => 'nullable|string|max:60',
            'form.car_id' => ['nullable', Rule::exists('cars', 'id')],
            'form.is_published' => 'boolean',
            'form.is_featured' => 'boolean',
            'form.video_url' => [Rule::requiredIf($isVideo && $this->videoSource === 'link'), 'nullable', 'url', 'max:255',
                function ($attr, $value, $fail) use ($isVideo) {
                    if ($isVideo && $this->videoSource === 'link' && $value && ! GalleryItem::parseVideoUrl($value)) {
                        $fail('Paste a YouTube or Vimeo link (e.g. https://youtu.be/…).');
                    }
                }],
            'videoFile' => [Rule::requiredIf($needsFile), 'nullable', 'file', 'mimetypes:video/mp4,video/webm,video/quicktime', 'max:'.self::MAX_VIDEO_KB],
            'poster' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:'.self::MAX_IMAGE_KB,
            'replacement' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:'.self::MAX_IMAGE_KB,
        ], [
            'videoFile.required' => 'Choose a video file to upload.',
            'videoFile.max' => 'Videos must be under 100MB — for longer videos upload to YouTube and paste the link.',
            'form.video_url.required' => 'Paste the YouTube or Vimeo link.',
        ], ['form.car_id' => 'car'])['form'];

        $attrs = collect($data)->only(['title', 'caption', 'category', 'car_id', 'is_published', 'is_featured'])
            ->map(fn ($v) => is_string($v) ? (trim($v) === '' ? null : trim($v)) : $v)->all();
        $old = [];

        if ($isVideo) {
            if ($this->videoSource === 'link') {
                $attrs['video_url'] = trim($data['video_url']);
                $old[] = $item?->video_url ? null : $item?->path;       // switching from upload to link
                $attrs['path'] = null;
            } elseif ($this->videoFile) {
                $old[] = $item?->path;
                $attrs['path'] = $this->videoFile->store('gallery/videos/'.now()->format('Y/m'), 'public');
                $attrs['video_url'] = null;
            }
            if ($this->poster) {
                $old[] = $item?->poster_path;
                $attrs['poster_path'] = ImageProcessor::store($this->poster, 'gallery/posters', 1600)['path'];
            }
        } elseif ($this->replacement) {
            $old = [$item?->path, $item?->thumb_path];
            $attrs += ImageProcessor::store($this->replacement, 'gallery');
        }

        DB::transaction(function () use ($item, $attrs, $isVideo) {
            if ($item) {
                $item->update($attrs);
            } else {
                GalleryItem::query()->increment('sort_order');
                GalleryItem::create($attrs + ['type' => $isVideo ? 'video' : 'image', 'sort_order' => 0, 'created_by' => Auth::id()]);
            }
        });

        $old = array_filter($old, fn ($p) => $p && ! str_starts_with($p, 'http'));
        if ($old) {
            Storage::disk('public')->delete(array_values($old));
        }

        $this->showForm = false;
        $this->dispatch('toast', message: $item ? 'Gallery item updated.' : 'Video added to the gallery.');
    }

    /* ---------------------------------------------------- row / bulk actions */

    public function togglePublished(int $id): void
    {
        $item = GalleryItem::findOrFail($id);
        $item->update(['is_published' => ! $item->is_published]);
    }

    public function toggleFeatured(int $id): void
    {
        $item = GalleryItem::findOrFail($id);
        $item->update(['is_featured' => ! $item->is_featured]);
    }

    public function delete(int $id): void
    {
        GalleryItem::findOrFail($id)->delete(); // model event removes the files
        $this->selected = array_values(array_diff($this->selected, [(string) $id, $id]));
        $this->dispatch('toast', message: 'Deleted from the gallery.');
    }

    public function bulk(string $action): void
    {
        $ids = array_map('intval', $this->selected);
        abort_unless(in_array($action, ['publish', 'hide', 'delete'], true), 400);
        if (! $ids) {
            return;
        }
        $items = GalleryItem::whereKey($ids)->get();
        match ($action) {
            'publish' => GalleryItem::whereKey($ids)->update(['is_published' => true]),
            'hide' => GalleryItem::whereKey($ids)->update(['is_published' => false]),
            'delete' => $items->each->delete(),
        };
        $this->selected = [];
        $this->dispatch('toast', message: $items->count().' '.str('item')->plural($items->count()).' '.['publish' => 'published', 'hide' => 'hidden', 'delete' => 'deleted'][$action].'.');
    }

    /** Drag-and-drop (wire:sort): move $id to $position within the list currently shown. */
    public function reorder(int|string $id, int $position): void
    {
        $id = (int) $id;
        $all = GalleryItem::query()->ordered()->pluck('id')->all();
        $shown = $this->query()->ordered()->pluck('id')->all();
        if (! in_array($id, $shown, true)) {
            return;
        }

        $moved = array_values(array_diff($shown, [$id]));
        array_splice($moved, max(0, min($position, count($moved))), 0, [$id]);

        // Put the re-ordered subset back into the same slots of the full list, leaving hidden-by-filter items in place.
        $slots = array_keys(array_intersect($all, $shown));
        foreach ($slots as $k => $slot) {
            $all[$slot] = $moved[$k];
        }

        DB::transaction(function () use ($all) {
            foreach ($all as $pos => $itemId) {
                GalleryItem::whereKey($itemId)->where('sort_order', '!=', $pos)->update(['sort_order' => $pos]);
            }
        });
    }

    /* ---------------------------------------------------------------- data */

    private function query()
    {
        $term = trim($this->search);

        return GalleryItem::query()
            ->when(array_key_exists($this->type, GalleryItem::TYPES), fn ($q) => $q->where('type', $this->type))
            ->when($this->category !== '', fn ($q) => $this->category === '_none' ? $q->whereNull('category') : $q->where('category', $this->category))
            ->when($this->status === 'published', fn ($q) => $q->where('is_published', true))
            ->when($this->status === 'hidden', fn ($q) => $q->where('is_published', false))
            ->when($this->status === 'featured', fn ($q) => $q->where('is_featured', true))
            ->when($term !== '', fn ($q) => $q->where(fn ($w) => $w->where('title', 'like', "%{$term}%")->orWhere('caption', 'like', "%{$term}%")));
    }

    public function render()
    {
        $all = GalleryItem::query();

        return view('livewire.admin.gallery', [
            'items' => $this->query()->with('car')->ordered()->get(),
            'categories' => GalleryItem::whereNotNull('category')->distinct()->orderBy('category')->pluck('category'),
            'stats' => [
                'images' => (clone $all)->where('type', 'image')->count(),
                'videos' => (clone $all)->where('type', 'video')->count(),
                'hidden' => (clone $all)->where('is_published', false)->count(),
                'featured' => (clone $all)->where('is_featured', true)->count(),
            ],
            'cars' => Car::orderByRaw("CASE status WHEN 'available' THEN 0 WHEN 'reserved' THEN 1 WHEN 'sold' THEN 2 ELSE 3 END")->latest()->limit(200)->get(['id', 'year', 'make', 'model', 'registration', 'status']),
            'filtered' => $this->type !== '' || $this->category !== '' || $this->status !== '' || trim($this->search) !== '',
        ]);
    }
}

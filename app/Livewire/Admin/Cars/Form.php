<?php

namespace App\Livewire\Admin\Cars;

use App\Models\Car;
use App\Models\CarImage;
use App\Support\ImageProcessor;
use App\Support\UkFormat;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('components.layouts.admin')]
class Form extends Component
{
    use WithFileUploads;

    public ?Car $car = null;

    public array $form = [];

    public array $features = [];

    public array $uploads = [];

    public function mount(?Car $car = null): void
    {
        $this->car = $car?->exists ? $car->load('images') : null;
        $defaults = [
            'make' => '', 'model' => '', 'variant' => '', 'year' => date('Y') - 5, 'price' => '', 'mileage' => '',
            'fuel_type' => 'Petrol', 'transmission' => 'Manual', 'body_type' => 'Hatchback', 'colour' => '',
            'engine_size' => '', 'doors' => 5, 'seats' => 5, 'registration' => '', 'vin' => '',
            'owners' => '', 'keys' => 2, 'logbook' => true, 'service_history' => 'Full', 'mot_expiry' => '',
            'ulez_compliant' => true, 'imported' => false, 'write_off_category' => '', 'hpi_clear' => true,
            'insurance_group' => '', 'road_tax' => '', 'mpg' => '', 'co2' => '',
            'description' => '', 'inspection_notes' => '', 'warranty_info' => '', 'video_url' => '',
            'status' => 'available', 'is_featured' => false,
        ];
        if ($this->car) {
            foreach ($defaults as $k => $v) {
                $val = $this->car->{$k};
                $defaults[$k] = $val instanceof \DateTimeInterface ? $val->format('Y-m-d') : ($val ?? (is_bool($v) ? false : ''));
            }
            $this->features = $this->car->features ?? [];
        }
        $this->form = $defaults;
    }

    protected function rules(): array
    {
        return [
            'form.make' => 'required|string|max:60',
            'form.model' => 'required|string|max:80',
            'form.variant' => 'nullable|string|max:120',
            'form.year' => 'required|integer|min:1980|max:'.(date('Y') + 1),
            'form.price' => 'required|integer|min:0|max:1000000',
            'form.mileage' => 'required|integer|min:0|max:1000000',
            'form.fuel_type' => ['required', Rule::in(Car::FUELS)],
            'form.transmission' => ['required', Rule::in(Car::TRANSMISSIONS)],
            'form.body_type' => ['nullable', Rule::in(Car::BODY_TYPES)],
            'form.colour' => 'nullable|string|max:40',
            'form.engine_size' => 'nullable|numeric|min:0|max:10',
            'form.doors' => 'nullable|integer|min:1|max:7',
            'form.seats' => 'nullable|integer|min:1|max:9',
            'form.registration' => 'nullable|string|max:12',
            'form.vin' => ['nullable', 'string', 'size:17', 'regex:/^[A-HJ-NPR-Z0-9]{17}$/i'],
            'form.owners' => 'nullable|integer|min:0|max:20',
            'form.keys' => 'nullable|integer|min:0|max:5',
            'form.logbook' => 'boolean',
            'form.service_history' => ['nullable', Rule::in(Car::SERVICE_HISTORY)],
            'form.mot_expiry' => 'nullable|date',
            'form.ulez_compliant' => 'boolean',
            'form.imported' => 'boolean',
            'form.write_off_category' => ['nullable', Rule::in(['', 'A', 'B', 'S', 'N', 'C', 'D'])],
            'form.hpi_clear' => 'boolean',
            'form.insurance_group' => 'nullable|integer|min:1|max:50',
            'form.road_tax' => 'nullable|integer|min:0|max:5000',
            'form.mpg' => 'nullable|numeric|min:0|max:999',
            'form.co2' => 'nullable|integer|min:0|max:999',
            'form.description' => 'nullable|string|max:10000',
            'form.inspection_notes' => 'nullable|string|max:5000',
            'form.warranty_info' => 'nullable|string|max:2000',
            'form.video_url' => 'nullable|url|max:255',
            'form.status' => ['required', Rule::in(array_keys(Car::STATUSES))],
            'form.is_featured' => 'boolean',
            'features' => 'array',
            'features.*' => Rule::in(collect(Car::FEATURES)->flatten()->all()),
            'uploads.*' => 'image|max:10240',
        ];
    }

    protected function validationAttributes(): array
    {
        return collect($this->form)->keys()->mapWithKeys(fn ($k) => ["form.$k" => str_replace('_', ' ', $k)])->all();
    }

    public function updatedUploads(): void
    {
        $this->validateOnly('uploads.*');
    }

    public function removeUpload(int $i): void
    {
        array_splice($this->uploads, $i, 1);
    }

    public function deleteImage(int $id): void
    {
        CarImage::where('car_id', $this->car?->id)->findOrFail($id)->delete();
        $this->car->load('images');
    }

    public function moveImage(int $id, int $dir): void
    {
        $images = $this->car->images->values();
        $idx = $images->search(fn ($img) => $img->id === $id);
        $swap = $idx + $dir;
        if ($idx === false || $swap < 0 || $swap >= $images->count()) {
            return;
        }
        $ordered = $images->all();
        [$ordered[$idx], $ordered[$swap]] = [$ordered[$swap], $ordered[$idx]];
        foreach ($ordered as $pos => $img) {
            $img->update(['sort_order' => $pos]);
        }
        $this->car->load('images');
    }

    public function save()
    {
        $this->validate();

        $data = collect($this->form)->map(fn ($v) => $v === '' ? null : $v)->all();
        $data['registration'] = $data['registration'] ? UkFormat::registration($data['registration']) : null;
        $data['vin'] = $data['vin'] ? strtoupper($data['vin']) : null;
        $data['features'] = array_values($this->features);
        foreach (['logbook', 'ulez_compliant', 'imported', 'hpi_clear', 'is_featured'] as $b) {
            $data[$b] = (bool) $data[$b];
        }

        $creating = ! $this->car;
        $car = $this->car ?? new Car;
        $car->fill($data)->save();

        $start = (int) $car->images()->max('sort_order') + ($car->images()->exists() ? 1 : 0);
        foreach ($this->uploads as $i => $file) {
            // Phone photos can be 5–10MB: store a 1600px WebP + 720px thumbnail instead.
            $img = ImageProcessor::store($file, 'cars/'.$car->id, 1600, 720);
            $car->images()->create(['path' => $img['path'], 'thumb_path' => $img['thumb_path'], 'sort_order' => $start + $i]);
        }

        session()->flash('toast', ['message' => $creating ? 'Car added to stock.' : 'Changes saved.', 'type' => 'success']);

        return $this->redirectRoute('admin.cars.edit', $car, navigate: true);
    }

    public function render()
    {
        return view('livewire.admin.cars.form')->title($this->car ? 'Edit '.$this->car->full_title : 'Add a car');
    }
}

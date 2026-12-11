<?php

namespace App\Livewire\Admin\Sales;

use App\Models\Sale;
use App\Services\Reports;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.admin')]
#[Title('Sales')]
class Index extends Component
{
    use WithPagination;

    #[Url(except: '')] public string $search = '';
    #[Url(except: '')] public string $status = '';
    #[Url(except: '')] public string $payment = '';
    #[Url(except: 'all')] public string $period = 'all';

    public function updated(): void
    {
        $this->resetPage();
    }

    /** @return array<string,string> */
    public function filters(): array
    {
        return ['period' => Reports::period($this->period), 'status' => $this->status, 'payment' => $this->payment, 'search' => $this->search];
    }

    public function render()
    {
        $sales = Reports::salesQuery($this->filters())->with(['car.primaryImage', 'items', 'payments', 'financeProvider'])
            ->orderByDesc('sale_date')->orderByDesc('id')->paginate(15);

        $booked = Sale::booked()->with('items', 'payments')->get();
        $value = $booked->sum('total');

        return view('livewire.admin.sales.index', [
            'sales' => $sales,
            'exportUrl' => route('admin.sales.export', array_filter($this->filters(), fn ($v) => $v !== '' && $v !== 'all')),
            'stats' => [
                'count' => $booked->count(),
                'value' => $value,
                'average' => $booked->count() ? $value / $booked->count() : 0,
                'outstanding' => $booked->sum('balance_due'),
                'outstanding_count' => $booked->filter(fn ($s) => $s->balance_due > 0)->count(),
                'month' => $booked->filter(fn ($s) => $s->sale_date->isCurrentMonth())->count(),
            ],
            'counts' => Sale::selectRaw('status, count(*) c')->groupBy('status')->pluck('c', 'status'),
        ]);
    }
}

<?php

namespace App\Livewire\Admin;

use App\Services\BusinessIntelligence as BI;
use App\Support\DateRange;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('components.layouts.admin')]
#[Title('Business intelligence')]
class BusinessIntelligence extends Component
{
    #[Url(except: 'this_month')] public string $period = 'this_month';

    public function updatedPeriod(): void
    {
        if (! array_key_exists($this->period, DateRange::PRESETS)) {
            $this->period = 'this_month';
        }
    }

    public function render()
    {
        $bi = BI::for($this->period);
        $sales = $bi->sales();
        $purchasing = $bi->purchasing();
        $stock = $bi->stock();
        $trend = $bi->monthlyTrend();

        return view('livewire.admin.business-intelligence', [
            'range' => $bi->range(),
            'requests' => $bi->vehicleRequests(),
            'sales' => $sales,
            'purchasing' => $purchasing,
            'net' => $bi->netProfit($sales, $purchasing),
            'stock' => $stock,
            'leads' => $bi->leads(),
            'demand' => $bi->demandVsSupply($stock['by_make']->all()),
            'trend' => $trend,
            'trendMax' => max(1, $trend->max('revenue')),
        ]);
    }
}

<?php

namespace App\Support;

use Illuminate\Support\Carbon;

/** Named reporting periods shared by the dashboard and Business Intelligence. */
class DateRange
{
    public const PRESETS = [
        'this_month' => 'This month',
        'last_month' => 'Last month',
        'last_30' => 'Last 30 days',
        'last_90' => 'Last 90 days',
        'this_quarter' => 'This quarter',
        'this_year' => 'This year',
        'last_year' => 'Last year',
        'all' => 'All time',
    ];

    public function __construct(public Carbon $from, public Carbon $to, public string $label) {}

    public static function preset(string $key): self
    {
        $now = now();

        return match ($key) {
            'last_month' => new self($now->copy()->subMonthNoOverflow()->startOfMonth(), $now->copy()->subMonthNoOverflow()->endOfMonth(), self::PRESETS[$key]),
            'last_30' => new self($now->copy()->subDays(29)->startOfDay(), $now->copy()->endOfDay(), self::PRESETS[$key]),
            'last_90' => new self($now->copy()->subDays(89)->startOfDay(), $now->copy()->endOfDay(), self::PRESETS[$key]),
            'this_quarter' => new self($now->copy()->startOfQuarter(), $now->copy()->endOfQuarter(), self::PRESETS[$key]),
            'this_year' => new self($now->copy()->startOfYear(), $now->copy()->endOfYear(), self::PRESETS[$key]),
            'last_year' => new self($now->copy()->subYear()->startOfYear(), $now->copy()->subYear()->endOfYear(), self::PRESETS[$key]),
            'all' => new self(Carbon::create(2000), $now->copy()->endOfDay(), self::PRESETS[$key]),
            default => new self($now->copy()->startOfMonth(), $now->copy()->endOfMonth(), self::PRESETS['this_month']),
        };
    }

    /** The same-length period immediately before this one (for % change). */
    public function previous(): self
    {
        $days = $this->from->diffInDays($this->to) + 1;

        return new self($this->from->copy()->subDays((int) ceil($days)), $this->from->copy()->subSecond(), 'Previous period');
    }

    public function dates(): array
    {
        return [$this->from->toDateString(), $this->to->toDateString()];
    }

    public function timestamps(): array
    {
        return [$this->from, $this->to];
    }
}

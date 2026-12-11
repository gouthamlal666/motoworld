<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Issues sequential, gap-free document numbers per document type and year.
 *
 * Row-locks the counter so two admins saving at the same moment can never
 * receive the same invoice number (an HMRC requirement for sales invoices).
 * Call inside the same transaction that persists the document.
 */
class DocumentNumber
{
    public const FORMATS = [
        'sale' => ['prefix' => 'MWC', 'pad' => 3],         // MWC26033
        'purchase' => ['prefix' => 'MWP', 'pad' => 3],     // MWP26001
        'vehicle_request' => ['prefix' => 'VR-', 'pad' => 4], // VR-260013
    ];

    public static function next(string $key, ?int $year = null): string
    {
        $format = self::FORMATS[$key] ?? throw new \InvalidArgumentException("Unknown document sequence [{$key}].");
        $year ??= (int) now()->format('Y');

        $value = DB::transaction(function () use ($key, $year) {
            DB::table('sequences')->insertOrIgnore(['key' => $key, 'year' => $year, 'value' => 0]);
            $row = DB::table('sequences')->where(['key' => $key, 'year' => $year])->lockForUpdate()->first();
            DB::table('sequences')->where('id', $row->id)->update(['value' => $row->value + 1]);

            return $row->value + 1;
        });

        return $format['prefix'].substr((string) $year, -2).str_pad((string) $value, $format['pad'], '0', STR_PAD_LEFT);
    }
}

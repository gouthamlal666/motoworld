{{-- Printable wrapper for invoices (admin and signed customer links). --}}
<!DOCTYPE html>
<html lang="en-GB">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $title }} · {{ config('motoworld.company_name') }}</title>
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=montserrat:400,600,700,800&display=swap" rel="stylesheet">
    <style>
        body { margin: 0; background: #f3f3f3; font-family: Montserrat, 'Segoe UI', Helvetica, Arial, sans-serif; color: #262626; }
        .sheet { max-width: 820px; margin: 24px auto; background: #fff; border-radius: 16px; padding: 28px; box-shadow: 0 12px 32px -12px rgb(0 0 0 / .18); }
        .bar { max-width: 820px; margin: 24px auto 0; display: flex; gap: 8px; justify-content: flex-end; padding: 0 16px; }
        .bar a, .bar button { font: 600 13px Montserrat, sans-serif; padding: 10px 16px; border-radius: 10px; border: 1px solid #d4d4d4; background: #fff; color: #262626; cursor: pointer; text-decoration: none; }
        .bar button { background: #b32927; color: #fff; border-color: #951f1d; }
        .head { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
        @media print {
            body { background: #fff; }
            .bar { display: none; }
            .sheet { box-shadow: none; margin: 0; padding: 0; max-width: none; border-radius: 0; }
            @page { margin: 14mm; }
        }
        @media (max-width: 640px) { .sheet { margin: 12px; padding: 16px; } }
    </style>
</head>
<body>
    <div class="bar">
        @isset($back)<a href="{{ $back }}">← Back</a>@endisset
        <button type="button" onclick="window.print()">Print / save as PDF</button>
    </div>
    <div class="sheet">
        <div class="head"><img src="/images/logo.png" alt="{{ config('motoworld.company_name') }}" style="height:64px"></div>
        @include($document, $data)
    </div>
</body>
</html>

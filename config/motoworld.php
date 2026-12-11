<?php

return [
    'company_name' => env('MOTOWORLD_COMPANY_NAME', 'Motoworld'),
    // Full postal address printed on invoices (falls back to `location`).
    'address' => env('MOTOWORLD_ADDRESS', ''),
    // Where new-lead alerts are sent (defaults to the public email below).
    'notify_email' => env('MOTOWORLD_NOTIFY_EMAIL'),
    'phone_display' => '07776 644758',
    'phone_e164' => '+447776644758',
    // Floating WhatsApp chat button (international format, digits only). Leave empty to hide it.
    'whatsapp' => env('MOTOWORLD_WHATSAPP', '447776644758'),
    'email' => 'motoworld4you@gmail.com',
    'vat_number' => '504788179',
    'location' => 'Chelmsford, Essex',
    'opening_hours' => [
        'Mon – Fri' => '9:00 – 18:00',
        'Saturday' => '9:00 – 17:00',
        'Sunday' => 'By appointment',
    ],
    // Leave a social URL empty to hide its icon (avoids generic links).
    'social' => [
        'instagram' => 'https://www.instagram.com/moto.world_official/',
        'youtube' => 'https://www.youtube.com/@vibesofuklife',
        'facebook' => env('MOTOWORLD_FACEBOOK_URL', ''),
    ],
    // Link to your Google Business "write a review" page (leave empty to hide the button).
    'google_review_url' => env('MOTOWORLD_GOOGLE_REVIEW_URL', ''),
    // Google Map on the homepage and contact page. Set MOTOWORLD_MAP_QUERY to your exact
    // Google Business name + postcode (e.g. "Motoworld, CM1 1AA") for a precise pin.
    // Falls back to the postal address above, then to "company, location".
    'map_query' => env('MOTOWORLD_MAP_QUERY'),
    // Showroom address shown in the "Find us" card (as listed on Google). Separate from
    // the invoice `address` above so changing one doesn't affect the other.
    'showroom_address' => env('MOTOWORLD_SHOWROOM_ADDRESS', 'F1a Yard, Roselawn Farm, Saxon Way, Broomfield, Chelmsford CM1 7AG'),
    'terms_version' => '2026-11',
    'warranty_provider' => 'Warrantywise',
    'warranty_days' => 90,

    /*
    | Invoicing
    | Used cars are sold under the VAT margin scheme, so sales invoices must not
    | show VAT separately and must carry the margin-scheme wording below.
    | Bank details are printed on sales invoices only when set in .env.
    */
    'invoicing' => [
        'vat_margin_scheme' => true,
        'margin_scheme_notice' => 'Second-hand goods – margin scheme. VAT is not shown separately and cannot be reclaimed.',
        'payment_terms' => 'Full payment is required before the vehicle is released.',
        'bank_name' => env('MOTOWORLD_BANK_NAME', ''),
        'bank_account_name' => env('MOTOWORLD_BANK_ACCOUNT_NAME', ''),
        'bank_sort_code' => env('MOTOWORLD_BANK_SORT_CODE', ''),
        'bank_account_number' => env('MOTOWORLD_BANK_ACCOUNT_NUMBER', ''),
    ],

    'seller' => [
        'offer_valid_days' => 7,
        // How soon we promise to pay a private seller after collection.
        'payment_promise' => 'Payment is made by bank transfer on collection of the vehicle, once the V5C logbook and keys have been handed over.',
    ],
];

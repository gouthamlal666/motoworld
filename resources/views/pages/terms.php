<?php
$c = config('motoworld');

return ['title' => 'Terms & Conditions', 'updated' => 'November 2026 (v'.$c['terms_version'].')', 'body' => <<<HTML
<p>These terms apply to your use of this website and to information you submit through it, including vehicle details submitted via our Sell Your Car service.</p>
<h2>Vehicle listings</h2>
<p>We take care to describe our vehicles accurately, but specifications and features should be confirmed before purchase. Prices include VAT where applicable and may change without notice. A vehicle is not reserved until a deposit has been agreed.</p>
<h2>Sell your car</h2>
<ul><li>You confirm you are the registered keeper or are authorised to sell the vehicle.</li><li>Any offer we make is subject to inspection and to the vehicle matching the details you provided.</li><li>You must tell us about any outstanding finance. We may settle finance directly with the lender as part of the purchase.</li><li>Submitting your details does not oblige you to sell, or us to buy.</li></ul>
<h2>Warranty</h2>
<p>Vehicles sold come with a {$c['warranty_days']}-day {$c['warranty_provider']} warranty, subject to the provider’s terms. Your statutory rights under the Consumer Rights Act 2015 are not affected.</p>
<h2>Finance</h2>
<p>Finance is subject to status and affordability. Full details of any finance arrangement, including the lender, will be provided before you commit.</p>
<h2>Contact</h2>
<p>Questions about these terms? Email <a class="text-brand-600 underline" href="mailto:{$c['email']}">{$c['email']}</a>. VAT No. {$c['vat_number']}.</p>
HTML];

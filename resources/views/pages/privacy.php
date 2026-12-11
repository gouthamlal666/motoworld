<?php
$c = config('motoworld');

return ['title' => 'Privacy Policy', 'updated' => 'November 2026', 'body' => <<<HTML
<p>Motoworld ("we", "us") respects your privacy. This policy explains what personal data we collect through this website and how we use it, in line with UK GDPR and the Data Protection Act 2018.</p>
<h2>What we collect</h2>
<ul><li>Contact details you give us in an enquiry, contact or sell-your-car form (name, email, phone, address).</li><li>Vehicle details and photos you submit when selling a car to us.</li><li>Your preferences, such as the best time to call and whether you’re interested in finance.</li></ul>
<h2>How we use it</h2>
<p>We use your data only to respond to your enquiry, arrange viewings, delivery or finance quotes, and make offers on vehicles you want to sell. Our lawful basis is your request (pre-contract steps) and our legitimate interest in running the business.</p>
<h2>Sharing</h2>
<p>If you ask about finance, we may share your details with our finance partners with your consent. We never sell your data.</p>
<h2>How long we keep it</h2>
<p>Enquiries are kept for up to 24 months unless you become a customer, in which case records are kept as required by law.</p>
<h2>Your rights</h2>
<p>You can ask to access, correct or delete your data at any time by emailing <a class="text-brand-600 underline" href="mailto:{$c['email']}">{$c['email']}</a>. You can also complain to the Information Commissioner’s Office (ico.org.uk).</p>
<h2>Cookies</h2>
<p>We use only essential cookies needed to keep the website secure and working (session and security tokens). We don’t use advertising or tracking cookies.</p>
HTML];

<?php
// Copy to hosting.php in king-shop, outside public_html. Keep permissions private.
return [
    'KK_MODE' => 'demo', // Keep demo for local use. See README before switching to live.
    'KK_URL' => 'https://kingkelewele.store',
    'KK_MAIL_ENABLED' => '0', // Set to 1 after configuring PHP mail on the host.
    'PAYSTACK_SECRET' => '', // Server secret for the selected mode.
    'PAYSTACK_WEBHOOK_SECRET' => '', // Optional whsec_ signing secret from Paystack.
    'KK_SMS_ENABLED' => '0',
    'TWILIO_ACCOUNT_SID' => '',
    'TWILIO_AUTH_TOKEN' => '',
    'TWILIO_FROM' => '',
];

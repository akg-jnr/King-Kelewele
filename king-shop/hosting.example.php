<?php
// Copy to hosting.php in king-shop, outside public_html. Keep permissions private.
return [
    'KK_MODE' => 'demo', // demo simulates payments. Will change to 'test' or 'live' after configuration Paystack and Twilio.
    'KK_URL' => 'https://kingkelewele.store',
    'KK_MAIL_ENABLED' => '0', // Set to 1 after configuring PHP mail on the host.
    'PAYSTACK_SECRET' => '',
    'KK_SMS_ENABLED' => '0',
    'TWILIO_ACCOUNT_SID' => '',
    'TWILIO_AUTH_TOKEN' => '',
    'TWILIO_FROM' => '',
];

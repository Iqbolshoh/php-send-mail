<?php

// Copy this file to config.local.php and fill in your own values.
// Environment variables with the same names take priority over this file.

return [
    'MAIL_DRIVER' => 'smtp', // or "log" to write e-mails to storage/mail.log instead of sending them

    'SMTP_HOST' => 'mail.example.com',
    'SMTP_USER' => 'info@example.com',
    'SMTP_PASS' => 'change-me',
    'SMTP_PORT' => 465,

    'MAIL_FROM' => 'info@example.com',
    'MAIL_NAME' => 'Your Name',

    'MAIL_RATE_LIMIT' => 5,
    'MAIL_RATE_WINDOW' => 3600,
];

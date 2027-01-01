<?php

/**
 * Application settings.
 *
 * Every value is read from an environment variable first. To keep the settings
 * in a file instead, copy config.local.example.php to config.local.php (it is
 * git-ignored) and fill it in.
 */

$local = is_file(__DIR__ . '/config.local.php') ? require __DIR__ . '/config.local.php' : [];

$setting = static function (string $key, $default = '') use ($local) {
    $value = getenv($key);
    if ($value !== false && $value !== '') {
        return $value;
    }

    return $local[$key] ?? $default;
};

return [
    // "smtp" sends real e-mails, "log" only writes them to storage/mail.log (for local testing).
    'driver' => strtolower((string) $setting('MAIL_DRIVER', 'smtp')),

    // SMTP server
    'smtp_host' => (string) $setting('SMTP_HOST', 'mail.example.com'),
    'smtp_user' => (string) $setting('SMTP_USER', ''),
    'smtp_pass' => (string) $setting('SMTP_PASS', ''),
    'smtp_port' => (int) $setting('SMTP_PORT', 465), // 465 = implicit TLS (SMTPS), 587 = STARTTLS

    // Sender shown in the e-mail
    'from_address' => (string) $setting('MAIL_FROM', 'no-reply@example.com'),
    'from_name' => (string) $setting('MAIL_NAME', 'PHP Send Mail'),

    // Abuse protection: at most this many e-mails per IP address per window (seconds)
    'rate_limit' => (int) $setting('MAIL_RATE_LIMIT', 5),
    'rate_window' => (int) $setting('MAIL_RATE_WINDOW', 3600),
];

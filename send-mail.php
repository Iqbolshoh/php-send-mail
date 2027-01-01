<?php

declare(strict_types=1);

session_start();
require __DIR__ . '/vendor/autoload.php';

use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\PHPMailer;

const MAX_EMAIL_LENGTH = 100;
const MAX_SUBJECT_LENGTH = 100;
const MAX_MESSAGE_LENGTH = 1000;

$config = require __DIR__ . '/config.php';

header('Content-Type: application/json; charset=utf-8');

/**
 * Sends a JSON answer to the form and stops the script.
 */
function respond(int $httpStatus, string $status, string $title, string $message): void
{
    http_response_code($httpStatus);
    echo json_encode(['status' => $status, 'title' => $title, 'message' => $message]);
    exit;
}

/**
 * Counts this request against the per-IP limit. Returns false when the limit is used up.
 */
function withinRateLimit(string $ip, int $limit, int $window): bool
{
    if ($limit <= 0) {
        return true;
    }

    $handle = @fopen(__DIR__ . '/storage/rate-limit.json', 'c+');
    if ($handle === false) {
        error_log('php-send-mail: storage/ is not writable, rate limit skipped');
        return true;
    }

    flock($handle, LOCK_EX);
    $data = json_decode((string) stream_get_contents($handle), true);
    $data = is_array($data) ? $data : [];

    $now = time();
    foreach ($data as $key => $hits) {
        $data[$key] = array_values(array_filter((array) $hits, static fn ($time) => $time > $now - $window));
        if ($data[$key] === []) {
            unset($data[$key]);
        }
    }

    $key = hash('sha256', $ip);
    $allowed = count($data[$key] ?? []) < $limit;
    if ($allowed) {
        $data[$key][] = $now;
    }

    ftruncate($handle, 0);
    rewind($handle);
    fwrite($handle, (string) json_encode($data));
    flock($handle, LOCK_UN);
    fclose($handle);

    return $allowed;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    respond(405, 'error', 'Method Not Allowed', 'Send the form with a POST request.');
}

// CSRF token validation
$token = $_POST['csrf_token'] ?? '';
if (!is_string($token) || !isset($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
    respond(419, 'error', 'Session Expired', 'Reload the page and try again.');
}

$field = static fn (string $name): string => is_string($_POST[$name] ?? null) ? trim($_POST[$name]) : '';
$mailTo = $field('mail_to');
$subject = $field('subject');
$message = $field('message');

if ($mailTo === '' || $subject === '' || $message === '') {
    respond(422, 'error', 'Missing Data', 'All fields are required!');
}

if (mb_strlen($mailTo) > MAX_EMAIL_LENGTH || mb_strlen($subject) > MAX_SUBJECT_LENGTH || mb_strlen($message) > MAX_MESSAGE_LENGTH) {
    respond(422, 'error', 'Too Long', sprintf(
        'Limits: e-mail %d, subject %d, message %d characters.',
        MAX_EMAIL_LENGTH,
        MAX_SUBJECT_LENGTH,
        MAX_MESSAGE_LENGTH
    ));
}

if (!filter_var($mailTo, FILTER_VALIDATE_EMAIL)) {
    respond(422, 'error', 'Email', 'Invalid email format!');
}

// The subject is a plain-text header: keep it on one line, no HTML escaping.
$subject = (string) preg_replace('/[\r\n\t]+/', ' ', $subject);

if (!withinRateLimit((string) ($_SERVER['REMOTE_ADDR'] ?? ''), $config['rate_limit'], $config['rate_window'])) {
    respond(429, 'error', 'Too Many Requests', 'You have sent too many e-mails. Please try again later.');
}

$mail = new PHPMailer(true);

try {
    $mail->CharSet = PHPMailer::CHARSET_UTF8;

    if ($config['driver'] === 'smtp') {
        $mail->isSMTP();
        $mail->Host = $config['smtp_host'];
        $mail->SMTPAuth = $config['smtp_user'] !== '';
        $mail->Username = $config['smtp_user'];
        $mail->Password = $config['smtp_pass'];
        $mail->Port = $config['smtp_port'];
        // Port 465 uses implicit TLS, every other port upgrades with STARTTLS.
        $mail->SMTPSecure = $config['smtp_port'] === 465 ? PHPMailer::ENCRYPTION_SMTPS : PHPMailer::ENCRYPTION_STARTTLS;
    }

    // Sender & recipient
    $mail->setFrom($config['from_address'], $config['from_name']);
    $mail->addAddress($mailTo);
    $mail->addReplyTo($config['from_address'], $config['from_name']);

    // Content: escaped HTML body plus the original text as the plain-text part
    $mail->isHTML(true);
    $mail->Subject = $subject;
    $mail->Body = nl2br(htmlspecialchars($message, ENT_QUOTES, 'UTF-8'));
    $mail->AltBody = $message;

    if ($config['driver'] === 'log') {
        // Build the full MIME message but only write it to a local file.
        $mail->preSend();
        $written = @file_put_contents(
            __DIR__ . '/storage/mail.log',
            '==== ' . date('c') . PHP_EOL . $mail->getSentMIMEMessage() . PHP_EOL,
            FILE_APPEND | LOCK_EX
        );
        if ($written === false) {
            throw new Exception('storage/mail.log is not writable');
        }
    } else {
        $mail->send();
    }

    respond(200, 'success', 'Email Sent!', 'Your email has been sent successfully!');
} catch (Exception $e) {
    // Keep SMTP details in the server log, never in the browser.
    error_log('php-send-mail: ' . ($mail->ErrorInfo !== '' ? $mail->ErrorInfo : $e->getMessage()));
    respond(502, 'error', 'Failed to Send', 'The e-mail could not be sent. Please try again later.');
}

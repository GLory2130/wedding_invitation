<?php

declare(strict_types=1);

namespace App\Core;

function env(string $key, ?string $default = null): ?string
{
    $value = $_ENV[$key] ?? $_SERVER[$key] ?? getenv($key);
    if ($value === false || $value === null || $value === '') {
        return $default;
    }
    return (string) $value;
}

function config(): array
{
    static $config;
    if (!$config) {
        $config = require __DIR__ . '/../../config/config.php';
    }
    return $config;
}

function app_url(string $path = ''): string
{
    $base = rtrim(config()['base_url'], '/');
    return $base . '/' . ltrim($path, '/');
}

function redirect(string $route): void
{
    header('Location: ' . app_url('?r=' . $route));
    exit;
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

function require_login(): void
{
    if (!is_logged_in()) {
        $_SESSION['flash_error'] = 'Please sign in to continue.';
        redirect('login');
    }
}

function require_admin(): void
{
    require_login();
    if (($_SESSION['user']['role'] ?? 'couple') !== 'admin') {
        $_SESSION['flash_error'] = 'You are not authorized to view this page.';
        redirect('dashboard');
    }
}

function flash(string $key): ?string
{
    if (!isset($_SESSION[$key])) {
        return null;
    }

    $value = $_SESSION[$key];
    unset($_SESSION[$key]);
    return $value;
}

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function send_email_invitation(
    string $recipientEmail,
    string $guestName,
    string $invitationTitle,
    string $invitationLink,
    string $rsvpLink
): array
{
    $mailConfig = config()['mail'] ?? [];
    $fromEmail = trim((string) ($mailConfig['from_email'] ?? ''));
    $fromName = trim((string) ($mailConfig['from_name'] ?? 'Wedding Invitation'));
    $host = (string) ($mailConfig['host'] ?? '');
    $port = (int) ($mailConfig['port'] ?? 587);
    $username = (string) ($mailConfig['username'] ?? '');
    $password = (string) ($mailConfig['password'] ?? '');
    $encryption = (string) ($mailConfig['encryption'] ?? 'tls');
    $subject = 'Wedding Invitation: ' . $invitationTitle;
    $bodyText = "Hello {$guestName},\n\n"
        . "You are invited to {$invitationTitle}.\n"
        . "View invitation PDF: {$invitationLink}\n"
        . "RSVP (Accept/Decline): {$rsvpLink}\n\n"
        . "Best regards,\n{$fromName}";
    $bodyHtml = '<p>Hello ' . e($guestName) . ',</p>'
        . '<p>You are invited to <strong>' . e($invitationTitle) . '</strong>.</p>'
        . '<p><a href="' . e($invitationLink) . '">Open your invitation PDF</a></p>'
        . '<p><a href="' . e($rsvpLink) . '">Accept or Decline Invitation (RSVP)</a></p>'
        . '<p>Best regards,<br>' . e($fromName) . '</p>';

    if (!class_exists(\PHPMailer\PHPMailer\PHPMailer::class)) {
        return ['ok' => false, 'message' => 'PHPMailer is not installed. Run: php composer.phar require phpmailer/phpmailer'];
    }

    if ($host === '' || $username === '' || $password === '') {
        return ['ok' => false, 'message' => 'SMTP config missing. Set MAIL_HOST, MAIL_PORT, MAIL_USERNAME, MAIL_PASSWORD.'];
    }

    // Prefer explicit MAIL_FROM_EMAIL, but fall back to SMTP username when missing/invalid.
    if ($fromEmail === '' || !\PHPMailer\PHPMailer\PHPMailer::validateAddress($fromEmail)) {
        $fromEmail = trim($username);
    }

    if (!\PHPMailer\PHPMailer\PHPMailer::validateAddress($fromEmail)) {
        return ['ok' => false, 'message' => 'SMTP sender address is invalid. Set MAIL_FROM_EMAIL to a valid email address.'];
    }

    if ($fromName === '') {
        $fromName = 'Wedding Invitation';
    }

    try {
        $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
        $mail->isSMTP();
        $mail->Host = $host;
        $mail->SMTPAuth = true;
        $mail->Username = $username;
        $mail->Password = $password;
        $mail->Port = $port;

        if ($encryption === 'ssl') {
            $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS;
        } elseif ($encryption === 'tls') {
            $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        } else {
            $mail->SMTPSecure = '';
            $mail->SMTPAutoTLS = false;
        }

        $mail->setFrom($fromEmail, $fromName);
        $mail->addAddress($recipientEmail, $guestName);
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body = $bodyHtml;
        $mail->AltBody = $bodyText;
        $mail->send();

        return ['ok' => true, 'message' => 'Email sent'];
    } catch (\Throwable $exception) {
        $message = 'SMTP send failed: ' . $exception->getMessage();

        if (
            str_contains(strtolower($message), 'could not authenticate')
            && str_contains(strtolower($host), 'gmail.com')
        ) {
            $message .= ' Use a Gmail App Password (16 chars) in MAIL_PASSWORD, not your normal Gmail password.';
        }

        return ['ok' => false, 'message' => $message];
    }
}

function send_sms_invitation(
    string $phoneNumber,
    string $guestName,
    string $invitationTitle,
    string $invitationLink,
    string $rsvpLink
): array
{
    $smsConfig = config()['sms'] ?? [];
    $sid = (string) ($smsConfig['twilio_sid'] ?? '');
    $token = (string) ($smsConfig['twilio_auth_token'] ?? '');
    $from = (string) ($smsConfig['twilio_from'] ?? '');

    if ($sid === '' || $token === '' || $from === '') {
        return ['ok' => false, 'message' => 'Twilio credentials missing in config.'];
    }

    $message = "Hello {$guestName}, you're invited to {$invitationTitle}. "
        . "View PDF: {$invitationLink} "
        . "RSVP: {$rsvpLink}";
    $url = 'https://api.twilio.com/2010-04-01/Accounts/' . rawurlencode($sid) . '/Messages.json';

    $ch = curl_init($url);
    if ($ch === false) {
        return ['ok' => false, 'message' => 'Failed to initialize SMS request.'];
    }

    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_USERPWD => $sid . ':' . $token,
        CURLOPT_POSTFIELDS => http_build_query([
            'To' => $phoneNumber,
            'From' => $from,
            'Body' => $message,
        ]),
        CURLOPT_TIMEOUT => 20,
    ]);

    $response = curl_exec($ch);
    $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    if ($response === false || $curlError !== '') {
        return ['ok' => false, 'message' => 'SMS request failed: ' . $curlError];
    }

    if ($httpCode >= 200 && $httpCode < 300) {
        return ['ok' => true, 'message' => 'SMS sent'];
    }

    return ['ok' => false, 'message' => 'SMS provider rejected request (HTTP ' . $httpCode . ').'];
}

function invitation_templates(): array
{
    return [
        'classic' => [
            'label' => 'Classic Elegance',
            'description' => 'Soft borders and timeless serif styling.',
            'default_color' => '#b76e79',
        ],
        'floral' => [
            'label' => 'Floral Garden',
            'description' => 'Romantic floral accents for warm celebrations.',
            'default_color' => '#c15c8a',
        ],
        'modern' => [
            'label' => 'Modern Minimal',
            'description' => 'Clean geometry and simple contemporary look.',
            'default_color' => '#3456a8',
        ],
    ];
}

function resolve_invitation_template(?string $template): string
{
    $template = trim((string) $template);
    $templates = invitation_templates();
    if ($template === '' || !isset($templates[$template])) {
        return 'classic';
    }
    return $template;
}

function generate_invitation_pdf(array $invite): string
{
    $template = resolve_invitation_template((string) ($invite['card_template'] ?? 'classic'));
    $templateLabel = invitation_templates()[$template]['label'] ?? 'Classic Elegance';

    $lines = [
        'Wedding Invitation',
        '',
        (string) ($invite['title'] ?? ''),
        '',
        'Dear ' . ((string) ($invite['full_name'] ?? 'Guest')) . ',',
        'You are warmly invited to celebrate the wedding of '
            . ((string) ($invite['bride_name'] ?? 'The Bride'))
            . ' and '
            . ((string) ($invite['groom_name'] ?? 'The Groom'))
            . '.',
        '',
        'Template: ' . $templateLabel,
        'Date: ' . ((string) ($invite['wedding_date'] ?? '')),
        'Time: ' . ((string) ($invite['wedding_time'] ?? '')),
        'Venue: ' . ((string) ($invite['venue_name'] ?? '')),
        'Address: ' . ((string) ($invite['venue_address'] ?? '')),
    ];

    if (!empty($invite['wedding_story'])) {
        $lines[] = '';
        $lines[] = 'Our Story:';
        $lines[] = (string) $invite['wedding_story'];
    }

    if (!empty($invite['google_maps_url'])) {
        $lines[] = '';
        $lines[] = 'Map: ' . (string) $invite['google_maps_url'];
    }

    $escapedLines = [];
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '') {
            $escapedLines[] = '';
            continue;
        }

        $chunks = str_split($line, 90);
        foreach ($chunks as $chunk) {
            $escapedLines[] = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $chunk);
        }
    }

    $content = "BT\n/F1 13 Tf\n50 790 Td\n";
    $lineHeight = 18;
    $isFirstLine = true;
    foreach ($escapedLines as $line) {
        if (!$isFirstLine) {
            $content .= "0 -" . $lineHeight . " Td\n";
        }
        $isFirstLine = false;
        if ($line !== '') {
            $content .= '(' . $line . ") Tj\n";
        }
    }
    $content .= "ET\n";
    $streamLength = strlen($content);

    $objects = [];
    $objects[] = "1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n";
    $objects[] = "2 0 obj\n<< /Type /Pages /Kids [3 0 R] /Count 1 >>\nendobj\n";
    $objects[] = "3 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >>\nendobj\n";
    $objects[] = "4 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>\nendobj\n";
    $objects[] = "5 0 obj\n<< /Length {$streamLength} >>\nstream\n{$content}endstream\nendobj\n";

    $pdf = "%PDF-1.4\n";
    $offsets = [0];
    foreach ($objects as $object) {
        $offsets[] = strlen($pdf);
        $pdf .= $object;
    }

    $xrefOffset = strlen($pdf);
    $count = count($objects) + 1;
    $pdf .= "xref\n0 {$count}\n";
    $pdf .= "0000000000 65535 f \n";
    for ($i = 1; $i < $count; $i++) {
        $pdf .= str_pad((string) $offsets[$i], 10, '0', STR_PAD_LEFT) . " 00000 n \n";
    }

    $pdf .= "trailer\n<< /Size {$count} /Root 1 0 R >>\nstartxref\n{$xrefOffset}\n%%EOF";
    return $pdf;
}

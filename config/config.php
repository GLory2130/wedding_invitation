<?php

declare(strict_types=1);

/**
 * Lightweight .env loader for local development.
 */
$envPath = __DIR__ . '/../.env';
if (is_file($envPath) && is_readable($envPath)) {
    $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
            continue;
        }

        [$key, $value] = explode('=', $line, 2);
        $key = trim($key);
        $value = trim($value);

        // Remove optional wrapping quotes in .env values.
        if (
            (str_starts_with($value, '"') && str_ends_with($value, '"')) ||
            (str_starts_with($value, "'") && str_ends_with($value, "'"))
        ) {
            $value = substr($value, 1, -1);
        }

        if ($key !== '' && getenv($key) === false) {
            putenv($key . '=' . $value);
            $_ENV[$key] = $value;
            $_SERVER[$key] = $value;
        }
    }
}

$env = static function (string $key, string $default = ''): string {
    $value = $_ENV[$key] ?? $_SERVER[$key] ?? getenv($key);
    if ($value === false || $value === null || $value === '') {
        return $default;
    }
    return (string) $value;
};

return [
    'app_name' => 'Elegant Invite',
    'base_url' => $env('APP_URL', 'http://localhost:8000'),
    'db' => [
        'host' => $env('DB_HOST', '127.0.0.1'),
        'port' => $env('DB_PORT', '3306'),
        'name' => $env('DB_NAME', 'wedding_invitation'),
        'user' => $env('DB_USER', 'wedding_app'),
        'pass' => $env('DB_PASS', 'StrongPass123!'),
        'charset' => $env('DB_CHARSET', 'utf8mb4'),
    ],
    'mail' => [
        'host' => $env('MAIL_HOST', ''),
        'port' => (int) $env('MAIL_PORT', '587'),
        'username' => $env('MAIL_USERNAME', ''),
        'password' => $env('MAIL_PASSWORD', ''),
        'encryption' => $env('MAIL_ENCRYPTION', 'tls'),
        'from_email' => $env('MAIL_FROM_EMAIL', ''),
        'from_name' => $env('MAIL_FROM_NAME', 'Elegant Invite'),
    ],
    'sms' => [
        'twilio_sid' => $env('TWILIO_ACCOUNT_SID', ''),
        'twilio_auth_token' => $env('TWILIO_AUTH_TOKEN', ''),
        'twilio_from' => $env('TWILIO_FROM_NUMBER', ''),
    ],
];

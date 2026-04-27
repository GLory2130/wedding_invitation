<?php

declare(strict_types=1);

namespace App\Core;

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

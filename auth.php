<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    $isSecure = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== '' && $_SERVER['HTTPS'] !== 'off';
    session_name('Z10SESSID');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $isSecure,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function z10_escape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function getAvatarUrl($fotka): string
{
    $photo = is_string($fotka) ? trim($fotka) : '';
    if (empty($photo)) {
        return '';
    }

    if (str_starts_with($photo, 'data:image/') || str_starts_with($photo, 'http')) {
        return $photo;
    }

    $photo = str_replace('\\', '/', trim($photo));
    if (str_starts_with($photo, 'fotki/')) {
        $photo = substr($photo, strlen('fotki/'));
    }
    if ($photo === '' || str_contains($photo, '/')
        || !is_file(__DIR__ . '/fotki/' . $photo)) {
        return '';
    }

    return 'fotki/' . rawurlencode($photo);
}

function z10_csrf_token(): string
{
    if (!isset($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function z10_valid_csrf_token($token): bool
{
    return is_string($token)
        && isset($_SESSION['csrf_token'])
        && is_string($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

function z10_is_logged_in(): bool
{
    return ($_SESSION['loggedin'] ?? false) === true
        && isset($_SESSION['idp'])
        && is_numeric($_SESSION['idp'])
        && (int)$_SESSION['idp'] > 0;
}

function z10_require_viewer(): void
{
    if (!z10_is_logged_in()) {
        header('Location: index.php');
        exit;
    }
}

function z10_require_employee(): void
{
    if (!z10_is_logged_in()) {
        http_response_code(403);
        exit('Ta funkcja wymaga zalogowania jako pracownik.');
    }
}

function z10_is_admin(): bool
{
    return z10_is_logged_in()
        && (($_SESSION['username'] ?? '') === 'admin' || ($_SESSION['nazwisko'] ?? '') === 'admin');
}

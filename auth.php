<?php
/**
 * Sign-in for the DSC Reader. One shared office password, stored only as a hash in .env
 * (DSC_ADMIN_PASSWORD_HASH, made with tools/make-password-hash.php). Without it, nobody can sign in.
 */
require_once __DIR__ . '/config.php';

function startSecureSession(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    session_name('dscreader');
    session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => $https, 'httponly' => true, 'samesite' => 'Strict']);
    session_start();
    if (!empty($_SESSION['dsc_auth']) && (time() - (int) ($_SESSION['dsc_seen'] ?? 0)) > 8 * 3600) {
        $_SESSION = [];
        session_regenerate_id(true);
    }
    $_SESSION['dsc_seen'] = time();
}

function isLoggedIn(): bool
{
    startSecureSession();
    return !empty($_SESSION['dsc_auth']);
}

function csrfToken(): string
{
    startSecureSession();
    if (empty($_SESSION['dsc_csrf'])) {
        $_SESSION['dsc_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['dsc_csrf'];
}

function checkCsrf(?string $token): bool
{
    startSecureSession();
    return is_string($token) && !empty($_SESSION['dsc_csrf']) && hash_equals($_SESSION['dsc_csrf'], $token);
}

/** Pages: send visitors who are not signed in to the sign-in page. */
function requireLoginPage(): void
{
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit;
    }
}

/** API: 401 for visitors who are not signed in; changes also need the CSRF token header. */
function requireApiLogin(): void
{
    if (!isLoggedIn()) {
        jsonResponse(false, 'Please sign in again.', null, 401);
    }
    if ($_SERVER['REQUEST_METHOD'] !== 'GET' && !checkCsrf($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
        jsonResponse(false, 'Your session expired. Reload the page and try again.', null, 419);
    }
}

/** @return bool true when the password matches the hash in .env (slow on purpose: password_verify). */
function attemptLogin(string $password): bool
{
    $hash = envValue('DSC_ADMIN_PASSWORD_HASH');
    if (!$hash || !password_verify($password, $hash)) {
        return false;
    }
    startSecureSession();
    session_regenerate_id(true);
    $_SESSION['dsc_auth'] = true;
    $_SESSION['dsc_seen'] = time();
    return true;
}

function logout(): void
{
    startSecureSession();
    $_SESSION = [];
    session_regenerate_id(true);
    session_destroy();
}

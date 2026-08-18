<?php

declare(strict_types=1);

function startSecureSession(): void
{
    if (session_status() !== PHP_SESSION_NONE) {
        return;
    }

    $cookieParams = session_get_cookie_params();
    session_set_cookie_params([
        'lifetime' => $cookieParams['lifetime'],
        'path' => '/',
        'domain' => '',
        'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || $_SERVER['SERVER_PORT'] == 443,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_start();
}

function generateCsrfToken(): string
{
    startSecureSession();

    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function verifyCsrfToken(string $token): bool
{
    startSecureSession();

    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

function isLoggedIn(): bool
{
    startSecureSession();

    return !empty($_SESSION['employee_id']);
}

function currentEmployeeId(): ?int
{
    startSecureSession();

    return isset($_SESSION['employee_id']) ? (int) $_SESSION['employee_id'] : null;
}

function getCurrentUser(): ?array
{
    startSecureSession();

    if (!isLoggedIn()) {
        return null;
    }

    return [
        'EmployeeID' => (int) ($_SESSION['employee_id'] ?? 0),
        'Email' => $_SESSION['employee_email'] ?? '',
        'LastName' => $_SESSION['employee_lastname'] ?? '',
        'DepartmentID' => $_SESSION['employee_department_id'] ?? null,
    ];
}

function requireAuth(): void
{
    startSecureSession();

    if (!isLoggedIn()) {
        header('Location: login.php');
        exit;
    }
}

function logoutUser(): void
{
    startSecureSession();

    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }

    session_destroy();
}

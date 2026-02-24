<?php
// Common authentication helper functions

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function isUserLoggedIn(): bool
{
    return isset($_SESSION['user_id']);
}

function requireUserLogin(): void
{
    if (!isUserLoggedIn()) {
        $_SESSION['flash_error'] = 'Please login to access this page.';
        header('Location: login.php');
        exit;
    }
}

function isAdminLoggedIn(): bool
{
    return isset($_SESSION['admin_id']);
}

function requireAdminLogin(): void
{
    if (!isAdminLoggedIn()) {
        header('Location: login.php');
        exit;
    }
}

function loginUser(int $userId, string $userName, string $userEmail): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = $userId;
    $_SESSION['user_name'] = $userName;
    $_SESSION['user_email'] = $userEmail;
}

function logoutUser(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
}

function loginAdmin(int $adminId, string $adminEmail): void
{
    session_regenerate_id(true);
    $_SESSION['admin_id'] = $adminId;
    $_SESSION['admin_email'] = $adminEmail;
}

function logoutAdmin(): void
{
    unset($_SESSION['admin_id'], $_SESSION['admin_email']);
}



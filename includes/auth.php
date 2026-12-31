<?php
/**
 * Authentication and Authorization Middleware
 * AI INTERVIEW — Single Source of Truth Auth Engine
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/functions.php';

/**
 * Check if the user is currently authenticated
 */
function is_logged_in(): bool {
    return !empty($_SESSION['user_id']) && !empty($_SESSION['user_role_id']);
}

/**
 * Retrieve the current logged in user record
 */
function current_user(): ?array {
    if (!is_logged_in()) {
        return null;
    }

    static $currentUser = null;
    if ($currentUser === null) {
        $db = getDB();
        $stmt = $db->prepare("
            SELECT u.*, r.role_name, p.avatar_url, p.bio, p.phone, p.github_url, p.linkedin_url
            FROM users u
            JOIN roles r ON u.role_id = r.id
            LEFT JOIN user_profiles p ON u.id = p.user_id
            WHERE u.id = :id AND u.account_status = 'active'
            LIMIT 1
        ");
        $stmt->execute([':id' => $_SESSION['user_id']]);
        $currentUser = $stmt->fetch() ?: null;
    }
    return $currentUser;
}

/**
 * Check if current user is an Administrator
 */
function is_admin(): bool {
    if (!is_logged_in()) return false;
    return ($_SESSION['user_role_name'] ?? '') === 'admin' || ($_SESSION['user_role_id'] ?? 0) === 1;
}

/**
 * Middleware: Enforce authenticated session
 */
function require_login(): void {
    if (!is_logged_in()) {
        $returnUrl = urlencode($_SERVER['REQUEST_URI'] ?? '');
        set_flash_message('warning', 'Please login to access this section.');
        header('Location: ' . BASE_URL . '/login.php?redirect=' . $returnUrl);
        exit;
    }
}

/**
 * Middleware: Enforce administrator permission
 */
function require_admin(): void {
    require_login();
    if (!is_admin()) {
        set_flash_message('danger', 'Access denied. Administrator privileges required.');
        header('Location: ' . BASE_URL . '/dashboard/index.php');
        exit;
    }
}

/**
 * Throttling: Check if IP or email is locked out due to too many failed login attempts
 */
function check_login_throttle(string $email, string $ip): bool {
    $db = getDB();
    $lockoutTime = date('Y-m-d H:i:s', strtotime('-' . LOGIN_LOCKOUT_MINUTES . ' minutes'));

    $stmt = $db->prepare("
        SELECT COUNT(*) 
        FROM login_attempts 
        WHERE (email = :email OR ip_address = :ip) AND attempt_time > :lockout
    ");
    $stmt->execute([
        ':email'   => $email,
        ':ip'      => $ip,
        ':lockout' => $lockoutTime
    ]);

    $attempts = (int)$stmt->fetchColumn();
    return $attempts >= LOGIN_MAX_ATTEMPTS;
}

/**
 * Record a failed login attempt
 */
function record_login_attempt(string $email, string $ip): void {
    $db = getDB();
    $stmt = $db->prepare("INSERT INTO login_attempts (email, ip_address) VALUES (:email, :ip)");
    $stmt->execute([':email' => $email, ':ip' => $ip]);
}

/**
 * Clear login attempts after a successful login
 */
function clear_login_attempts(string $email, string $ip): void {
    $db = getDB();
    $stmt = $db->prepare("DELETE FROM login_attempts WHERE email = :email OR ip_address = :ip");
    $stmt->execute([':email' => $email, ':ip' => $ip]);
}

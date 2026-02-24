<?php
/**
 * Authentication & Session Helper Functions
 */

session_name('cyber_audit_session');
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Check if user is logged in
 */
function isLoggedIn(): bool {
    return isset($_SESSION['user_id']);
}

/**
 * Get current user ID
 */
function getCurrentUserId(): ?int {
    return $_SESSION['user_id'] ?? null;
}

/**
 * Get current user data
 */
function getCurrentUser(): ?array {
    if (!isLoggedIn()) {
        return null;
    }
    
    return [
        'id' => $_SESSION['user_id'] ?? null,
        'username' => $_SESSION['username'] ?? null,
        'email' => $_SESSION['email'] ?? null,
        'role' => $_SESSION['role'] ?? null,
        'full_name' => $_SESSION['full_name'] ?? null,
    ];
}

/**
 * Check if current user has specific role
 */
function hasRole(string $role): bool {
    return isset($_SESSION['role']) && $_SESSION['role'] === $role;
}

/**
 * Check if current user has any of the specified roles
 */
function hasAnyRole(array $roles): bool {
    return isset($_SESSION['role']) && in_array($_SESSION['role'], $roles);
}

/**
 * Require authentication - redirect to login if not logged in
 */
function requireAuth(): void {
    if (!isLoggedIn()) {
        $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
        header('Location: /modules/auth/login.php');
        exit;
    }
}

/**
 * Require specific role - redirect if not authorized
 */
function requireRole(string $role): void {
    requireAuth();
    if (!hasRole($role)) {
        $_SESSION['flash_error'] = 'Access denied. Insufficient permissions.';
        header('Location: /index.php');
        exit;
    }
}

/**
 * Require any of the specified roles
 */
function requireAnyRole(array $roles): void {
    requireAuth();
    if (!hasAnyRole($roles)) {
        $_SESSION['flash_error'] = 'Access denied. Insufficient permissions.';
        header('Location: /index.php');
        exit;
    }
}

/**
 * Login user
 */
function loginUser(array $user): void {
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['email'] = $user['email'];
    $_SESSION['role'] = $user['role'];
    $_SESSION['full_name'] = $user['full_name'];
    $_SESSION['login_time'] = time();
    
    // Update last login
    $db = getDB();
    $stmt = $db->prepare('UPDATE users SET last_login = NOW() WHERE id = ?');
    $stmt->execute([$user['id']]);
}

/**
 * Logout user
 */
function logoutUser(): void {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params['path'], $params['domain'],
            $params['secure'], $params['httponly']
        );
    }
    session_destroy();
}

/**
 * Check session timeout
 */
function checkSessionTimeout(): void {
    $config = require __DIR__ . '/../config/app.php';
    
    if (isLoggedIn() && isset($_SESSION['login_time'])) {
        if (time() - $_SESSION['login_time'] > $config['session_timeout']) {
            logoutUser();
            $_SESSION['flash_error'] = 'Session expired. Please login again.';
            header('Location: /modules/auth/login.php');
            exit;
        }
        // Update login time
        $_SESSION['login_time'] = time();
    }
}

/**
 * Generate CSRF token
 */
function generateCSRFToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verify CSRF token
 */
function verifyCSRFToken(string $token): bool {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Set flash message
 */
function setFlash(string $type, string $message): void {
    $_SESSION['flash_' . $type] = $message;
}

/**
 * Get and clear flash message
 */
function getFlash(string $type): ?string {
    $key = 'flash_' . $type;
    $message = $_SESSION[$key] ?? null;
    unset($_SESSION[$key]);
    return $message;
}

// Check session timeout on every request
if (isLoggedIn()) {
    checkSessionTimeout();
}

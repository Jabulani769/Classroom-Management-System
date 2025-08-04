<?php
// Enable strict error reporting
declare(strict_types=1);
error_reporting(E_ALL);
ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');

// Only configure session settings if session hasn't started
if (session_status() === PHP_SESSION_NONE) {
    // Enhanced security settings
    $isHttps = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    
    // Session cookie parameters (must be set before session_start())
    session_set_cookie_params([
        'lifetime' => 0, // Until browser closes
        'path' => '/',
        'domain' => $_SERVER['HTTP_HOST'] ?? '',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax'
    ]);

    // Additional session security
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_secure', $isHttps ? '1' : '0');
    ini_set('session.gc_maxlifetime', '1440'); // 24 minutes
    ini_set('session.gc_probability', '1');
    ini_set('session.gc_divisor', '100');
    ini_set('session.sid_length', '128');
    ini_set('session.sid_bits_per_character', '6');
    ini_set('session.hash_function', 'sha256');

    session_start();

    // Initialize security fingerprints if they don't exist
    if (!isset($_SESSION['CREATED'])) {
        $_SESSION['CREATED'] = time();
        $_SESSION['IP_ADDRESS'] = $_SERVER['REMOTE_ADDR'] ?? 'UNKNOWN';
        $_SESSION['USER_AGENT'] = $_SERVER['HTTP_USER_AGENT'] ?? 'UNKNOWN';
    } else {
        // Safe comparison with null coalescing as fallback
        $currentIp = $_SERVER['REMOTE_ADDR'] ?? 'UNKNOWN';
        $currentAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'UNKNOWN';
        
        $sessionIp = $_SESSION['IP_ADDRESS'] ?? 'UNKNOWN';
        $sessionAgent = $_SESSION['USER_AGENT'] ?? 'UNKNOWN';
        
        $regenerate = false;
        
        // Regenerate if 30 minutes have passed
        if (time() - $_SESSION['CREATED'] > 1800) {
            $regenerate = true;
        }
        
        // Regenerate if IP changed (only if both are known)
        if ($sessionIp !== 'UNKNOWN' && $currentIp !== 'UNKNOWN' && $sessionIp !== $currentIp) {
            $regenerate = true;
        }
        
        // Regenerate if user agent changed
        if ($sessionAgent !== $currentAgent) {
            $regenerate = true;
        }

        if ($regenerate) {
            session_regenerate_id(true);
            $_SESSION['CREATED'] = time();
            // Update security fingerprints
            $_SESSION['IP_ADDRESS'] = $currentIp;
            $_SESSION['USER_AGENT'] = $currentAgent;
        }
    }
}

// CSRF token generation with safe initialization
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    $_SESSION['csrf_token_time'] = time();
}

// Validate existing CSRF tokens after 1 hour
if (isset($_SESSION['csrf_token_time']) && 
    (time() - $_SESSION['csrf_token_time'] > 3600)) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    $_SESSION['csrf_token_time'] = time();
}
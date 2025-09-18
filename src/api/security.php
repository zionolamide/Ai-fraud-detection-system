<?php

// Security utility functions for authentication and authorization

if (!function_exists('is_logged_in')) {
    function is_logged_in(): bool {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
    }
}

if (!function_exists('is_admin')) {
    function is_admin(): bool {
        if (!is_logged_in()) {
            return false;
        }

        // Check if user has admin privileges based on user_type
        return isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'admin';
    }
}

if (!function_exists('require_login')) {
    function require_login(): void {
        if (!is_logged_in()) {
            header('Location: ../index.php');
            exit();
        }
    }
}

if (!function_exists('require_admin')) {
    function require_admin(): void {
        if (!is_admin()) {
            header('Location: ../index.php');
            exit();
        }
    }
}

if (!function_exists('get_current_user_id')) {
    function get_current_user_id(): ?int {
        return is_logged_in() ? $_SESSION['user_id'] : null;
    }
}

if (!function_exists('get_current_user')) {
    function get_current_user(): ?array {
        if (!is_logged_in()) {
            return null;
        }

        try {
            $pdo = pdo();
            $stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
            $stmt->execute([$_SESSION['user_id']]);
            return $stmt->fetch();
        } catch (Exception $e) {
            return null;
        }
    }
}

if (!function_exists('logout')) {
    function logout(): void {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        // Clear all session variables
        $_SESSION = [];

        // Destroy the session
        session_destroy();

        // Clear the session cookie
        if (isset($_COOKIE[session_name()])) {
            setcookie(session_name(), '', time() - 3600, '/');
        }
    }
}

if (!function_exists('sanitize_input')) {
    function sanitize_input($input): string {
        if (is_array($input)) {
            return array_map('sanitize_input', $input);
        }
        return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('generate_csrf_token')) {
    function generate_csrf_token(): string {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }
}

if (!function_exists('validate_csrf_token')) {
    function validate_csrf_token(string $token): bool {
        return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
    }
}

?>

<?php
/**
 * functions.php - Общие функции сайта
 * ИСПРАВЛЕНО: функция переименована во избежание конфликта с PHP
 */

require_once __DIR__ . '/database.php';

// ============================================
// АВТОРИЗАЦИЯ И ПОЛЬЗОВАТЕЛИ
// ============================================

if (!function_exists('is_logged_in')) {
    function is_logged_in() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
    }
}

// ✅ ПЕРЕИМЕНОВАНО: get_current_user -> get_logged_user
if (!function_exists('get_logged_user')) {
    function get_logged_user() {
        if (!is_logged_in()) {
            return null;
        }
        
        global $pdo;
        try {
            $stmt = $pdo->prepare("
                SELECT id, email, first_name, last_name, phone, role 
                FROM users 
                WHERE id = ?
            ");
            $stmt->execute([$_SESSION['user_id']]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error in get_logged_user: " . $e->getMessage());
            return null;
        }
    }
}

if (!function_exists('is_admin')) {
    function is_admin() {
        $user = get_logged_user();
        return $user && $user['role'] === 'admin';
    }
}

if (!function_exists('require_login')) {
    function require_login() {
        if (!is_logged_in()) {
            redirect('/login.php');
            exit;
        }
    }
}

if (!function_exists('require_admin')) {
    function require_admin() {
        require_login();
        if (!is_admin()) {
            set_message('error', 'Доступ запрещён');
            redirect('/');
            exit;
        }
    }
}

// ============================================
// БЕЗОПАСНОСТЬ
// ============================================

if (!function_exists('clean')) {
    function clean($data) {
        if (is_array($data)) {
            return array_map('clean', $data);
        }
        return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('e')) {
    function e($data) {
        echo clean($data);
    }
}

if (!function_exists('generate_csrf_token')) {
    function generate_csrf_token() {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }
}

if (!function_exists('verify_csrf_token')) {
    function verify_csrf_token($token) {
        return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
    }
}

// ============================================
// УТИЛИТЫ
// ============================================

if (!function_exists('redirect')) {
    function redirect($url) {
        if (!headers_sent()) {
            header("Location: $url");
            exit;
        } else {
            echo "<script>window.location.href='$url';</script>";
            exit;
        }
    }
}

if (!function_exists('format_price')) {
    function format_price($price) {
        return number_format((float)$price, 0, '.', ' ') . ' ₽';
    }
}

if (!function_exists('get_category_name')) {
    function get_category_name($category_id) {
        global $pdo;
        try {
            $stmt = $pdo->prepare("SELECT name FROM categories WHERE id = ?");
            $stmt->execute([(int)$category_id]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return $result ? $result['name'] : 'Неизвестно';
        } catch (PDOException $e) {
            return 'Неизвестно';
        }
    }
}

if (!function_exists('get_all_categories')) {
    function get_all_categories() {
        global $pdo;
        try {
            $stmt = $pdo->prepare("SELECT * FROM categories ORDER BY name ASC");
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            return [];
        }
    }
}

if (!function_exists('get_cart_count')) {
    function get_cart_count() {
        if (!is_logged_in()) return 0;
        
        global $pdo;
        try {
            $stmt = $pdo->prepare("SELECT COALESCE(SUM(quantity), 0) FROM cart WHERE user_id = ?");
            $stmt->execute([$_SESSION['user_id']]);
            return (int)$stmt->fetchColumn();
        } catch (PDOException $e) {
            return 0;
        }
    }
}

if (!function_exists('get_favorites_count')) {
    function get_favorites_count() {
        if (!is_logged_in()) return 0;
        
        global $pdo;
        try {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM favorites WHERE user_id = ?");
            $stmt->execute([$_SESSION['user_id']]);
            return (int)$stmt->fetchColumn();
        } catch (PDOException $e) {
            return 0;
        }
    }
}

// ============================================
// ШАБЛОНЫ
// ============================================

if (!function_exists('include_header')) {
    function include_header($title = 'Аудиотопия') {
        // ✅ Используем get_logged_user вместо get_current_user
        $user = get_logged_user();
        $cart_count = get_cart_count();
        $favorites_count = get_favorites_count();
        $current_page = basename($_SERVER['PHP_SELF'], '.php');
        
        include __DIR__ . '/includes/header.php';
    }
}

if (!function_exists('include_footer')) {
    function include_footer() {
        include __DIR__ . '/includes/footer.php';
    }
}

// ============================================
// СООБЩЕНИЯ
// ============================================

if (!function_exists('set_message')) {
    function set_message($type, $message) {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $_SESSION['flash_message'] = [
            'type' => $type,
            'text' => $message
        ];
    }
}

if (!function_exists('get_message')) {
    function get_message() {
        if (isset($_SESSION['flash_message'])) {
            $message = $_SESSION['flash_message'];
            unset($_SESSION['flash_message']);
            return $message;
        }
        return null;
    }
    if (!function_exists('is_admin')) {
    function is_admin() {
        if (!is_logged_in()) return false;
        
        // Проверяем роль напрямую из сессии или из БД
        if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin') {
            return true;
        }
        
        // Если в сессии нет роли, проверяем в БД
        global $pdo;
        $stmt = $pdo->prepare("SELECT role FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch();
        
        return $user && $user['role'] === 'admin';
    }
}

if (!function_exists('require_admin')) {
    function require_admin() {
        if (!is_logged_in()) {
            redirect('/login.php');
            exit;
        }
        
        if (!is_admin()) {
            set_message('error', 'Доступ запрещён. Только для администраторов.');
            redirect('/');
            exit;
        }
    }
}
}
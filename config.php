<?php
/**
 * config.php - Конфигурация сайта Аудиотопия
 * Исправлена проблема с повторным запуском сессии
 */

// ============================================
// НАСТРОЙКИ СЕССИИ (с проверкой)
// ============================================

// Проверяем, активна ли уже сессия
if (session_status() === PHP_SESSION_NONE) {
    // Сессия НЕ активна - настраиваем и запускаем
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_only_cookies', 1);
    ini_set('session.cookie_secure', 0); // 0 для HTTP, 1 для HTTPS
    ini_set('session.gc_maxlifetime', 86400);
    
    session_start();
}
// Если сессия уже активна - пропускаем все настройки

// ============================================
// НАСТРОЙКИ БАЗЫ ДАННЫХ (НЕ МЕНЯТЬ!)
// ============================================
define('DB_HOST', 'localhost');
define('DB_NAME', 'f1243117_audiotopiaDataBase');
define('DB_USER', 'root');
define('DB_PASS', '1234');
define('DB_CHARSET', 'utf8mb4');

// ============================================
// НАСТРОЙКИ САЙТА
// ============================================
define('SITE_NAME', 'Аудиотопия');
define('SITE_URL', 'https://audiotopiaa.com');
define('ADMIN_EMAIL', 'admin@audiotopiaa.com');

// ============================================
// РЕЖИМ ОТЛАДКИ
// ============================================
define('DEBUG', 1); // 1 = включено, 0 = выключено

if (DEBUG) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}

// Часовой пояс
date_default_timezone_set('Europe/Moscow');
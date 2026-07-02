<?php
/**
 * favorites_handler.php - Обработчик избранного
 * ИСПРАВЛЕНО: работа с составным ключом (user_id, product_id)
 */

// Подключаем функции (они уже включают config.php и database.php)
require_once __DIR__ . '/functions.php';

// Проверяем авторизацию
if (!is_logged_in()) {
    // Если это AJAX запрос
    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && 
        strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
        http_response_code(401);
        echo json_encode([
            'success' => false,
            'message' => 'Необходимо войти в аккаунт',
            'redirect' => '/login.php'
        ]);
        exit;
    }
    
    set_message('error', 'Для добавления в избранное необходимо войти');
    redirect('/login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$action = $_POST['action'] ?? $_GET['action'] ?? '';
$product_id = (int)($_POST['product_id'] ?? $_GET['product_id'] ?? 0);

if ($product_id <= 0) {
    set_message('error', 'Неверный ID товара');
    redirect($_SERVER['HTTP_REFERER'] ?? '/catalog.php');
    exit;
}

try {
    switch ($action) {
        case 'toggle':
            // Проверяем, есть ли уже в избранном (по составному ключу)
            $stmt = $pdo->prepare("SELECT 1 FROM favorites WHERE user_id = ? AND product_id = ?");
            $stmt->execute([$user_id, $product_id]);
            
            if ($stmt->fetch()) {
                // Удаляем (используем оба поля ключа)
                $stmt = $pdo->prepare("DELETE FROM favorites WHERE user_id = ? AND product_id = ?");
                $stmt->execute([$user_id, $product_id]);
                set_message('success', 'Удалено из избранного');
            } else {
                // Добавляем
                $stmt = $pdo->prepare("INSERT INTO favorites (user_id, product_id) VALUES (?, ?)");
                $stmt->execute([$user_id, $product_id]);
                set_message('success', 'Добавлено в избранное');
            }
            break;
            
        case 'remove':
            // Удаляем из избранного
            $stmt = $pdo->prepare("DELETE FROM favorites WHERE user_id = ? AND product_id = ?");
            $stmt->execute([$user_id, $product_id]);
            
            if ($stmt->rowCount() > 0) {
                set_message('success', 'Удалено из избранного');
            } else {
                set_message('error', 'Товар не найден в избранном');
            }
            break;
            
        default:
            set_message('error', 'Неизвестное действие');
    }
    
} catch (PDOException $e) {
    error_log("Favorites error: " . $e->getMessage());
    set_message('error', 'Ошибка при работе с избранным');
}

// Возвращаемся на предыдущую страницу
$referer = $_SERVER['HTTP_REFERER'] ?? '/favorites.php';

// Если это AJAX запрос
if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && 
    strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
    header('Content-Type: application/json');
    echo json_encode([
        'success' => true,
        'favorites_count' => get_favorites_count()
    ]);
    exit;
}

redirect($referer);
exit;
<?php
/**
 * cart_handler.php - Обработчик корзины
 * ИСПРАВЛЕНО: правильное подключение функций и проверка сессии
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
    
    // Обычный запрос
    set_message('error', 'Для добавления в корзину необходимо войти');
    redirect('/login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$action = $_POST['action'] ?? $_GET['action'] ?? '';

switch ($action) {
    case 'add':
        $product_id = (int)($_POST['product_id'] ?? $_GET['product_id'] ?? 0);
        $quantity = max(1, (int)($_POST['quantity'] ?? $_GET['quantity'] ?? 1));
        
        if ($product_id <= 0) {
            set_message('error', 'Неверный ID товара');
            break;
        }
        
        try {
            // Проверяем существование товара
            $stmt = $pdo->prepare("SELECT id, stock FROM products WHERE id = ?");
            $stmt->execute([$product_id]);
            $product = $stmt->fetch();
            
            if (!$product) {
                set_message('error', 'Товар не найден');
                break;
            }
            
            // Проверяем наличие на складе
            $stmt = $pdo->prepare("
                SELECT COALESCE(SUM(quantity), 0) as total_qty 
                FROM cart 
                WHERE product_id = ? AND user_id = ?
            ");
            $stmt->execute([$product_id, $user_id]);
            $current_qty = (int)$stmt->fetchColumn();
            
            if ($current_qty + $quantity > $product['stock']) {
                set_message('error', 'Недостаточно товара на складе (доступно: ' . $product['stock'] . ')');
                break;
            }
            
            // Проверяем, есть ли товар уже в корзине
            $stmt = $pdo->prepare("SELECT id, quantity FROM cart WHERE product_id = ? AND user_id = ?");
            $stmt->execute([$product_id, $user_id]);
            $cart_item = $stmt->fetch();
            
            if ($cart_item) {
                // Обновляем количество
                $stmt = $pdo->prepare("UPDATE cart SET quantity = quantity + ? WHERE id = ?");
                $stmt->execute([$quantity, $cart_item['id']]);
                set_message('success', 'Товар добавлен в корзину');
            } else {
                // Добавляем новый товар
                $stmt = $pdo->prepare("INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, ?)");
                $stmt->execute([$user_id, $product_id, $quantity]);
                set_message('success', 'Товар добавлен в корзину');
            }
            
        } catch (PDOException $e) {
            error_log("Cart add error: " . $e->getMessage());
            set_message('error', 'Ошибка при добавлении товара');
        }
        break;
        
    case 'update':
        $cart_id = (int)($_POST['cart_id'] ?? $_GET['cart_id'] ?? 0);
        $quantity = max(0, (int)($_POST['quantity'] ?? $_GET['quantity'] ?? 0));
        
        if ($cart_id <= 0) {
            set_message('error', 'Неверный ID корзины');
            break;
        }
        
        try {
            if ($quantity <= 0) {
                // Удаляем товар
                $stmt = $pdo->prepare("DELETE FROM cart WHERE id = ? AND user_id = ?");
                $stmt->execute([$cart_id, $user_id]);
                set_message('success', 'Товар удалён из корзины');
            } else {
                // Проверяем наличие
                $stmt = $pdo->prepare("
                    SELECT c.id, p.stock 
                    FROM cart c 
                    JOIN products p ON c.product_id = p.id 
                    WHERE c.id = ? AND c.user_id = ?
                ");
                $stmt->execute([$cart_id, $user_id]);
                $item = $stmt->fetch();
                
                if (!$item) {
                    set_message('error', 'Товар не найден в корзине');
                    break;
                }
                
                if ($quantity > $item['stock']) {
                    set_message('error', 'Недостаточно товара на складе');
                    break;
                }
                
                // Обновляем количество
                $stmt = $pdo->prepare("UPDATE cart SET quantity = ? WHERE id = ? AND user_id = ?");
                $stmt->execute([$quantity, $cart_id, $user_id]);
                set_message('success', 'Количество обновлено');
            }
        } catch (PDOException $e) {
            error_log("Cart update error: " . $e->getMessage());
            set_message('error', 'Ошибка при обновлении корзины');
        }
        break;
        
    case 'remove':
        $cart_id = (int)($_POST['cart_id'] ?? $_GET['cart_id'] ?? 0);
        
        if ($cart_id <= 0) {
            set_message('error', 'Неверный ID корзины');
            break;
        }
        
        try {
            $stmt = $pdo->prepare("DELETE FROM cart WHERE id = ? AND user_id = ?");
            $stmt->execute([$cart_id, $user_id]);
            
            if ($stmt->rowCount() > 0) {
                set_message('success', 'Товар удалён из корзины');
            } else {
                set_message('error', 'Товар не найден в корзине');
            }
        } catch (PDOException $e) {
            error_log("Cart remove error: " . $e->getMessage());
            set_message('error', 'Ошибка при удалении товара');
        }
        break;
        
    case 'clear':
        try {
            $stmt = $pdo->prepare("DELETE FROM cart WHERE user_id = ?");
            $stmt->execute([$user_id]);
            set_message('success', 'Корзина очищена');
        } catch (PDOException $e) {
            error_log("Cart clear error: " . $e->getMessage());
            set_message('error', 'Ошибка при очистке корзины');
        }
        break;
        
    default:
        set_message('error', 'Неизвестное действие');
}

// Возвращаемся на предыдущую страницу или в корзину
$referer = $_SERVER['HTTP_REFERER'] ?? '/cart.php';

// Если это AJAX запрос
if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && 
    strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
    header('Content-Type: application/json');
    echo json_encode([
        'success' => true,
        'cart_count' => get_cart_count()
    ]);
    exit;
}

redirect($referer);
exit;
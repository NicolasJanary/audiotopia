<?php
// checkout.php - Оформление заказа

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/functions.php';

// Проверяем авторизацию
if (!isset($_SESSION['user_id'])) {
    header("Location: /login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Получаем товары из корзины
$stmt = $pdo->prepare("
    SELECT c.*, p.name, p.price, p.discount, p.stock
    FROM cart c
    JOIN products p ON c.product_id = p.id
    WHERE c.user_id = ?
");
$stmt->execute([$user_id]);
$cart_items = $stmt->fetchAll();

if (empty($cart_items)) {
    header("Location: /cart.php");
    exit;
}

// Считаем общую сумму
$total = 0;
foreach ($cart_items as $item) {
    $price = $item['price'];
    if ($item['discount'] > 0) {
        $price = $price * (1 - $item['discount'] / 100);
    }
    $total += $price * $item['quantity'];
}

// Обработка формы
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $pdo->beginTransaction();
        
        // Создаем заказ
        $stmt = $pdo->prepare("
            INSERT INTO orders (user_id, total_amount, status) 
            VALUES (?, ?, 'new')
        ");
        $stmt->execute([$user_id, $total]);
        $order_id = $pdo->lastInsertId();
        
        // Добавляем товары в заказ
        foreach ($cart_items as $item) {
            $price = $item['price'];
            if ($item['discount'] > 0) {
                $price = $price * (1 - $item['discount'] / 100);
            }
            
            $stmt = $pdo->prepare("
                INSERT INTO order_items (order_id, product_id, quantity, price_at_purchase) 
                VALUES (?, ?, ?, ?)
            ");
            $stmt->execute([$order_id, $item['product_id'], $item['quantity'], $price]);
            
            // Уменьшаем остаток на складе
            $stmt = $pdo->prepare("UPDATE products SET stock = stock - ? WHERE id = ?");
            $stmt->execute([$item['quantity'], $item['product_id']]);
        }
        
        // Очищаем корзину
        $stmt = $pdo->prepare("DELETE FROM cart WHERE user_id = ?");
        $stmt->execute([$user_id]);
        
        $pdo->commit();
        
        set_message('success', '✅ Заказ #' . $order_id . ' успешно оформлен!');
        header("Location: /users.php");
        exit;
        
    } catch (Exception $e) {
        $pdo->rollBack();
        $error = 'Ошибка при оформлении заказа: ' . $e->getMessage();
    }
}

$page_title = 'Оформление заказа';
include_header($page_title);
?>

<h1 class="page-title">🛒 Оформление заказа</h1>

<?php if (isset($error)): ?>
    <div style="background:#f8d7da;color:#721c24;padding:15px;border-radius:8px;margin-bottom:20px;">
        <?= $error ?>
    </div>
<?php endif; ?>

<div style="max-width:800px;margin:0 auto;">
    <div style="background:white;padding:30px;border-radius:12px;box-shadow:var(--shadow);margin-bottom:30px;">
        <h3 style="margin-bottom:20px;">📦 Товары в заказе:</h3>
        
        <?php foreach ($cart_items as $item): ?>
            <div style="display:flex;justify-content:space-between;padding:15px 0;border-bottom:1px solid var(--border-color);">
                <div>
                    <strong><?= clean($item['name']) ?></strong><br>
                    <span style="color:var(--text-light);font-size:14px;">
                        <?= $item['quantity'] ?> шт. × <?= format_price($item['price']) ?>
                    </span>
                </div>
                <div style="font-weight:600;">
                    <?php 
                    $price = $item['price'];
                    if ($item['discount'] > 0) {
                        $price = $price * (1 - $item['discount'] / 100);
                    }
                    echo format_price($price * $item['quantity']);
                    ?>
                </div>
            </div>
        <?php endforeach; ?>
        
        <div style="margin-top:20px;padding-top:20px;border-top:2px solid var(--border-color);text-align:right;">
            <div style="font-size:24px;font-weight:700;color:var(--primary-color);">
                Итого: <?= format_price($total) ?>
            </div>
        </div>
    </div>
    
    <form method="POST">
        <div style="background:white;padding:30px;border-radius:12px;box-shadow:var(--shadow);">
            <h3 style="margin-bottom:20px;">📋 Подтверждение заказа</h3>
            <p style="color:var(--text-light);margin-bottom:20px;">
                Нажмите кнопку ниже для подтверждения заказа. Товары будут зарезервированы на складе.
            </p>
            
            <div style="display:flex;gap:15px;">
                <a href="/cart.php" class="btn btn-secondary" style="flex:1;">← Назад в корзину</a>
                <button type="submit" class="btn" style="flex:1;">✅ Подтвердить заказ</button>
            </div>
        </div>
    </form>
</div>

<?php include_footer(); ?>
<?php
// cart.php - Корзина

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
try {
    $stmt = $pdo->prepare("
        SELECT c.*, p.name, p.price, p.discount, p.image_url, p.stock
        FROM cart c
        JOIN products p ON c.product_id = p.id
        WHERE c.user_id = ?
    ");
    $stmt->execute([$user_id]);
    $cart_items = $stmt->fetchAll();
} catch (PDOException $e) {
    $cart_items = [];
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

$page_title = 'Корзина';
include_header($page_title);
?>

<h1 class="page-title">🛒 Ваша корзина</h1>

<?php if (!empty($cart_items)): ?>
    <div class="cart-container">
        <div class="cart-items">
            <?php foreach ($cart_items as $item): ?>
                <?php 
                $item_price = $item['price'];
                if ($item['discount'] > 0) {
                    $item_price = $item_price * (1 - $item['discount'] / 100);
                }
                $item_total = $item_price * $item['quantity'];
                ?>
                <div class="cart-item">
                    <div style="display:flex;align-items:center;gap:20px;flex:1;">
                        <?php if (!empty($item['image_url'])): ?>
                            <img src="<?= clean($item['image_url']) ?>" 
                                 alt="<?= clean($item['name']) ?>" 
                                 style="width:80px;height:80px;object-fit:cover;border-radius:8px;">
                        <?php else: ?>
                            <div style="width:80px;height:80px;background:var(--bg-light);border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:30px;">
                                🎵
                            </div>
                        <?php endif; ?>
                        
                        <div class="cart-item-info" style="flex:1;">
                            <h4><?= clean($item['name']) ?></h4>
                            <p>Цена: <?= format_price($item_price) ?></p>
                            <?php if ($item['stock'] < $item['quantity']): ?>
                                <p style="color:#d63031;font-size:12px;">⚠️ На складе только <?= $item['stock'] ?> шт.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div style="display:flex;align-items:center;gap:20px;">
                        <div style="display:flex;align-items:center;gap:10px;">
                            <form method="POST" action="/cart_handler.php" style="display:inline;">
                                <input type="hidden" name="action" value="update">
                                <input type="hidden" name="cart_id" value="<?= $item['id'] ?>">
                                <input type="hidden" name="quantity" value="<?= $item['quantity'] - 1 ?>">
                                <button type="submit" class="btn-small" <?= $item['quantity'] <= 1 ? 'disabled' : '' ?>>−</button>
                            </form>
                            
                            <span style="font-weight:600;min-width:30px;text-align:center;"><?= $item['quantity'] ?></span>
                            
                            <form method="POST" action="/cart_handler.php" style="display:inline;">
                                <input type="hidden" name="action" value="update">
                                <input type="hidden" name="cart_id" value="<?= $item['id'] ?>">
                                <input type="hidden" name="quantity" value="<?= $item['quantity'] + 1 ?>">
                                <button type="submit" class="btn-small" <?= $item['quantity'] >= $item['stock'] ? 'disabled' : '' ?>>+</button>
                            </form>
                        </div>
                        
                        <div class="cart-item-total">
                            <?= format_price($item_total) ?>
                        </div>
                        
                        <form method="POST" action="/cart_handler.php" style="margin-left:10px;">
                            <input type="hidden" name="action" value="remove">
                            <input type="hidden" name="cart_id" value="<?= $item['id'] ?>">
                            <button type="submit" class="btn-small btn-delete">✕</button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        
        <div class="cart-summary">
            <div style="font-size:18px;margin-bottom:10px;">
                Промежуточная сумма: <strong><?= format_price($total) ?></strong>
            </div>
            <div class="cart-total">
                Итого: <?= format_price($total) ?>
            </div>
            <form method="POST" action="/checkout.php" style="margin-top:20px;">
                <button type="submit" class="btn">🛒 Оформить заказ</button>
            </form>
            <a href="/catalog.php" style="display:block;margin-top:15px;color:var(--primary-color);font-weight:500;">
                ← Продолжить покупки
            </a>
        </div>
    </div>
<?php else: ?>
    <div class="cart-empty">
        <div class="cart-empty-icon">🛒</div>
        <h2>Ваша корзина пуста</h2>
        <p>Добавьте товары из каталога</p>
        <a href="/catalog.php" class="btn" style="display:inline-block;width:auto;padding:12px 30px;">
            Перейти в каталог
        </a>
    </div>
<?php endif; ?>

<?php include_footer(); ?>
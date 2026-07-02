<?php
// users.php - Личный кабинет пользователя
require_once __DIR__ . '/functions.php';

// Проверяем авторизацию
if (!is_logged_in()) {
    redirect('/login.php');
    exit;
}

// ✅ Используем get_logged_user вместо get_current_user
$user = get_logged_user();

if (!$user || !is_array($user)) {
    set_message('error', 'Ошибка загрузки данных пользователя. Попробуйте войти заново.');
    redirect('/login.php');
    exit;
}

$user_id = $user['id'];

// Получаем заказы
try {
    $stmt = $pdo->prepare("
        SELECT o.*, COUNT(oi.id) as items_count
        FROM orders o
        LEFT JOIN order_items oi ON o.id = oi.order_id
        WHERE o.user_id = ?
        GROUP BY o.id
        ORDER BY o.created_at DESC
        LIMIT 10
    ");
    $stmt->execute([$user_id]);
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $orders = [];
    error_log("Error loading orders: " . $e->getMessage());
}

// Считаем статистику
$favorites_count = get_favorites_count();
$cart_count = get_cart_count();

$page_title = 'Личный кабинет';
include_header($page_title);

?>

<div class="user-profile-header">
    <div class="user-avatar">
        <?= mb_substr($user['first_name'], 0, 1) ?>
    </div>
    <div class="user-info">
        <h2><?= clean($user['first_name']) . ' ' . clean($user['last_name']) ?></h2>
        <p><?= clean($user['email']) ?></p>
        <?php if (!empty($user['phone'])): ?>
            <p><?= clean($user['phone']) ?></p>
        <?php endif; ?>
    </div>
</div>

<div class="user-dashboard">
    <div class="user-menu">
        <a href="#orders" class="user-menu-item active">📋 Мои заказы</a>
        <a href="/favorites.php" class="user-menu-item">
            ❤️ Избранное 
            <?php if ($favorites_count > 0): ?>
                <span style="background: var(--primary-color); color: white; padding: 2px 8px; border-radius: 10px; font-size: 12px; margin-left: 5px;">
                    <?= $favorites_count ?>
                </span>
            <?php endif; ?>
        </a>
        <a href="/cart.php" class="user-menu-item">
            🛒 Корзина
            <?php if ($cart_count > 0): ?>
                <span style="background: var(--primary-color); color: white; padding: 2px 8px; border-radius: 10px; font-size: 12px; margin-left: 5px;">
                    <?= $cart_count ?>
                </span>
            <?php endif; ?>
        </a>
        <a href="#profile" class="user-menu-item">⚙️ Настройки</a>
        <a href="/logout.php" class="user-menu-item" style="color: #d63031;">🚪 Выйти</a>
    </div>

    <div class="user-content">
        <div class="user-section" id="orders">
            <h3>📋 Мои заказы</h3>
            
            <?php if (!empty($orders)): ?>
                <?php foreach ($orders as $order): ?>
                    <div class="order-card">
                        <div class="order-header">
                            <div>
                                <strong>Заказ #<?= $order['id'] ?></strong>
                                <span style="color: var(--text-light); margin-left: 15px;">
                                    <?= date('d.m.Y H:i', strtotime($order['created_at'])) ?>
                                </span>
                            </div>
                            <span class="order-status status-<?= htmlspecialchars($order['status']) ?>">
                                <?php
                                $status_names = [
                                    'new' => 'Новый',
                                    'processing' => 'Обрабатывается',
                                    'completed' => 'Выполнен',
                                    'cancelled' => 'Отменён'
                                ];
                                echo $status_names[$order['status']] ?? 'Новый';
                                ?>
                            </span>
                        </div>
                        <div style="color: var(--text-light); font-size: 14px;">
                            Товаров: <?= $order['items_count'] ?? 0 ?> | 
                            Сумма: <?= format_price($order['total_amount']) ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p style="color: var(--text-light); text-align: center; padding: 40px;">
                    У вас пока нет заказов. 
                    <a href="/catalog.php" style="color: var(--primary-color); font-weight: 600;">
                        Перейти к покупкам →
                    </a>
                </p>
            <?php endif; ?>
        </div>

       <div class="user-section" id="profile" style="margin-top: 40px;">
    <h3>⚙️ Настройки профиля</h3>
    <form method="POST" action="/profile_update.php">
        <!-- ✅ ДОБАВЬТЕ ЭТУ СТРОКУ -->
        <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
        
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
            <div class="form-group">
                <label>Имя</label>
                <input type="text" name="first_name" value="<?= clean($user['first_name'] ?? '') ?>" required>
            </div>
            <div class="form-group">
                <label>Фамилия</label>
                <input type="text" name="last_name" value="<?= clean($user['last_name'] ?? '') ?>" required>
            </div>
            <div class="form-group">
                <label>Email</label>
                <input type="email" name="email" value="<?= clean($user['email'] ?? '') ?>" required>
            </div>
            <div class="form-group">
                <label>Телефон</label>
                <input type="tel" name="phone" value="<?= clean($user['phone'] ?? '') ?>">
            </div>
        </div>
        <button type="submit" class="btn" style="margin-top: 20px;">Сохранить изменения</button>
            </form>
        </div>
    </div>
</div>

<?php include_footer(); ?>
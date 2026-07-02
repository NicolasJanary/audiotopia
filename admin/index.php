<?php
/**
 * admin/index.php - Главная страница админ-панели
 */

require_once __DIR__ . '/../functions.php';

// Проверяем авторизацию И права администратора
require_admin();

// Получаем статистику
try {
    // Всего товаров
    $stmt = $pdo->query("SELECT COUNT(*) FROM products");
    $total_products = (int)$stmt->fetchColumn();
    
    // Всего заказов
    $stmt = $pdo->query("SELECT COUNT(*) FROM orders");
    $total_orders = (int)$stmt->fetchColumn();
    
    // Новые заказы
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE status = 'new'");
    $stmt->execute();
    $new_orders = (int)$stmt->fetchColumn();
    
    // Всего пользователей
    $stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'user'");
    $total_users = (int)$stmt->fetchColumn();
    
    // Общая выручка
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE status != 'cancelled'");
    $stmt->execute();
    $total_revenue = (float)$stmt->fetchColumn();
    
    // Последние заказы
    $stmt = $pdo->prepare("
        SELECT o.*, u.first_name, u.last_name, u.email 
        FROM orders o 
        LEFT JOIN users u ON o.user_id = u.id 
        ORDER BY o.created_at DESC 
        LIMIT 10
    ");
    $stmt->execute();
    $recent_orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Популярные товары (по количеству в заказах)
    $stmt = $pdo->prepare("
        SELECT p.name, p.price, SUM(oi.quantity) as total_sold 
        FROM order_items oi 
        JOIN products p ON oi.product_id = p.id 
        GROUP BY oi.product_id 
        ORDER BY total_sold DESC 
        LIMIT 5
    ");
    $stmt->execute();
    $top_products = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    error_log("Admin dashboard error: " . $e->getMessage());
    $total_products = 0;
    $total_orders = 0;
    $new_orders = 0;
    $total_users = 0;
    $total_revenue = 0;
    $recent_orders = [];
    $top_products = [];
}

$page_title = 'Админ-панель';

// Не используем include_header, так как у админки свой layout
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Админ-панель — Аудиотопия</title>
    <link rel="stylesheet" href="/assets/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        .admin-body {
            background: #f5f6fa;
            min-height: 100vh;
        }
        .admin-layout {
            display: grid;
            grid-template-columns: 260px 1fr;
            min-height: 100vh;
        }
        .admin-sidebar {
            background: #1a1a2e;
            color: white;
            padding: 30px 0;
        }
        .admin-logo {
            padding: 0 25px 30px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            margin-bottom: 20px;
        }
        .admin-logo h2 {
            font-size: 20px;
            margin: 0;
        }
        .admin-logo span {
            color: #e94560;
        }
        .admin-menu {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        .admin-menu li {
            margin: 5px 0;
        }
        .admin-menu a {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 25px;
            color: rgba(255,255,255,0.7);
            text-decoration: none;
            transition: 0.3s;
        }
        .admin-menu a:hover,
        .admin-menu a.active {
            background: rgba(233, 69, 96, 0.2);
            color: white;
            border-left: 3px solid #e94560;
        }
        .admin-main {
            padding: 30px;
        }
        .admin-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }
        .admin-header h1 {
            margin: 0;
            font-size: 28px;
            color: #2d3436;
        }
        .admin-user {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        .admin-user-info {
            text-align: right;
        }
        .admin-user-name {
            font-weight: 600;
            color: #2d3436;
        }
        .admin-user-role {
            font-size: 12px;
            color: #636e72;
        }
        .admin-avatar {
            width: 45px;
            height: 45px;
            background: #e94560;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 700;
            font-size: 18px;
        }
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }
        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        .stat-card-icon {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            margin-bottom: 15px;
        }
        .stat-card-icon.blue { background: #74b9ff; }
        .stat-card-icon.green { background: #00b894; }
        .stat-card-icon.orange { background: #fdcb6e; }
        .stat-card-icon.purple { background: #a29bfe; }
        .stat-value {
            font-size: 28px;
            font-weight: 700;
            color: #2d3436;
            margin-bottom: 5px;
        }
        .stat-label {
            color: #636e72;
            font-size: 14px;
        }
        .admin-card {
            background: white;
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            margin-bottom: 30px;
        }
        .admin-card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 1px solid #dfe6e9;
        }
        .admin-card-title {
            font-size: 18px;
            font-weight: 600;
            color: #2d3436;
            margin: 0;
        }
        .admin-btn {
            padding: 8px 20px;
            background: #e94560;
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 500;
            text-decoration: none;
            display: inline-block;
            transition: 0.3s;
        }
        .admin-btn:hover {
            background: #c73e54;
        }
        .admin-btn-secondary {
            background: #636e72;
        }
        .admin-btn-secondary:hover {
            background: #2d3436;
        }
        .admin-table {
            width: 100%;
            border-collapse: collapse;
        }
        .admin-table th,
        .admin-table td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #dfe6e9;
        }
        .admin-table th {
            background: #f8f9fa;
            font-weight: 600;
            color: #636e72;
            font-size: 13px;
            text-transform: uppercase;
        }
        .admin-table tr:hover {
            background: #f8f9fa;
        }
        .status-badge {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        .status-new { background: #74b9ff; color: white; }
        .status-processing { background: #0984e3; color: white; }
        .status-completed { background: #00b894; color: white; }
        .status-cancelled { background: #d63031; color: white; }
        .action-btns {
            display: flex;
            gap: 8px;
        }
        .action-btn {
            width: 32px;
            height: 32px;
            border-radius: 6px;
            border: none;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: 0.3s;
        }
        .action-btn.edit {
            background: #fdcb6e;
            color: #2d3436;
        }
        .action-btn.delete {
            background: #ff7675;
            color: white;
        }
        .action-btn:hover {
            opacity: 0.8;
        }
        .two-columns {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 30px;
        }
        @media (max-width: 1200px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            .two-columns {
                grid-template-columns: 1fr;
            }
        }
        @media (max-width: 768px) {
            .admin-layout {
                grid-template-columns: 1fr;
            }
            .admin-sidebar {
                display: none;
            }
            .stats-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body class="admin-body">
    <div class="admin-layout">
        <!-- Боковое меню -->
        <aside class="admin-sidebar">
            <div class="admin-logo">
                <h2>◉ <span>Аудиотопия</span></h2>
                <small style="color: rgba(255,255,255,0.5);">Админ-панель</small>
            </div>
            <ul class="admin-menu">
                <li><a href="/admin/index.php" class="active">📊 Дашборд</a></li>
                <li><a href="/admin/products.php">📦 Товары</a></li>
                <li><a href="/admin/orders.php">🛒 Заказы</a></li>
                <li><a href="/admin/users.php">👥 Пользователи</a></li>
                <li><a href="/admin/categories.php">️ Категории</a></li>
                <li><a href="/admin/settings.php">⚙️ Настройки</a></li>
                <li><a href="/" style="margin-top: 20px; border-top: 1px solid rgba(255,255,255,0.1); padding-top: 20px;">🌐 На сайт</a></li>
                <li><a href="/logout.php" style="color: #ff7675;">🚪 Выйти</a></li>
            </ul>
        </aside>

        <!-- Основной контент -->
        <main class="admin-main">
            <!-- Шапка -->
            <div class="admin-header">
                <div>
                    <h1>Дашборд</h1>
                    <p style="color: #636e72; margin: 5px 0 0 0;">Обзор активности магазина</p>
                </div>
                <div class="admin-user">
                    <div class="admin-user-info">
                        <div class="admin-user-name"><?= clean($_SESSION['user_name'] ?? 'Администратор') ?></div>
                        <div class="admin-user-role">Администратор</div>
                    </div>
                    <div class="admin-avatar">
                        <?= mb_substr($_SESSION['user_name'] ?? 'A', 0, 1) ?>
                    </div>
                </div>
            </div>

            <!-- Статистика -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-card-icon blue">📦</div>
                    <div class="stat-value"><?= $total_products ?></div>
                    <div class="stat-label">Всего товаров</div>
                </div>
                <div class="stat-card">
                    <div class="stat-card-icon green">🛒</div>
                    <div class="stat-value"><?= $total_orders ?></div>
                    <div class="stat-label">Всего заказов</div>
                </div>
                <div class="stat-card">
                    <div class="stat-card-icon orange">⏳</div>
                    <div class="stat-value"><?= $new_orders ?></div>
                    <div class="stat-label">Новых заказов</div>
                </div>
                <div class="stat-card">
                    <div class="stat-card-icon purple">💰</div>
                    <div class="stat-value"><?= format_price($total_revenue) ?></div>
                    <div class="stat-label">Выручка</div>
                </div>
            </div>

            <!-- Два столбца -->
            <div class="two-columns">
                <!-- Последние заказы -->
                <div class="admin-card">
                    <div class="admin-card-header">
                        <h3 class="admin-card-title">Последние заказы</h3>
                        <a href="/admin/orders.php" class="admin-btn admin-btn-secondary">Все заказы</a>
                    </div>
                    <?php if (!empty($recent_orders)): ?>
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th>№ Заказа</th>
                                    <th>Клиент</th>
                                    <th>Сумма</th>
                                    <th>Статус</th>
                                    <th>Дата</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recent_orders as $order): ?>
                                    <tr>
                                        <td><strong>#<?= $order['id'] ?></strong></td>
                                        <td>
                                            <?php if ($order['first_name']): ?>
                                                <?= clean($order['first_name'] . ' ' . $order['last_name']) ?>
                                            <?php else: ?>
                                                <span style="color: #636e72;">Гость</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><strong><?= format_price($order['total_amount']) ?></strong></td>
                                        <td>
                                            <span class="status-badge status-<?= $order['status'] ?>">
                                                <?php
                                                $status_names = [
                                                    'new' => 'Новый',
                                                    'processing' => 'В работе',
                                                    'completed' => 'Выполнен',
                                                    'cancelled' => 'Отменён'
                                                ];
                                                echo $status_names[$order['status']] ?? $order['status'];
                                                ?>
                                            </span>
                                        </td>
                                        <td style="color: #636e72; font-size: 13px;">
                                            <?= date('d.m.Y', strtotime($order['created_at'])) ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <p style="text-align: center; color: #636e72; padding: 40px;">
                            Заказов пока нет
                        </p>
                    <?php endif; ?>
                </div>

                <!-- Популярные товары -->
                <div class="admin-card">
                    <div class="admin-card-header">
                        <h3 class="admin-card-title">Топ товаров</h3>
                    </div>
                    <?php if (!empty($top_products)): ?>
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th>Товар</th>
                                    <th>Продажи</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($top_products as $i => $product): ?>
                                    <tr>
                                        <td>
                                            <span style="font-weight: 600; color: #e94560; margin-right: 8px;">#<?= $i + 1 ?></span>
                                            <?= clean($product['name']) ?>
                                        </td>
                                        <td><strong><?= $product['total_sold'] ?> шт.</strong></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <p style="text-align: center; color: #636e72; padding: 40px;">
                            Нет данных о продажах
                        </p>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>
</body>
</html>
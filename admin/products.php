<?php
/**
 * admin/products.php - Управление товарами
 */

require_once __DIR__ . '/../functions.php';
require_admin();

// Удаление товара
if (isset($_GET['delete'])) {
    $product_id = (int)$_GET['delete'];
    try {
        $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
        $stmt->execute([$product_id]);
        header("Location: /admin/products.php?msg=deleted");
        exit;
    } catch (PDOException $e) {
        $error = 'Ошибка при удалении товара';
    }
}

// Получаем все товары
try {
    $stmt = $pdo->prepare("
        SELECT p.*, c.name as category_name 
        FROM products p 
        LEFT JOIN categories c ON p.category_id = c.id 
        ORDER BY p.created_at DESC
    ");
    $stmt->execute();
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $products = [];
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Товары — Админ-панель</title>
    <link rel="stylesheet" href="/assets/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        .admin-body { background: #f5f6fa; min-height: 100vh; }
        .admin-layout { display: grid; grid-template-columns: 260px 1fr; min-height: 100vh; }
        .admin-sidebar { background: #1a1a2e; color: white; padding: 30px 0; }
        .admin-logo { padding: 0 25px 30px; border-bottom: 1px solid rgba(255,255,255,0.1); margin-bottom: 20px; }
        .admin-logo h2 { font-size: 20px; margin: 0; }
        .admin-logo span { color: #e94560; }
        .admin-menu { list-style: none; padding: 0; margin: 0; }
        .admin-menu li { margin: 5px 0; }
        .admin-menu a { display: flex; align-items: center; gap: 12px; padding: 12px 25px; color: rgba(255,255,255,0.7); text-decoration: none; transition: 0.3s; }
        .admin-menu a:hover, .admin-menu a.active { background: rgba(233, 69, 96, 0.2); color: white; border-left: 3px solid #e94560; }
        .admin-main { padding: 30px; }
        .admin-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; }
        .admin-header h1 { margin: 0; font-size: 28px; color: #2d3436; }
        .admin-btn { padding: 10px 20px; background: #e94560; color: white; border: none; border-radius: 6px; cursor: pointer; font-weight: 500; text-decoration: none; display: inline-block; transition: 0.3s; }
        .admin-btn:hover { background: #c73e54; }
        .admin-card { background: white; border-radius: 12px; padding: 25px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .admin-table { width: 100%; border-collapse: collapse; }
        .admin-table th, .admin-table td { padding: 12px 15px; text-align: left; border-bottom: 1px solid #dfe6e9; }
        .admin-table th { background: #f8f9fa; font-weight: 600; color: #636e72; font-size: 13px; text-transform: uppercase; }
        .admin-table tr:hover { background: #f8f9fa; }
        .action-btns { display: flex; gap: 8px; }
        .action-btn { width: 32px; height: 32px; border-radius: 6px; border: none; cursor: pointer; display: flex; align-items: center; justify-content: center; transition: 0.3s; text-decoration: none; }
        .action-btn.edit { background: #fdcb6e; color: #2d3436; }
        .action-btn.delete { background: #ff7675; color: white; }
        .badge-hit { background: #fdcb6e; color: #2d3436; padding: 3px 8px; border-radius: 4px; font-size: 11px; font-weight: 600; }
        .alert { padding: 15px 20px; border-radius: 8px; margin-bottom: 20px; }
        .alert-success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
    </style>
</head>
<body class="admin-body">
    <div class="admin-layout">
        <aside class="admin-sidebar">
            <div class="admin-logo">
                <h2>◉ <span>Аудиотопия</span></h2>
                <small style="color: rgba(255,255,255,0.5);">Админ-панель</small>
            </div>
            <ul class="admin-menu">
                <li><a href="/admin/index.php">📊 Дашборд</a></li>
                <li><a href="/admin/products.php" class="active">📦 Товары</a></li>
                <li><a href="/admin/orders.php">🛒 Заказы</a></li>
                <li><a href="/admin/users.php">👥 Пользователи</a></li>
                <li><a href="/">🌐 На сайт</a></li>
                <li><a href="/logout.php" style="color: #ff7675;">🚪 Выйти</a></li>
            </ul>
        </aside>

        <main class="admin-main">
            <div class="admin-header">
                <h1>📦 Управление товарами</h1>
                <a href="/admin/add_product.php" class="admin-btn">+ Добавить товар</a>
            </div>

            <?php if (isset($_GET['msg']) && $_GET['msg'] === 'deleted'): ?>
                <div class="alert alert-success">✅ Товар успешно удалён</div>
            <?php endif; ?>

            <div class="admin-card">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Название</th>
                            <th>Категория</th>
                            <th>Цена</th>
                            <th>Остаток</th>
                            <th>Действия</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($products)): ?>
                            <?php foreach ($products as $product): ?>
                                <tr>
                                    <td>#<?= $product['id'] ?></td>
                                    <td>
                                        <?= clean($product['name']) ?>
                                        <?php if ($product['is_hit']): ?>
                                            <span class="badge-hit">ХИТ</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= clean($product['category_name'] ?? '—') ?></td>
                                    <td><strong><?= format_price($product['price']) ?></strong></td>
                                    <td><?= $product['stock'] ?> шт.</td>
                                    <td>
                                        <div class="action-btns">
                                            <a href="/admin/edit_product.php?id=<?= $product['id'] ?>" class="action-btn edit" title="Редактировать">✏️</a>
                                            <a href="/admin/products.php?delete=<?= $product['id'] ?>" class="action-btn delete" title="Удалить" onclick="return confirm('Удалить товар?')">🗑️</a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" style="text-align: center; padding: 40px; color: #636e72;">
                                    Товаров пока нет. <a href="/admin/add_product.php" style="color: #e94560;">Добавить первый товар</a>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>
</body>
</html>
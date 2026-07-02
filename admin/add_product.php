<?php
/**
 * admin/add_product.php - Добавление товара
 */

require_once __DIR__ . '/../functions.php';
require_admin();

$error = '';
$success = '';

// Получаем категории
try {
    $stmt = $pdo->query("SELECT * FROM categories ORDER BY name");
    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $categories = [];
}

// Обработка формы
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $price = (float)($_POST['price'] ?? 0);
    $category_id = (int)($_POST['category_id'] ?? 0);
    $brand = trim($_POST['brand'] ?? '');
    $stock = (int)($_POST['stock'] ?? 0);
    $discount = (int)($_POST['discount'] ?? 0);
    $image_url = trim($_POST['image_url'] ?? '');
    $is_hit = isset($_POST['is_hit']) ? 1 : 0;

    if (empty($name) || $price <= 0 || $category_id <= 0) {
        $error = 'Заполните все обязательные поля';
    } else {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO products (name, description, price, category_id, brand, stock, discount, image_url, is_hit) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$name, $description, $price, $category_id, $brand, $stock, $discount, $image_url, $is_hit]);
            
            header("Location: /admin/products.php?msg=added");
            exit;
        } catch (PDOException $e) {
            $error = 'Ошибка при добавлении товара: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Добавить товар — Админ-панель</title>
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
        .admin-btn-secondary { background: #636e72; }
        .admin-btn-secondary:hover { background: #2d3436; }
        .admin-card { background: white; border-radius: 12px; padding: 30px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); max-width: 800px; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: 500; color: #2d3436; }
        .form-group input, .form-group textarea, .form-group select { width: 100%; padding: 12px 15px; border: 1px solid #dfe6e9; border-radius: 8px; font-size: 14px; }
        .form-group input:focus, .form-group textarea:focus, .form-group select:focus { outline: none; border-color: #e94560; }
        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        .checkbox-group { display: flex; align-items: center; gap: 10px; }
        .checkbox-group input { width: auto; }
        .alert { padding: 15px 20px; border-radius: 8px; margin-bottom: 20px; }
        .alert-error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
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
                <h1>➕ Добавить товар</h1>
                <a href="/admin/products.php" class="admin-btn admin-btn-secondary">← Назад к товарам</a>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-error"><?= $error ?></div>
            <?php endif; ?>

            <div class="admin-card">
                <form method="POST">
                    <div class="form-group">
                        <label>Название товара *</label>
                        <input type="text" name="name" required placeholder="Например: Pink Floyd — The Dark Side of the Moon">
                    </div>

                    <div class="form-group">
                        <label>Описание</label>
                        <textarea name="description" rows="4" placeholder="Описание товара..."></textarea>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label>Цена (₽) *</label>
                            <input type="number" name="price" required min="0" step="0.01" placeholder="0.00">
                        </div>
                        <div class="form-group">
                            <label>Категория *</label>
                            <select name="category_id" required>
                                <option value="">Выберите категорию</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?= $cat['id'] ?>"><?= clean($cat['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label>Бренд</label>
                            <input type="text" name="brand" placeholder="Например: Sony">
                        </div>
                        <div class="form-group">
                            <label>Остаток на складе</label>
                            <input type="number" name="stock" min="0" value="0">
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label>Скидка (%)</label>
                            <input type="number" name="discount" min="0" max="100" value="0">
                        </div>
                        <div class="form-group">
                            <label>URL изображения</label>
                            <input type="url" name="image_url" placeholder="https://example.com/image.jpg">
                        </div>
                    </div>

                    <div class="form-group">
                        <div class="checkbox-group">
                            <input type="checkbox" name="is_hit" id="is_hit">
                            <label for="is_hit" style="margin: 0;">Отметить как "Хит продаж"</label>
                        </div>
                    </div>

                    <div style="display: flex; gap: 15px; margin-top: 30px;">
                        <button type="submit" class="admin-btn">💾 Сохранить товар</button>
                        <a href="/admin/products.php" class="admin-btn admin-btn-secondary">Отмена</a>
                    </div>
                </form>
            </div>
        </main>
    </div>
</body>
</html>
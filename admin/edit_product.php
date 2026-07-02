<?php
require_once __DIR__ . '/../functions.php';
require_admin();

$productId = (int)($_GET['id'] ?? 0);
$error = '';
$success = '';

// Загружаем товар
$stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
$stmt->execute([$productId]);
$product = $stmt->fetch();

if (!$product) {
    set_message('error', 'Товар не найден');
    redirect('/admin/products.php');
}

// Загружаем категории
$categories = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);

// Обработка сохранения
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = 'Ошибка безопасности';
    } else {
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
            $error = 'Заполните обязательные поля';
        } else {
            try {
                $stmt = $pdo->prepare("
                    UPDATE products SET 
                    name=?, description=?, price=?, category_id=?, brand=?, 
                    stock=?, discount=?, image_url=?, is_hit=? 
                    WHERE id=?
                ");
                $stmt->execute([$name, $description, $price, $category_id, $brand, $stock, $discount, $image_url, $is_hit, $productId]);
                set_message('success', 'Товар обновлён');
                redirect('/admin/products.php');
            } catch (PDOException $e) {
                $error = 'Ошибка базы данных: ' . $e->getMessage();
            }
        }
    }
}

$csrf_token = generate_csrf_token();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Редактирование — Админ-панель</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        /* Те же стили, что и в admin/index.php */
        body{font-family:'Inter',sans-serif;background:#f5f6fa;margin:0;}
        .admin-layout{display:grid;grid-template-columns:260px 1fr;min-height:100vh;}
        .admin-sidebar{background:#1a1a2e;color:white;padding:30px 0;}
        .admin-logo{padding:0 25px 30px;border-bottom:1px solid rgba(255,255,255,0.1);margin-bottom:20px;}
        .admin-logo h2{margin:0;font-size:20px;}
        .admin-logo span{color:#e94560;}
        .admin-menu{list-style:none;padding:0;margin:0;}
        .admin-menu li{margin:5px 0;}
        .admin-menu a{display:flex;align-items:center;gap:12px;padding:12px 25px;color:rgba(255,255,255,0.7);text-decoration:none;transition:0.3s;}
        .admin-menu a:hover,.admin-menu a.active{background:rgba(233,69,96,0.2);color:white;border-left:3px solid #e94560;}
        .admin-main{padding:30px;}
        .admin-header{display:flex;justify-content:space-between;align-items:center;margin-bottom:30px;}
        .admin-header h1{margin:0;font-size:28px;color:#2d3436;}
        .admin-card{background:white;border-radius:12px;padding:30px;box-shadow:0 2px 10px rgba(0,0,0,0.05);}
        .form-group{margin-bottom:20px;}
        .form-group label{display:block;margin-bottom:8px;font-weight:500;}
        .form-group input,.form-group textarea,.form-group select{width:100%;padding:12px;border:1px solid #dfe6e9;border-radius:8px;font-size:14px;}
        .form-row{display:grid;grid-template-columns:1fr 1fr;gap:20px;}
        .btn{padding:12px 24px;background:#e94560;color:white;border:none;border-radius:8px;cursor:pointer;font-weight:500;}
        .btn:hover{background:#c73e54;}
        .btn-secondary{background:#636e72;}
        .btn-secondary:hover{background:#2d3436;}
        .alert{padding:15px;border-radius:8px;margin-bottom:20px;}
        .alert-error{background:#f8d7da;color:#721c24;}
    </style>
</head>
<body>
    <div class="admin-layout">
        <!-- ⬇️ ВСТАВЬТЕ СЮДА УНИВЕРСАЛЬНОЕ МЕНЮ (см. Шаг 6) -->
        <aside class="admin-sidebar">
            <div class="admin-logo"><h2>◉ <span>Аудиотопия</span></h2><small style="color:rgba(255,255,255,0.5)">Админ-панель</small></div>
            <ul class="admin-menu">
                <li><a href="/admin/index.php">📊 Дашборд</a></li>
                <li><a href="/admin/products.php" class="active">📦 Товары</a></li>
                <li><a href="/admin/orders.php">🛒 Заказы</a></li>
                <li><a href="/admin/users.php">👥 Пользователи</a></li>
                <li><a href="/admin/settings.php">⚙️ Настройки</a></li>
                <li><a href="/">🌐 На сайт</a></li>
                <li><a href="/logout.php" style="color:#ff7675;">🚪 Выйти</a></li>
            </ul>
        </aside>

        <main class="admin-main">
            <div class="admin-header">
                <h1>✏️ Редактировать товар</h1>
                <a href="/admin/products.php" class="btn btn-secondary">← Назад</a>
            </div>

            <?php if ($error): ?><div class="alert alert-error"><?= $error ?></div><?php endif; ?>

            <div class="admin-card">
                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                    <div class="form-group">
                        <label>Название *</label>
                        <input type="text" name="name" value="<?= htmlspecialchars($product['name']) ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Описание</label>
                        <textarea name="description" rows="4"><?= htmlspecialchars($product['description']) ?></textarea>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Цена (₽) *</label>
                            <input type="number" name="price" step="0.01" value="<?= $product['price'] ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Категория *</label>
                            <select name="category_id" required>
                                <option value="">Выберите</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?= $cat['id'] ?>" <?= $cat['id'] == $product['category_id'] ? 'selected' : '' ?>><?= htmlspecialchars($cat['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Бренд</label>
                            <input type="text" name="brand" value="<?= htmlspecialchars($product['brand']) ?>">
                        </div>
                        <div class="form-group">
                            <label>Остаток</label>
                            <input type="number" name="stock" value="<?= $product['stock'] ?>">
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Скидка (%)</label>
                            <input type="number" name="discount" min="0" max="100" value="<?= $product['discount'] ?>">
                        </div>
                        <div class="form-group">
                            <label>URL изображения</label>
                            <input type="url" name="image_url" value="<?= htmlspecialchars($product['image_url']) ?>">
                        </div>
                    </div>
                    <div class="form-group">
                        <label><input type="checkbox" name="is_hit" <?= $product['is_hit'] ? 'checked' : '' ?>> Отметить как "Хит продаж"</label>
                    </div>
                    <button type="submit" class="btn">💾 Сохранить изменения</button>
                </form>
            </div>
        </main>
    </div>
</body>
</html>
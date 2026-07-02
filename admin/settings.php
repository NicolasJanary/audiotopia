<?php
require_once __DIR__ . '/../functions.php';
require_admin();

// Загрузка текущих настроек
$settingsStmt = $pdo->query("SELECT `key`, `value` FROM settings");
$settings = [];
while ($row = $settingsStmt->fetch(PDO::FETCH_ASSOC)) {
    $settings[$row['key']] = $row['value'];
}

// Сохранение
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (verify_csrf_token($_POST['csrf_token'] ?? '')) {
        foreach (['site_name', 'admin_email', 'maintenance_mode'] as $key) {
            $value = $_POST[$key] ?? '';
            if ($key === 'maintenance_mode') $value = $value ? '1' : '0';
            
            $stmt = $pdo->prepare("INSERT INTO settings (`key`, `value`) VALUES (?, ?) ON DUPLICATE KEY UPDATE `value`=?");
            $stmt->execute([$key, $value, $value]);
        }
        set_message('success', 'Настройки сохранены');
        header("Location: /admin/settings.php");
        exit;
    }
}
$csrf_token = generate_csrf_token();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Настройки — Админ-панель</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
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
        .admin-card{background:white;border-radius:12px;padding:30px;box-shadow:0 2px 10px rgba(0,0,0,0.05);max-width:800px;}
        .form-group{margin-bottom:20px;}
        .form-group label{display:block;margin-bottom:8px;font-weight:500;}
        .form-group input{width:100%;padding:12px;border:1px solid #dfe6e9;border-radius:8px;}
        .btn{padding:12px 24px;background:#e94560;color:white;border:none;border-radius:8px;cursor:pointer;font-weight:500;}
        .btn:hover{background:#c73e54;}
        .checkbox-row{display:flex;align-items:center;gap:10px;}
        .checkbox-row input{width:auto;}
    </style>
</head>
<body>
    <div class="admin-layout">
        <aside class="admin-sidebar">
            <div class="admin-logo"><h2>◉ <span>Аудиотопия</span></h2><small style="color:rgba(255,255,255,0.5)">Админ-панель</small></div>
            <ul class="admin-menu">
                <li><a href="/admin/index.php">📊 Дашборд</a></li>
                <li><a href="/admin/products.php">📦 Товары</a></li>
                <li><a href="/admin/orders.php">🛒 Заказы</a></li>
                <li><a href="/admin/users.php">👥 Пользователи</a></li>
                <li><a href="/admin/settings.php" class="active">⚙️ Настройки</a></li>
                <li><a href="/">🌐 На сайт</a></li>
                <li><a href="/logout.php" style="color:#ff7675;">🚪 Выйти</a></li>
            </ul>
        </aside>

        <main class="admin-main">
            <div class="admin-header"><h1>⚙️ Настройки сайта</h1></div>
            <div class="admin-card">
                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                    <div class="form-group">
                        <label>Название сайта</label>
                        <input type="text" name="site_name" value="<?= htmlspecialchars($settings['site_name'] ?? 'Аудиотопия') ?>">
                    </div>
                    <div class="form-group">
                        <label>Email администратора</label>
                        <input type="email" name="admin_email" value="<?= htmlspecialchars($settings['admin_email'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <div class="checkbox-row">
                            <input type="checkbox" name="maintenance_mode" id="maint" <?= ($settings['maintenance_mode'] ?? '0') == '1' ? 'checked' : '' ?>>
                            <label for="maint" style="margin:0;">Режим обслуживания (сайт недоступен для гостей)</label>
                        </div>
                    </div>
                    <button type="submit" class="btn">💾 Сохранить настройки</button>
                </form>
            </div>
        </main>
    </div>
</body>
</html>
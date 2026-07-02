<?php
require_once __DIR__ . '/../functions.php';
require_admin();

// Обновление статуса
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    if (verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $orderId = (int)$_POST['order_id'];
        $newStatus = $_POST['status'];
        $valid = ['new','processing','completed','cancelled'];
        if (in_array($newStatus, $valid)) {
            $stmt = $pdo->prepare("UPDATE orders SET status=? WHERE id=?");
            $stmt->execute([$newStatus, $orderId]);
            set_message('success', 'Статус обновлён');
            header("Location: /admin/orders.php");
            exit;
        }
    }
}

// Фильтры
$statusFilter = $_GET['status'] ?? '';
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 20;
$offset = ($page - 1) * $limit;

$where = $statusFilter ? "WHERE o.status = ?" : "";
$params = $statusFilter ? [$statusFilter] : [];

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM orders o $where");
$countStmt->execute($params);
$total = $countStmt->fetchColumn();
$totalPages = ceil($total / $limit);

$stmt = $pdo->prepare("
    SELECT o.*, u.first_name, u.last_name, u.email 
    FROM orders o 
    LEFT JOIN users u ON o.user_id = u.id 
    $where 
    ORDER BY o.created_at DESC 
    LIMIT ? OFFSET ?
");
$params[] = $limit;
$params[] = $offset;
$stmt->execute($params);
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
$csrf_token = generate_csrf_token();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Заказы — Админ-панель</title>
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
        .admin-card{background:white;border-radius:12px;padding:25px;box-shadow:0 2px 10px rgba(0,0,0,0.05);}
        .admin-table{width:100%;border-collapse:collapse;}
        .admin-table th,.admin-table td{padding:12px 15px;text-align:left;border-bottom:1px solid #dfe6e9;}
        .admin-table th{background:#f8f9fa;font-weight:600;color:#636e72;font-size:13px;text-transform:uppercase;}
        .badge{padding:4px 10px;border-radius:20px;font-size:12px;font-weight:600;}
        .badge-new{background:#74b9ff;color:white;}
        .badge-processing{background:#0984e3;color:white;}
        .badge-completed{background:#00b894;color:white;}
        .badge-cancelled{background:#d63031;color:white;}
        .btn{padding:8px 16px;background:#e94560;color:white;border:none;border-radius:6px;cursor:pointer;font-size:13px;}
        .btn:hover{background:#c73e54;}
        .filters{display:flex;gap:10px;margin-bottom:20px;}
        .filters select{padding:8px;border:1px solid #dfe6e9;border-radius:6px;}
        .pagination{display:flex;gap:8px;margin-top:20px;justify-content:center;}
        .pagination a{padding:8px 12px;border:1px solid #dfe6e9;border-radius:6px;text-decoration:none;color:#2d3436;}
        .pagination a.active{background:#e94560;color:white;border-color:#e94560;}
    </style>
</head>
<body>
    <div class="admin-layout">
        <aside class="admin-sidebar">
            <div class="admin-logo"><h2>◉ <span>Аудиотопия</span></h2><small style="color:rgba(255,255,255,0.5)">Админ-панель</small></div>
            <ul class="admin-menu">
                <li><a href="/admin/index.php">📊 Дашборд</a></li>
                <li><a href="/admin/products.php">📦 Товары</a></li>
                <li><a href="/admin/orders.php" class="active">🛒 Заказы</a></li>
                <li><a href="/admin/users.php">👥 Пользователи</a></li>
                <li><a href="/admin/settings.php">⚙️ Настройки</a></li>
                <li><a href="/">🌐 На сайт</a></li>
                <li><a href="/logout.php" style="color:#ff7675;">🚪 Выйти</a></li>
            </ul>
        </aside>

        <main class="admin-main">
            <div class="admin-header">
                <h1>🛒 Управление заказами</h1>
            </div>

            <div class="filters">
                <form method="GET" style="display:flex;gap:10px;align-items:center;">
                    <select name="status" onchange="this.form.submit()">
                        <option value="">Все статусы</option>
                        <option value="new" <?= $statusFilter==='new'?'selected':'' ?>>Новые</option>
                        <option value="processing" <?= $statusFilter==='processing'?'selected':'' ?>>В работе</option>
                        <option value="completed" <?= $statusFilter==='completed'?'selected':'' ?>>Выполнены</option>
                        <option value="cancelled" <?= $statusFilter==='cancelled'?'selected':'' ?>>Отменены</option>
                    </select>
                </form>
            </div>

            <div class="admin-card">
                <table class="admin-table">
                    <thead>
                        <tr><th>ID</th><th>Клиент</th><th>Сумма</th><th>Статус</th><th>Дата</th><th>Действия</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($orders as $o): ?>
                        <tr>
                            <td>#<?= $o['id'] ?></td>
                            <td>
                                <?= $o['first_name'] ? htmlspecialchars($o['first_name'].' '.$o['last_name']) : 'Гость' ?><br>
                                <small style="color:#636e72"><?= htmlspecialchars($o['email'] ?? '') ?></small>
                            </td>
                            <td><strong><?= format_price($o['total_amount']) ?></strong></td>
                            <td><span class="badge badge-<?= $o['status'] ?>"><?= ucfirst($o['status']) ?></span></td>
                            <td><?= date('d.m.Y H:i', strtotime($o['created_at'])) ?></td>
                            <td>
                                <form method="POST" style="display:inline;">
                                    <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                                    <input type="hidden" name="order_id" value="<?= $o['id'] ?>">
                                    <select name="status" style="padding:5px;border-radius:4px;border:1px solid #dfe6e9;" onchange="this.form.submit()">
                                        <option value="new" <?= $o['status']=='new'?'selected':'' ?>>Новый</option>
                                        <option value="processing" <?= $o['status']=='processing'?'selected':'' ?>>В работе</option>
                                        <option value="completed" <?= $o['status']=='completed'?'selected':'' ?>>Выполнен</option>
                                        <option value="cancelled" <?= $o['status']=='cancelled'?'selected':'' ?>>Отменён</option>
                                    </select>
                                    <input type="hidden" name="update_status" value="1">
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php if ($totalPages > 1): ?>
                <div class="pagination">
                    <?php for ($i=1; $i<=$totalPages; $i++): ?>
                        <a href="?page=<?= $i ?><?= $statusFilter ? '&status='.$statusFilter : '' ?>" class="<?= $i==$page?'active':'' ?>"><?= $i ?></a>
                    <?php endfor; ?>
                </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
</body>
</html>
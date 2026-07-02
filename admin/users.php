<?php
require_once __DIR__ . '/../functions.php';
require_admin();

// Смена роли / удаление
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $userId = (int)$_POST['user_id'];
        $action = $_POST['action'] ?? '';
        
        // Нельзя редактировать самого себя
        if ($userId == $_SESSION['user_id']) {
            set_message('error', 'Нельзя изменить свои права');
        } else {
            try {
                if ($action === 'role') {
                    $newRole = $_POST['role'] === 'admin' ? 'admin' : 'user';
                    $stmt = $pdo->prepare("UPDATE users SET role=? WHERE id=?");
                    $stmt->execute([$newRole, $userId]);
                    set_message('success', 'Роль обновлена');
                } elseif ($action === 'delete') {
                    $stmt = $pdo->prepare("DELETE FROM users WHERE id=?");
                    $stmt->execute([$userId]);
                    set_message('success', 'Пользователь удалён');
                }
                header("Location: /admin/users.php");
                exit;
            } catch (PDOException $e) {
                set_message('error', 'Ошибка БД');
            }
        }
    }
}

$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 20;
$offset = ($page - 1) * $limit;

$countStmt = $pdo->query("SELECT COUNT(*) FROM users");
$total = $countStmt->fetchColumn();
$totalPages = ceil($total / $limit);

$stmt = $pdo->prepare("SELECT * FROM users ORDER BY created_at DESC LIMIT ? OFFSET ?");
$stmt->execute([$limit, $offset]);
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);
$csrf_token = generate_csrf_token();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Пользователи — Админ-панель</title>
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
        .btn{padding:6px 12px;border:none;border-radius:6px;cursor:pointer;font-size:12px;margin-right:5px;}
        .btn-role{background:#0984e3;color:white;}
        .btn-delete{background:#d63031;color:white;}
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
                <li><a href="/admin/orders.php">🛒 Заказы</a></li>
                <li><a href="/admin/users.php" class="active">👥 Пользователи</a></li>
                <li><a href="/admin/settings.php">⚙️ Настройки</a></li>
                <li><a href="/">🌐 На сайт</a></li>
                <li><a href="/logout.php" style="color:#ff7675;">🚪 Выйти</a></li>
            </ul>
        </aside>

        <main class="admin-main">
            <div class="admin-header"><h1>👥 Пользователи</h1></div>
            <div class="admin-card">
                <table class="admin-table">
                    <thead><tr><th>ID</th><th>Имя</th><th>Email</th><th>Телефон</th><th>Роль</th><th>Дата регистрации</th><th>Действия</th></tr></thead>
                    <tbody>
                        <?php foreach ($users as $u): ?>
                        <tr>
                            <td>#<?= $u['id'] ?></td>
                            <td><?= htmlspecialchars($u['first_name'].' '.$u['last_name']) ?></td>
                            <td><?= htmlspecialchars($u['email']) ?></td>
                            <td><?= htmlspecialchars($u['phone'] ?? '—') ?></td>
                            <td><span style="color:<?= $u['role']=='admin'?'#e94560':'#00b894' ?>;font-weight:600;"><?= ucfirst($u['role']) ?></span></td>
                            <td><?= date('d.m.Y', strtotime($u['created_at'])) ?></td>
                            <td>
                                <?php if ($u['id'] != $_SESSION['user_id']): ?>
                                <form method="POST" style="display:inline;">
                                    <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                                    <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                                    <input type="hidden" name="action" value="role">
                                    <select name="role" style="padding:5px;border-radius:4px;" onchange="this.form.submit()">
                                        <option value="user" <?= $u['role']=='user'?'selected':'' ?>>Пользователь</option>
                                        <option value="admin" <?= $u['role']=='admin'?'selected':'' ?>>Админ</option>
                                    </select>
                                    <input type="hidden" name="update_role" value="1">
                                </form>
                                <form method="POST" style="display:inline;" onsubmit="return confirm('Удалить пользователя?')">
                                    <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                                    <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <button type="submit" class="btn btn-delete">🗑️</button>
                                </form>
                                <?php else: ?>
                                <span style="color:#636e72;font-size:12px;">Вы</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php if ($totalPages > 1): ?>
                <div class="pagination">
                    <?php for ($i=1; $i<=$totalPages; $i++): ?>
                        <a href="?page=<?= $i ?>" class="<?= $i==$page?'active':'' ?>"><?= $i ?></a>
                    <?php endfor; ?>
                </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
</body>
</html>
<?php
// includes/header.php
// Если функции еще нет, подключаем functions.php
if (!function_exists('get_logged_user')) {
    require_once __DIR__ . '/../functions.php';
}

// Инициализация переменных
$user = $user ?? null;
$cart_count = $cart_count ?? 0;
$favorites_count = $favorites_count ?? 0;
$current_page = $current_page ?? basename($_SERVER['PHP_SELF'], '.php');
$title = $title ?? 'Аудиотопия';
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= clean($title) ?> — Аудиотопия</title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>

<!-- ============================================
     СООБЩЕНИЯ ОБ ОШИБКАХ (СВЕРХУ СТРАНИЦЫ)
============================================== -->
<?php
if (function_exists('get_message')):
    $message = get_message();
    if ($message):
?>
    <div style="position: fixed; top: 20px; left: 50%; transform: translateX(-50%); z-index: 9999; min-width: 300px; max-width: 600px;">
        <div class="alert alert-<?= htmlspecialchars($message['type']) ?>" 
             style="background: <?= $message['type'] === 'error' ? '#f8d7da' : ($message['type'] === 'success' ? '#d4edda' : '#fff3cd') ?>;
                    color: <?= $message['type'] === 'error' ? '#721c24' : ($message['type'] === 'success' ? '#155724' : '#856404') ?>;
                    padding: 15px 20px;
                    border-radius: 8px;
                    box-shadow: 0 4px 12px rgba(0,0,0,0.15);
                    text-align: center;
                    font-weight: 500;">
            <?= clean($message['text']) ?>
        </div>
    </div>
<?php 
    endif;
endif;
?>

<!-- Шапка сайта -->
<header class="header">
    <div class="header-top">
        <a href="/" class="logo">
            <div class="logo-icon">◉</div>
            <span>Аудиотопия</span>
        </a>
        
        <nav class="nav">
            <a href="/catalog.php" class="<?= $current_page === 'catalog' ? 'active' : '' ?>">Каталог</a>
            <a href="/catalog.php?category=vinyl">Винил</a>
            <a href="/catalog.php?category=acoustic">Акустика</a>
            <a href="/catalog.php?category=hifi">Hi-Fi</a>
        </nav>
        
        <div class="search-box">
            <form action="/search.php" method="GET">
                <input type="text" name="q" class="search-input" placeholder="Поиск товаров..." value="<?= $_GET['q'] ?? '' ?>">
            </form>
        </div>
        
        <div class="header-icons">
    <a href="/favorites.php" class="icon-btn" title="Избранное">
        ♥
        <span class="badge"><?= $favorites_count ?></span>
    </a>
    <a href="/cart.php" class="icon-btn" title="Корзина">
        🛒
        <span class="badge"><?= $cart_count ?></span>
    </a>

    <?php if (is_logged_in()): ?>
        
        <!-- 🔹 ИКОНКА АДМИН-ПАНЕЛИ (видна только админам) -->
        <?php if (is_admin()): ?>
            <a href="/admin/index.php" class="icon-btn admin-trigger" title="Админ-панель">
                ⚙️
            </a>
        <?php endif; ?>

        <!-- Меню пользователя -->
        <div class="user-menu-wrapper">
            <button class="icon-btn user-trigger" onclick="toggleUserMenu()" title="Профиль">
                <?= mb_substr($user['first_name'] ?? 'U', 0, 1) ?>
            </button>
            <div class="user-dropdown" id="userDropdown" style="display: none;">
                <div class="user-dropdown-header">
                    <strong><?= clean($user['first_name'] ?? '') . ' ' . clean($user['last_name'] ?? '') ?></strong>
                    <span><?= clean($user['email'] ?? '') ?></span>
                </div>
                <div class="user-dropdown-body">
                    <a href="/users.php" class="dropdown-item">👤 Мой профиль</a>
                    <a href="/users.php#orders" class="dropdown-item">📦 Мои заказы</a>
                    <a href="/users.php#settings" class="dropdown-item">⚙️ Настройки</a>
                </div>
                <div class="user-dropdown-footer">
                    <a href="/logout.php" class="btn-logout">🚪 Выйти</a>
                </div>
            </div>
        </div>

            <?php else: ?>
                <a href="/login.php" class="icon-btn" title="Войти">👤</a>
            <?php endif; ?>
        </div>
    </div>
    
</header>

<main class="main-content page-<?= $current_page ?>">

<script>
function toggleUserMenu() {
    var menu = document.getElementById("userDropdown");
    menu.style.display = menu.style.display === "block" ? "none" : "block";
}

window.onclick = function(event) {
    if (!event.target.matches('.user-trigger') && !event.target.closest('.user-dropdown')) {
        var dropdowns = document.getElementsByClassName("user-dropdown");
        for (var i = 0; i < dropdowns.length; i++) {
            dropdowns[i].style.display = "none";
        }
    }
}
</script>
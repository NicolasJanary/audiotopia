<?php
// diagnose.php - Экстренная диагностика
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>🔍 ДИАГНОСТИКА САЙТА</h1>";
echo "<style>body{font-family:monospace;padding:20px;} .ok{color:green;} .err{color:red;} pre{background:#f0f0f0;padding:10px;}</style>";

// Проверка файлов
$files = [
    'config.php',
    'database.php', 
    'functions.php',
    'includes/header.php',
    'includes/footer.php'
];

echo "<h2>1. Проверка файлов:</h2>";
foreach ($files as $file) {
    if (file_exists(__DIR__ . '/' . $file)) {
        echo "<div class='ok'>✅ $file - существует</div>";
    } else {
        echo "<div class='err'>❌ $file - НЕ НАЙДЕН!</div>";
    }
}

// Проверка подключения к БД
echo "<h2>2. Проверка БД:</h2>";
try {
    require_once __DIR__ . '/config.php';
    echo "<div class='ok'>✅ config.php подключен</div>";
    
    require_once __DIR__ . '/database.php';
    echo "<div class='ok'>✅ database.php подключен</div>";
    echo "<div class='ok'>✅ БД подключена: " . DB_NAME . "</div>";
    
    $stmt = $pdo->query("SELECT COUNT(*) FROM products");
    $count = $stmt->fetchColumn();
    echo "<div class='ok'>✅ Товаров в БД: $count</div>";
    
} catch (Exception $e) {
    echo "<div class='err'>❌ Ошибка БД: " . $e->getMessage() . "</div>";
}

// Проверка сессии
echo "<h2>3. Проверка сессии:</h2>";
if (session_status() === PHP_SESSION_ACTIVE) {
    echo "<div class='ok'>✅ Сессия активна</div>";
} else {
    echo "<div class='err'>❌ Сессия не активна</div>";
}

echo "<h2>4. Информация:</h2>";
echo "<pre>";
echo "PHP Version: " . phpversion() . "\n";
echo "Document Root: " . $_SERVER['DOCUMENT_ROOT'] . "\n";
echo "Script: " . __FILE__ . "\n";
echo "</pre>";

echo "<br><a href='/index.php'>← На главную</a>";
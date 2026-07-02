<?php
// test_catalog.php - Проверка подключения
// СНАЧАЛА PHP, потом HTML!

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/database.php';

// Теперь можно выводить HTML
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Проверка подключения</title>
</head>
<body>
    <h1>Проверка подключения</h1>
    
    <?php
    // Проверяем файлы
    $files = ['config.php', 'database.php', 'functions.php'];
    foreach ($files as $file) {
        if (file_exists(__DIR__ . '/' . $file)) {
            echo "✅ <strong>$file</strong> существует<br>";
        } else {
            echo "❌ <strong>$file</strong> НЕ найден<br>";
        }
    }
    
    echo "<br>✅ config.php подключен<br>";
    echo "✅ database.php подключен<br>";
    
    // Проверяем товары
    $stmt = $pdo->query("SELECT COUNT(*) FROM products");
    $count = $stmt->fetchColumn();
    echo "✅ Товаров в БД: <strong>$count</strong><br>";
    
    // Проверяем категории
    $stmt = $pdo->query("SELECT * FROM categories");
    $categories = $stmt->fetchAll();
    echo "✅ Категорий: <strong>" . count($categories) . "</strong><br>";
    
    foreach ($categories as $cat) {
        echo "  - " . $cat['name'] . " (" . $cat['slug'] . ")<br>";
    }
    
    echo "<br><a href='catalog.php'>Перейти в каталог →</a>";
    ?>
</body>
</html>
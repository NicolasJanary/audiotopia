<?php
// search_handler.php - Обработчик поисковых запросов (AJAX)

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/functions.php';

header('Content-Type: application/json');

$query = trim($_GET['q'] ?? '');

if (strlen($query) < 2) {
    echo json_encode(['success' => false, 'suggestions' => []]);
    exit;
}

// Поиск по товарам
$stmt = $pdo->prepare("
    SELECT p.id, p.name, p.price, p.discount, p.image_url, c.name as category_name, c.slug as category_slug
    FROM products p
    JOIN categories c ON p.category_id = c.id
    WHERE p.name LIKE ? 
       OR p.description LIKE ? 
       OR p.brand LIKE ?
    LIMIT 5
");

$search_term = "%{$query}%";
$stmt->execute([$search_term, $search_term, $search_term]);
$products = $stmt->fetchAll();

// Поиск по категориям
$stmt = $pdo->prepare("
    SELECT id, name, slug 
    FROM categories 
    WHERE name LIKE ? 
    LIMIT 3
");
$stmt->execute([$search_term]);
$categories = $stmt->fetchAll();

// Формируем ответ
$suggestions = [];

// Добавляем категории
if (count($categories) > 0) {
    foreach ($categories as $cat) {
        $suggestions[] = [
            'type' => 'category',
            'id' => $cat['id'],
            'name' => $cat['name'],
            'url' => SITE_URL . '/catalog.php?category=' . $cat['slug'],
            'icon' => '📂'
        ];
    }
}

// Добавляем товары
if (count($products) > 0) {
    foreach ($products as $product) {
        $price = $product['price'];
        if ($product['discount'] > 0) {
            $price = $price * (1 - $product['discount'] / 100);
        }
        
        $suggestions[] = [
            'type' => 'product',
            'id' => $product['id'],
            'name' => $product['name'],
            'category' => $product['category_name'],
            'price' => format_price($price),
            'url' => SITE_URL . '/product.php?id=' . $product['id'],
            'image' => $product['image_url'],
            'icon' => '🎵'
        ];
    }
}

echo json_encode([
    'success' => true,
    'query' => $query,
    'suggestions' => $suggestions
]);
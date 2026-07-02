<?php
// product.php - Страница товара

require_once __DIR__ . '/functions.php';

// Получаем ID товара
$product_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($product_id <= 0) {
    set_message('error', 'Товар не найден');
    redirect(SITE_URL . '/catalog.php');
}

// Получаем товар из БД
$stmt = $pdo->prepare("
    SELECT p.*, c.name as category_name, c.slug as category_slug 
    FROM products p 
    JOIN categories c ON p.category_id = c.id 
    WHERE p.id = ?
");
$stmt->execute([$product_id]);
$product = $stmt->fetch();

if (!$product) {
    set_message('error', 'Товар не найден');
    redirect(SITE_URL . '/catalog.php');
}

// Получаем похожие товары
$stmt = $pdo->prepare("
    SELECT p.*, c.name as category_name 
    FROM products p 
    JOIN categories c ON p.category_id = c.id 
    WHERE p.category_id = ? AND p.id != ? 
    LIMIT 4
");
$stmt->execute([$product['category_id'], $product_id]);
$related_products = $stmt->fetchAll();

$page_title = $product['name'];
include_header($page_title);
?>

<!-- Хлебные крошки -->
<div class="breadcrumbs">
    <a href="<?= SITE_URL ?>/">Главная</a> / 
    <a href="<?= SITE_URL ?>/catalog.php">Каталог</a> / 
    <a href="<?= SITE_URL ?>/catalog.php?category=<?= clean($product['category_slug']) ?>">
        <?= clean($product['category_name']) ?>
    </a> / 
    <?= clean($product['name']) ?>
</div>

<!-- Страница товара -->
<div class="product-page">
    <div class="product-image-large">
        <?php if (!empty($product['image_url'])): ?>
            <img src="<?= clean($product['image_url']) ?>" 
                 alt="<?= clean($product['name']) ?>"
                 style="max-width: 100%; max-height: 500px; object-fit: contain;">
        <?php else: ?>
            <div class="product-image-placeholder" style="width: 200px; height: 200px; font-size: 80px;">
                🎵
            </div>
        <?php endif; ?>
    </div>
    
    <div class="product-details">
        <div class="product-category"><?= clean($product['category_name']) ?></div>
        <h1><?= clean($product['name']) ?></h1>
        
        <?php if (!empty($product['brand'])): ?>
            <p style="color: var(--text-light);">Бренд: <strong><?= clean($product['brand']) ?></strong></p>
        <?php endif; ?>
        
        <div class="product-price-value">
            <?php if ($product['discount'] > 0): ?>
                <?php 
                $discounted_price = $product['price'] * (1 - $product['discount'] / 100);
                ?>
                <span style="text-decoration: line-through; color: var(--text-light); font-size: 24px;">
                    <?= format_price($product['price']) ?>
                </span>
                <?= format_price($discounted_price) ?>
                <span class="product-badge discount" style="position: static; margin-left: 10px;">
                    -<?= $product['discount'] ?>%
                </span>
            <?php else: ?>
                <?= format_price($product['price']) ?>
            <?php endif; ?>
        </div>
        
        <div class="product-meta">
            <p><strong>Артикул:</strong> #<?= $product['id'] ?></p>
            <p><strong>Наличие:</strong> 
                <?php if ($product['stock'] > 0): ?>
                    <span style="color: var(--success);">В наличии (<?= $product['stock'] ?> шт.)</span>
                <?php else: ?>
                    <span style="color: #d63031;">Нет в наличии</span>
                <?php endif; ?>
            </p>
        </div>
        
        <div class="product-description">
            <?= nl2br(clean($product['description'])) ?>
        </div>
        
        <!-- Кнопки действий -->
        <div class="product-actions">
            <?php if (is_logged_in()): ?>
                <!-- Пользователь авторизован -->
                <form method="POST" action="<?= SITE_URL ?>/cart_handler.php" style="flex: 1;">
                    <input type="hidden" name="action" value="add">
                    <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
                    <button type="submit" class="btn" <?= $product['stock'] <= 0 ? 'disabled' : '' ?>>
                        🛒 Добавить в корзину
                    </button>
                </form>
                
                <form method="POST" action="<?= SITE_URL ?>/favorites_handler.php" style="flex: 1;">
                    <input type="hidden" name="action" value="toggle">
                    <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
                    <button type="submit" class="btn btn-secondary">
                        ♥ В избранное
                    </button>
                </form>
            <?php else: ?>
                <!-- Пользователь НЕ авторизован -->
                <a href="<?= SITE_URL ?>/login.php" class="btn" style="flex: 1; text-align: center;">
                    🔐 Войдите, чтобы добавить в корзину
                </a>
                <a href="<?= SITE_URL ?>/login.php" class="btn btn-secondary" style="flex: 1; text-align: center;">
                    ♥ Войдите, чтобы добавить в избранное
                </a>
            <?php endif; ?>
        </div>
        
        <?php if (!is_logged_in()): ?>
            <div style="background: var(--bg-light); padding: 20px; border-radius: 8px; margin-top: 20px; text-align: center;">
                <p style="margin-bottom: 15px; color: var(--text-light);">
                    🔒 Для покупки и добавления в избранное необходимо войти в аккаунт
                </p>
                <a href="<?= SITE_URL ?>/register.php" style="color: var(--primary-color); font-weight: 600;">
                    Зарегистрироваться →
                </a>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Похожие товары -->
<?php if (count($related_products) > 0): ?>
    <section style="margin-top: 60px;">
        <h2 class="page-title">Похожие товары</h2>
        <div class="products-grid">
            <?php foreach ($related_products as $related): ?>
                <div class="product-card">
                    <div class="product-image">
                        <?php if (!empty($related['image_url'])): ?>
                            <img src="<?= clean($related['image_url']) ?>" 
                                 alt="<?= clean($related['name']) ?>"
                                 style="width:100%; height:100%; object-fit:cover;">
                        <?php else: ?>
                            <div class="product-image-placeholder">🎵</div>
                        <?php endif; ?>
                    </div>
                    <div class="product-info">
                        <div class="product-category"><?= clean($related['category_name']) ?></div>
                        <h3 class="product-name"><?= clean($related['name']) ?></h3>
                        <div class="product-price">
                            <span class="price"><?= format_price($related['price']) ?></span>
                            <a href="<?= SITE_URL ?>/product.php?id=<?= $related['id'] ?>" class="add-to-cart">→</a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </section>
<?php endif; ?>

<?php include_footer(); ?>
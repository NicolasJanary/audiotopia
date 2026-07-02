<?php
// index.php - Главная страница

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/functions.php';

include_header('Главная');
?>

<!-- Герой-секция -->
<section class="hero">
    <h1>Добро пожаловать в <?= SITE_NAME ?></h1>
    <p>Лучший магазин виниловых пластинок и аудиооборудования</p>
    <a href="/catalog.php" class="btn" style="display:inline-block;width:auto;padding:15px 40px;margin-top:20px;">
        В каталог
    </a>
</section>

<!-- Популярные товары -->
<section style="padding:40px 0;">
    <h2 class="page-title">Популярные товары</h2>
    
    <?php
    try {
        $stmt = $pdo->query("
            SELECT p.*, c.name as category_name 
            FROM products p 
            JOIN categories c ON p.category_id = c.id 
            WHERE p.is_hit = 1 
            LIMIT 6
        ");
        $products = $stmt->fetchAll();
        
        if (count($products) > 0):
        ?>
            <div class="products-grid popular-grid">
                <?php foreach ($products as $product): ?>
                    <div class="product-card">
                        <?php if ($product['discount'] > 0): ?>
                            <span class="product-badge discount">-<?= $product['discount'] ?>%</span>
                        <?php endif; ?>
                        
                        <div class="product-image">
                            <?php if (!empty($product['image_url'])): ?>
                                <img src="<?= clean($product['image_url']) ?>" 
                                     alt="<?= clean($product['name']) ?>"
                                     style="width:100%;height:100%;object-fit:cover;">
                            <?php else: ?>
                                <div class="product-image-placeholder">🎵</div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="product-info">
                            <div class="product-category"><?= clean($product['category_name']) ?></div>
                            <h3 class="product-name"><?= clean($product['name']) ?></h3>
                            <div class="product-price">
                                <span class="price"><?= format_price($product['price']) ?></span>
                                <a href="/product.php?id=<?= $product['id'] ?>" class="add-to-cart">→</a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p style="text-align:center;padding:40px;color:var(--text-light);">
                Товары пока не добавлены
            </p>
        <?php endif;
        
    } catch (Exception $e) {
        echo "<p style='color:red;text-align:center;'>Ошибка загрузки товаров</p>";
        error_log($e->getMessage());
    }
    ?>
</section>

<?php include_footer(); ?>
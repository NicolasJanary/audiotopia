<?php
// favorites.php - Избранное

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/functions.php';

// Проверяем авторизацию
if (!isset($_SESSION['user_id'])) {
    header("Location: /login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Получаем товары из избранного
try {
    $stmt = $pdo->prepare("
        SELECT f.*, p.*, c.name as category_name
        FROM favorites f
        JOIN products p ON f.product_id = p.id
        JOIN categories c ON p.category_id = c.id
        WHERE f.user_id = ?
        ORDER BY f.added_at DESC
    ");
    $stmt->execute([$user_id]);
    $favorites = $stmt->fetchAll();
} catch (PDOException $e) {
    $favorites = [];
}

$page_title = 'Избранное';
include_header($page_title);
?>

<h1 class="page-title">❤️ Избранное</h1>

<?php if (!empty($favorites)): ?>
    <div class="products-grid">
        <?php foreach ($favorites as $item): ?>
            <div class="product-card">
                <?php if ($item['discount'] > 0): ?>
                    <span class="product-badge discount">-<?= $item['discount'] ?>%</span>
                <?php endif; ?>
                
                <div class="product-image">
                    <?php if (!empty($item['image_url'])): ?>
                        <img src="<?= clean($item['image_url']) ?>" 
                             alt="<?= clean($item['name']) ?>"
                             style="width:100%;height:100%;object-fit:cover;">
                    <?php else: ?>
                        <div class="product-image-placeholder">🎵</div>
                    <?php endif; ?>
                </div>
                
                <div class="product-info">
                    <div class="product-category"><?= clean($item['category_name']) ?></div>
                    <h3 class="product-name"><?= clean($item['name']) ?></h3>
                    <?php if (!empty($item['brand'])): ?>
                        <div style="font-size:13px;color:var(--text-light);margin-bottom:10px;">
                            <?= clean($item['brand']) ?>
                        </div>
                    <?php endif; ?>
                    <div class="product-price">
                        <span class="price">
                            <?php if ($item['discount'] > 0): ?>
                                <?= format_price($item['price'] * (1 - $item['discount'] / 100)) ?>
                            <?php else: ?>
                                <?= format_price($item['price']) ?>
                            <?php endif; ?>
                        </span>
                        <div style="display:flex;gap:5px;">
                            <a href="/product.php?id=<?= $item['id'] ?>" class="add-to-cart" title="Подробнее">→</a>
                            
                            <!-- Добавить в корзину -->
                            <form method="POST" action="/cart_handler.php" style="display:inline;">
                                <input type="hidden" name="action" value="add">
                                <input type="hidden" name="product_id" value="<?= $item['id'] ?>">
                                <button type="submit" class="add-to-cart" title="В корзину">🛒</button>
                            </form>
                            
                            <!-- Удалить из избранного -->
                            <form method="POST" action="/favorites_handler.php" style="display:inline;">
                                <input type="hidden" name="action" value="remove">
                                <input type="hidden" name="product_id" value="<?= $item['id'] ?>">
                                <button type="submit" class="add-to-cart" style="background:#d63031;" title="Удалить">✕</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php else: ?>
    <div class="cart-empty">
        <div class="cart-empty-icon">❤️</div>
        <h2>Список избранного пуст</h2>
        <p>Добавляйте понравившиеся товары в избранное</p>
        <a href="/catalog.php" class="btn" style="display:inline-block;width:auto;padding:12px 30px;">
            Перейти в каталог
        </a>
    </div>
<?php endif; ?>

<?php include_footer(); ?>
<?php
// search.php - Результаты поиска

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/functions.php';

// Получаем поисковый запрос
$search_query = trim($_GET['q'] ?? '');
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$per_page = 12;
$offset = ($page - 1) * $per_page;

$products = [];
$total_products = 0;
$total_pages = 0;

if (strlen($search_query) >= 2) {
    // Основной запрос
    $sql = "SELECT p.*, c.name as category_name, c.slug as category_slug 
            FROM products p 
            JOIN categories c ON p.category_id = c.id 
            WHERE p.name LIKE ? 
               OR p.description LIKE ? 
               OR p.brand LIKE ?";
    
    $count_sql = "SELECT COUNT(*) 
                  FROM products p 
                  JOIN categories c ON p.category_id = c.id 
                  WHERE p.name LIKE ? 
                     OR p.description LIKE ? 
                     OR p.brand LIKE ?";
    
    $search_term = "%{$search_query}%";
    
    // Считаем общее количество
    $count_stmt = $pdo->prepare($count_sql);
    $count_stmt->execute([$search_term, $search_term, $search_term]);
    $total_products = $count_stmt->fetchColumn();
    $total_pages = ceil($total_products / $per_page);
    
    // Получаем товары
    $sql .= " ORDER BY p.is_hit DESC, p.name ASC LIMIT ? OFFSET ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$search_term, $search_term, $search_term, $per_page, $offset]);
    $products = $stmt->fetchAll();
}

$page_title = $search_query ? 'Поиск: ' . clean($search_query) : 'Поиск';
include_header($page_title);
?>

<!-- Хлебные крошки -->
<div class="breadcrumbs">
    <a href="<?= SITE_URL ?>/">Главная</a> / 
    <a href="<?= SITE_URL ?>/search.php?q=<?= urlencode($search_query) ?>">Поиск</a>
</div>

<!-- Заголовок поиска -->
<div class="search-results-header" style="display: block; background: white; padding: 30px; border-radius: 12px; box-shadow: var(--shadow); margin-bottom: 30px;">
    <h1 class="page-title" style="margin-bottom: 10px;">
        🔍 Поиск: <span class="search-query"><?= clean($search_query) ?></span>
    </h1>
    <p class="search-count">
        Найдено <strong><?= $total_products ?></strong> товаров
    </p>
    
    <!-- Форма поиска -->
    <form action="<?= SITE_URL ?>/search.php" method="GET" style="margin-top: 20px; max-width: 600px;">
        <div style="display: flex; gap: 10px;">
            <input type="text" name="q" value="<?= clean($search_query) ?>" 
                   placeholder="Что вы ищете?" 
                   style="flex: 1; padding: 12px 20px; border: 2px solid var(--border-color); border-radius: 8px; font-size: 14px;">
            <button type="submit" class="btn" style="width: auto; padding: 12px 30px;">
                Найти
            </button>
        </div>
    </form>
</div>

<!-- Результаты -->
<?php if (strlen($search_query) >= 2): ?>
    <?php if (count($products) > 0): ?>
        <div class="products-grid">
            <?php foreach ($products as $product): ?>
                <div class="product-card">
                    <?php if ($product['discount'] > 0): ?>
                        <span class="product-badge discount">-<?= $product['discount'] ?>%</span>
                    <?php elseif ($product['is_hit']): ?>
                        <span class="product-badge hit">Хит</span>
                    <?php endif; ?>
                    
                    <div class="product-image">
                        <?php if (!empty($product['image_url'])): ?>
                            <img src="<?= clean($product['image_url']) ?>" 
                                 alt="<?= clean($product['name']) ?>"
                                 style="width:100%; height:100%; object-fit:cover;"
                                 onerror="this.style.display='none'; this.nextElementSibling.style.display='flex'">
                        <?php endif; ?>
                        <div class="product-image-placeholder" style="<?= !empty($product['image_url']) ? 'display:none' : '' ?>">
                            🎵
                        </div>
                    </div>
                    
                    <div class="product-info">
                        <div class="product-category"><?= clean($product['category_name']) ?></div>
                        <h3 class="product-name"><?= clean($product['name']) ?></h3>
                        
                        <?php if (!empty($product['brand'])): ?>
                            <div style="font-size: 13px; color: var(--text-light); margin-bottom: 10px;">
                                <?= clean($product['brand']) ?>
                            </div>
                        <?php endif; ?>
                        
                        <div class="product-price">
                            <span class="price">
                                <?php if ($product['discount'] > 0): ?>
                                    <?= format_price($product['price'] * (1 - $product['discount'] / 100)) ?>
                                <?php else: ?>
                                    <?= format_price($product['price']) ?>
                                <?php endif; ?>
                            </span>
                            <a href="<?= SITE_URL ?>/product.php?id=<?= $product['id'] ?>" 
                               class="add-to-cart">→</a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        
        <!-- Пагинация -->
        <?php if ($total_pages > 1): ?>
            <div class="pagination">
                <?php if ($page > 1): ?>
                    <a href="?q=<?= urlencode($search_query) ?>&page=<?= $page - 1 ?>" class="page-btn">←</a>
                <?php endif; ?>
                
                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                    <?php if ($i == 1 || $i == $total_pages || abs($i - $page) <= 2): ?>
                        <a href="?q=<?= urlencode($search_query) ?>&page=<?= $i ?>" 
                           class="page-btn <?= $i === $page ? 'active' : '' ?>">
                            <?= $i ?>
                        </a>
                    <?php elseif (abs($i - $page) === 3): ?>
                        <span class="page-btn">...</span>
                    <?php endif; ?>
                <?php endfor; ?>
                
                <?php if ($page < $total_pages): ?>
                    <a href="?q=<?= urlencode($search_query) ?>&page=<?= $page + 1 ?>" class="page-btn">→</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
        
    <?php else: ?>
        <div class="search-no-results" style="display: block; text-align: center; padding: 60px 20px; background: white; border-radius: 12px; box-shadow: var(--shadow);">
            <div class="search-no-results-icon">🔍</div>
            <h2>Ничего не найдено</h2>
            <p style="color: var(--text-light); margin-bottom: 30px;">
                По запросу "<strong><?= clean($search_query) ?></strong>" товаров не найдено
            </p>
            <div style="display: flex; gap: 15px; justify-content: center; flex-wrap: wrap;">
                <a href="<?= SITE_URL ?>/catalog.php" class="btn" style="width: auto; padding: 12px 30px;">
                    Смотреть весь каталог
                </a>
                <a href="<?= SITE_URL ?>/catalog.php?category=vinyl" class="btn btn-secondary" style="width: auto; padding: 12px 30px;">
                    Виниловые пластинки
                </a>
            </div>
        </div>
    <?php endif; ?>
<?php else: ?>
    <div class="search-no-results" style="display: block; text-align: center; padding: 60px 20px; background: white; border-radius: 12px; box-shadow: var(--shadow);">
        <div class="search-no-results-icon">🔍</div>
        <h2>Введите поисковый запрос</h2>
        <p style="color: var(--text-light); margin-bottom: 30px;">
            Минимум 2 символа для поиска
        </p>
        <a href="<?= SITE_URL ?>/catalog.php" class="btn" style="width: auto; padding: 12px 30px;">
            Перейти в каталог
        </a>
    </div>
<?php endif; ?>

<?php include_footer(); ?>
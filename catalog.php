<?php
// catalog.php - Каталог товаров с фильтрами

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/functions.php';

// ============================================
// ПОЛУЧАЕМ ПАРАМЕТРЫ ИЗ URL
// ============================================
$category_slug = $_GET['category'] ?? '';
$sort = $_GET['sort'] ?? 'popular';
$min_price = isset($_GET['min_price']) ? (int)$_GET['min_price'] : 0;
$max_price = isset($_GET['max_price']) ? (int)$_GET['max_price'] : 1000000;
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$per_page = 12;
$offset = ($page - 1) * $per_page;

// ============================================
// ПОЛУЧАЕМ КАТЕГОРИИ
// ============================================
$categories = get_all_categories();

// ============================================
// ФОРМИРУЕМ SQL ЗАПРОС
// ============================================
$sql = "SELECT p.*, c.name as category_name, c.slug as category_slug 
        FROM products p 
        JOIN categories c ON p.category_id = c.id";

$where_conditions = [];
$params = [];

// Фильтр по категории
if (!empty($category_slug)) {
    $where_conditions[] = "c.slug = ?";
    $params[] = $category_slug;
}

// Фильтр по цене
$where_conditions[] = "p.price BETWEEN ? AND ?";
$params[] = $min_price;
$params[] = $max_price;

if (!empty($where_conditions)) {
    $sql .= " WHERE " . implode(" AND ", $where_conditions);
}

// ============================================
// СОРТИРОВКА
// ============================================
switch ($sort) {
    case 'price_asc':
        $sql .= " ORDER BY p.price ASC";
        break;
    case 'price_desc':
        $sql .= " ORDER BY p.price DESC";
        break;
    case 'newest':
        $sql .= " ORDER BY p.created_at DESC";
        break;
    default:
        $sql .= " ORDER BY p.is_hit DESC, p.created_at DESC";
}

// ============================================
// ПАГИНАЦИЯ
// ============================================
$count_sql = "SELECT COUNT(*) FROM products p 
              JOIN categories c ON p.category_id = c.id";
if (!empty($where_conditions)) {
    $count_sql .= " WHERE " . implode(" AND ", $where_conditions);
}
$count_stmt = $pdo->prepare($count_sql);
$count_stmt->execute($params);
$total_products = $count_stmt->fetchColumn();
$total_pages = ceil($total_products / $per_page);

$sql .= " LIMIT ? OFFSET ?";
$params[] = $per_page;
$params[] = $offset;

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

// ============================================
// ТЕКУЩАЯ КАТЕГОРИЯ
// ============================================
$current_category = null;
if (!empty($category_slug)) {
    foreach ($categories as $cat) {
        if ($cat['slug'] === $category_slug) {
            $current_category = $cat;
            break;
        }
    }
}

$page_title = $current_category ? $current_category['name'] : 'Каталог товаров';
include_header($page_title);
?>

<!-- ============================================
     ХЛЕБНЫЕ КРОШКИ
============================================= -->
<div class="breadcrumbs">
    <a href="<?= SITE_URL ?>/">Главная</a> / 
    <?php if ($current_category): ?>
        <a href="<?= SITE_URL ?>/catalog.php">Каталог</a> / 
        <?= clean($current_category['name']) ?>
    <?php else: ?>
        Каталог
    <?php endif; ?>
</div>

<!-- ============================================
     ЗАГОЛОВОК
============================================= -->
<h1 class="page-title"><?= clean($page_title) ?></h1>

<!-- ============================================
     ОБЁРТКА КАТАЛОГА (ФИЛЬТРЫ + ТОВАРЫ)
============================================= -->
<div class="catalog-wrapper">
    
    <!-- ============================================
         БОКОВАЯ ПАНЕЛЬ С ФИЛЬТРАМИ
    ============================================== -->
    <aside class="filters">
        
        <!-- КАТЕГОРИИ -->
        <div class="filter-section">
            <h3 class="filter-title">📂 Категории</h3>
            <div class="filter-options">
                <div class="filter-option">
                    <input type="radio" name="category" id="cat-all" value="" 
                           <?= empty($category_slug) ? 'checked' : '' ?>
                           onchange="applyFilter('category', this.value)">
                    <label for="cat-all">Все товары</label>
                </div>
                <?php foreach ($categories as $cat): ?>
                    <div class="filter-option">
                        <input type="radio" name="category" id="cat-<?= $cat['slug'] ?>" 
                               value="<?= $cat['slug'] ?>"
                               <?= $category_slug === $cat['slug'] ? 'checked' : '' ?>
                               onchange="applyFilter('category', this.value)">
                        <label for="cat-<?= $cat['slug'] ?>"><?= clean($cat['name']) ?></label>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        
        <!-- ЦЕНА -->
        <div class="filter-section">
            <h3 class="filter-title">💰 Цена, ₽</h3>
            <div class="price-range">
                <input type="number" class="price-input" placeholder="От" 
                       id="min-price" value="<?= $min_price ?>">
                <input type="number" class="price-input" placeholder="До" 
                       id="max-price" value="<?= $max_price ?>">
            </div>
            <button class="btn btn-small" onclick="applyPriceFilter()" 
                    style="margin-top: 10px; width: 100%;">
                Применить
            </button>
        </div>
        
        <!-- СОРТИРОВКА -->
        <div class="filter-section">
            <h3 class="filter-title">🔀 Сортировка</h3>
            <div class="filter-options">
                <div class="filter-option">
                    <input type="radio" name="sort" id="sort-popular" value="popular"
                           <?= $sort === 'popular' ? 'checked' : '' ?>
                           onchange="applyFilter('sort', this.value)">
                    <label for="sort-popular">По популярности</label>
                </div>
                <div class="filter-option">
                    <input type="radio" name="sort" id="sort-price-asc" value="price_asc"
                           <?= $sort === 'price_asc' ? 'checked' : '' ?>
                           onchange="applyFilter('sort', this.value)">
                    <label for="sort-price-asc">Цена: по возрастанию</label>
                </div>
                <div class="filter-option">
                    <input type="radio" name="sort" id="sort-price-desc" value="price_desc"
                           <?= $sort === 'price_desc' ? 'checked' : '' ?>
                           onchange="applyFilter('sort', this.value)">
                    <label for="sort-price-desc">Цена: по убыванию</label>
                </div>
                <div class="filter-option">
                    <input type="radio" name="sort" id="sort-newest" value="newest"
                           <?= $sort === 'newest' ? 'checked' : '' ?>
                           onchange="applyFilter('sort', this.value)">
                    <label for="sort-newest">Сначала новые</label>
                </div>
            </div>
        </div>
        
        <!-- СБРОСИТЬ ФИЛЬТРЫ -->
        <div class="filter-section">
            <button class="btn btn-secondary" onclick="resetFilters()" 
                    style="width: 100%;">
                🔄 Сбросить фильтры
            </button>
        </div>
        
    </aside>
    
    <!-- ============================================
         СЕТКА ТОВАРОВ
    ============================================== -->
    <main class="catalog-main">
        
        <!-- ИНФОРМАЦИЯ О НАЙДЕННЫХ ТОВАРАХ -->
        <div class="catalog-header">
            <div class="found-count">
                Найдено <strong><?= $total_products ?></strong> товаров
            </div>
        </div>
        
        <!-- ТОВАРЫ -->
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
                                        <?php 
                                        $discounted_price = $product['price'] * (1 - $product['discount'] / 100);
                                        echo format_price($discounted_price);
                                        ?>
                                    <?php else: ?>
                                        <?= format_price($product['price']) ?>
                                    <?php endif; ?>
                                </span>
                                <a href="<?= SITE_URL ?>/product.php?id=<?= $product['id'] ?>" 
                                   class="add-to-cart" 
                                   title="Подробнее">→</a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <!-- ПАГИНАЦИЯ -->
            <?php if ($total_pages > 1): ?>
                <div class="pagination">
                    <?php if ($page > 1): ?>
                        <a href="<?= buildCatalogUrl(['page' => $page - 1]) ?>" class="page-btn">←</a>
                    <?php endif; ?>
                    
                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <?php if ($i == 1 || $i == $total_pages || abs($i - $page) <= 2): ?>
                            <a href="<?= buildCatalogUrl(['page' => $i]) ?>" 
                               class="page-btn <?= $i === $page ? 'active' : '' ?>">
                                <?= $i ?>
                            </a>
                        <?php elseif (abs($i - $page) === 3): ?>
                            <span class="page-btn">...</span>
                        <?php endif; ?>
                    <?php endfor; ?>
                    
                    <?php if ($page < $total_pages): ?>
                        <a href="<?= buildCatalogUrl(['page' => $page + 1]) ?>" class="page-btn">→</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
            
        <?php else: ?>
            <div class="cart-empty">
                <div class="cart-empty-icon">🔍</div>
                <h2>Товары не найдены</h2>
                <p>Попробуйте изменить параметры фильтрации</p>
                <button onclick="resetFilters()" class="btn" style="display: inline-block; width: auto; padding: 12px 30px;">
                    Сбросить фильтры
                </button>
            </div>
        <?php endif; ?>
        
    </main>
</div>

<!-- ============================================
     JAVASCRIPT ДЛЯ ФИЛЬТРОВ
============================================= -->
<script>
// Применение фильтра (категория, сортировка)
function applyFilter(type, value) {
    const url = new URL(window.location.href);
    if (value) {
        url.searchParams.set(type, value);
    } else {
        url.searchParams.delete(type);
    }
    url.searchParams.delete('page'); // Сбрасываем пагинацию
    window.location.href = url.toString();
}

// Применение фильтра по цене
function applyPriceFilter() {
    const minPrice = document.getElementById('min-price').value;
    const maxPrice = document.getElementById('max-price').value;
    
    const url = new URL(window.location.href);
    url.searchParams.set('min_price', minPrice);
    url.searchParams.set('max_price', maxPrice);
    url.searchParams.delete('page');
    window.location.href = url.toString();
}

// Сброс всех фильтров
function resetFilters() {
    window.location.href = '<?= SITE_URL ?>/catalog.php';
}

// Функция для построения URL с параметрами
function buildCatalogUrl(params) {
    const url = new URL('<?= SITE_URL ?>/catalog.php');
    const currentParams = new URLSearchParams(window.location.search);
    
    // Сохраняем текущие параметры
    for (let [key, value] of currentParams) {
        if (key !== 'page') {
            url.searchParams.set(key, value);
        }
    }
    
    // Добавляем новые параметры
    for (let [key, value] of Object.entries(params)) {
        url.searchParams.set(key, value);
    }
    
    return url.toString();
}
</script>

<?php include_footer(); ?>

<?php
// ============================================
// ВСПОМОГАТЕЛЬНАЯ ФУНКЦИЯ ДЛЯ ПОСТРОЕНИЯ URL
// ============================================
function buildCatalogUrl($params = []) {
    $url = SITE_URL . '/catalog.php';
    $query_params = [];
    
    // Сохраняем текущие параметры
    foreach ($_GET as $key => $value) {
        if ($key !== 'page') {
            $query_params[$key] = $value;
        }
    }
    
    // Добавляем новые параметры
    $query_params = array_merge($query_params, $params);
    
    if (!empty($query_params)) {
        $url .= '?' . http_build_query($query_params);
    }
    
    return $url;
}
?>
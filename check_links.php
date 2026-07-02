<?php
// check_links.php - Проверка всех ссылок на сайте

$links_to_check = [
    '/' => 'index.php',
    '/catalog.php' => 'Каталог',
    '/catalog.php?category=vinyl' => 'Винил',
    '/catalog.php?category=player' => 'Проигрыватели',
    '/catalog.php?category=acoustic' => 'Акустика',
    '/catalog.php?category=hifi' => 'Hi-Fi',
    '/login.php' => 'Вход',
    '/register.php' => 'Регистрация',
    '/cart.php' => 'Корзина',
    '/favorites.php' => 'Избранное',
    '/users.php' => 'Профиль',
];

echo "<h1>Проверка ссылок сайта</h1>";
echo "<table border='1' cellpadding='10' style='border-collapse: collapse; width: 100%;'>";
echo "<tr><th>URL</th><th>Страница</th><th>Статус</th></tr>";

foreach ($links_to_check as $url => $name) {
    $full_url = 'http://audiotopia.local' . $url;
    $ch = curl_init($full_url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_NOBODY, true);
    curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    $status = $http_code == 200 ? '✅ OK' : '❌ Error ' . $http_code;
    $color = $http_code == 200 ? 'green' : 'red';
    
    echo "<tr>";
    echo "<td><a href='$full_url' target='_blank'>$url</a></td>";
    echo "<td>$name</td>";
    echo "<td style='color: $color;'>$status</td>";
    echo "</tr>";
}

echo "</table>";
?>
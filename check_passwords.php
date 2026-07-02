<?php
// check_passwords.php - Проверка паролей в БД

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/database.php';

echo "<h1>Проверка паролей пользователей</h1>";

// Получаем всех пользователей
$stmt = $pdo->query("SELECT id, email, role FROM users");
$users = $stmt->fetchAll();

echo "<table border='1' cellpadding='10' style='border-collapse: collapse;'>";
echo "<tr><th>Email</th><th>Роль</th><th>Проверка пароля 'password'</th></tr>";

foreach ($users as $user) {
    // Проверяем пароль 'password'
    $stmt = $pdo->prepare("SELECT password_hash FROM users WHERE id = ?");
    $stmt->execute([$user['id']]);
    $hash = $stmt->fetchColumn();
    
    $isValid = password_verify('password', $hash);
    $status = $isValid ? '✅ Работает' : '❌ Не работает';
    $color = $isValid ? 'green' : 'red';
    
    echo "<tr>";
    echo "<td>{$user['email']}</td>";
    echo "<td>{$user['role']}</td>";
    echo "<td style='color: $color;'><strong>$status</strong></td>";
    echo "</tr>";
}

echo "</table>";

echo "<br><h2>Если пароли не работают:</h2>";
echo "<p>Выполните этот SQL запрос в phpMyAdmin для обновления пароля:</p>";
echo "<pre style='background: #f0f0f0; padding: 15px; border-radius: 5px;'>";
echo "UPDATE users SET password_hash = '" . password_hash('password', PASSWORD_DEFAULT) . "' WHERE email = 'user@audiotopia.ru';";
echo "</pre>";

// Кнопка для обновления пароля
if (isset($_GET['fix'])) {
    $new_hash = password_hash('password', PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("UPDATE users SET password_hash = ? WHERE email = ?");
    $stmt->execute([$new_hash, 'user@audiotopia.ru']);
    $stmt = $pdo->prepare("UPDATE users SET password_hash = ? WHERE email = ?");
    $stmt->execute([$new_hash, 'admin@audiotopia.ru']);
    echo "<p style='color: green; font-weight: bold;'>✅ Пароли обновлены! Теперь используйте: <strong>password</strong></p>";
}

echo "<br><a href='?fix=1' style='background: #e94560; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; display: inline-block;'>🔧 Исправить пароли автоматически</a>";
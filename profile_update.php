<?php
/**
 * profile_update.php - Обновление профиля и пароля
 */

require_once __DIR__ . '/functions.php';

if (!is_logged_in()) {
    redirect('/login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$action = $_POST['action'] ?? 'profile';

if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
    set_message('error', 'Ошибка безопасности');
    redirect('/users.php');
    exit;
}

if ($action === 'profile') {
    $first_name = trim($_POST['first_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');

    if (empty($first_name) || empty($last_name) || empty($email)) {
        set_message('error', 'Заполните обязательные поля');
        redirect('/users.php');
        exit;
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        set_message('error', 'Некорректный email');
        redirect('/users.php');
        exit;
    }

    try {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $stmt->execute([$email, $user_id]);
        if ($stmt->fetch()) {
            set_message('error', 'Email уже используется');
            redirect('/users.php');
            exit;
        }

        $stmt = $pdo->prepare("UPDATE users SET first_name=?, last_name=?, email=?, phone=? WHERE id=?");
        $stmt->execute([$first_name, $last_name, $email, $phone, $user_id]);
        
        set_message('success', '✅ Профиль обновлён');
        $_SESSION['user_name'] = $first_name;
        $_SESSION['user_email'] = $email;
        
    } catch (PDOException $e) {
        set_message('error', 'Ошибка БД');
    }

} elseif ($action === 'password') {
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
        set_message('error', 'Заполните все поля');
        redirect('/users.php#password');
        exit;
    }

    if (strlen($new_password) < 6) {
        set_message('error', 'Пароль должен содержать минимум 6 символов');
        redirect('/users.php#password');
        exit;
    }

    if ($new_password !== $confirm_password) {
        set_message('error', 'Пароли не совпадают');
        redirect('/users.php#password');
        exit;
    }

    try {
        $stmt = $pdo->prepare("SELECT password_hash FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        $user = $stmt->fetch();

        if (!password_verify($current_password, $user['password_hash'])) {
            set_message('error', 'Текущий пароль неверный');
            redirect('/users.php#password');
            exit;
        }

        $new_hash = password_hash($new_password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
        $stmt->execute([$new_hash, $user_id]);
        
        set_message('success', '✅ Пароль изменён');
        
    } catch (PDOException $e) {
        set_message('error', 'Ошибка при смене пароля');
    }
}

redirect('/users.php');
exit;
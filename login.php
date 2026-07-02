<?php
/**
 * login.php - Страница входа
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/functions.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    
    try {
        $stmt = $pdo->prepare("SELECT id, email, password_hash, role, first_name FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        
        if ($user && password_verify($password, $user['password_hash'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_role'] = $user['role'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['user_name'] = $user['first_name'];
            
            set_message('success', '🎉 С возвращением!');
            
            if ($user['role'] === 'admin') {
                header("Location: /admin/index.php");
            } else {
                header("Location: /users.php");
            }
            exit;
        } else {
            $error = 'Неверный email или пароль';
        }
    } catch (PDOException $e) {
        $error = 'Ошибка базы данных';
        error_log($e->getMessage());
    }
}

$csrf_token = generate_csrf_token();
include_header('Вход');
?>

<section class="auth-container">
    <h1 class="auth-title">Вход в аккаунт</h1>
    
    <?php if (isset($error)): ?>
        <div class="alert alert-error"><?= clean($error) ?></div>
    <?php endif; ?>
    
    <form method="POST">
        <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
        
        <div class="form-group">
            <label>Email</label>
            <input type="email" name="email" required value="<?= $_POST['email'] ?? '' ?>" placeholder="user@audiotopia.ru">
        </div>
        
        <div class="form-group">
            <label>Пароль</label>
            <input type="password" name="password" required placeholder="••••••••">
        </div>
        
        <button type="submit" class="btn">Войти</button>
    </form>
    
    <p class="auth-footer">
        Впервые на сайте? <a href="/register.php">Зарегистрируйтесь</a>
    </p>
</section>

<?php include_footer(); ?>
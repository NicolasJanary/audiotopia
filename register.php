<?php
/**
 * register.php - Регистрация с улучшенной валидацией
 */
require_once __DIR__ . '/functions.php';

if (is_logged_in()) {
    redirect('/users.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        set_message('error', 'Ошибка безопасности');
        redirect('/register.php');
        exit;
    }

    $first_name = trim($_POST['first_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $password_confirm = $_POST['password_confirm'] ?? '';
    $agree = isset($_POST['agree']);
    $notifications = isset($_POST['notifications']);

    $errors = [];

    // Валидация имени
    if (strlen($first_name) < 2) {
        $errors[] = 'Имя должно содержать минимум 2 символа';
    } elseif (!preg_match('/^[a-zA-Zа-яА-ЯёЁ\s\-]+$/u', $first_name)) {
        $errors[] = 'Имя может содержать только буквы';
    }

    // Валидация фамилии
    if (strlen($last_name) < 2) {
        $errors[] = 'Фамилия должна содержать минимум 2 символа';
    } elseif (!preg_match('/^[a-zA-Zа-яА-ЯёЁ\s\-]+$/u', $last_name)) {
        $errors[] = 'Фамилия может содержать только буквы';
    }

    // Валидация email
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Некорректный email';
    }

    // Проверка уникальности email
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        $errors[] = 'Email уже зарегистрирован';
    }

    // Валидация телефона
    if (!empty($phone)) {
        $phone_clean = preg_replace('/[\s\-\+\(\)]/', '', $phone);
        if (!preg_match('/^\d{10,12}$/', $phone_clean)) {
            $errors[] = 'Некорректный номер телефона';
        }
    }

    // Валидация пароля
    if (strlen($password) < 8) {
        $errors[] = 'Пароль должен содержать минимум 8 символов';
    }
    if (!preg_match('/[A-Za-zА-Яа-я]/', $password)) {
        $errors[] = 'Пароль должен содержать буквы';
    }
    if (!preg_match('/[0-9]/', $password)) {
        $errors[] = 'Пароль должен содержать хотя бы одну цифру';
    }
    if ($password !== $password_confirm) {
        $errors[] = 'Пароли не совпадают';
    }

    // Согласие
    if (!$agree) {
        $errors[] = 'Необходимо согласие на обработку персональных данных';
    }

    if (empty($errors)) {
        $password_hash = password_hash($password, PASSWORD_DEFAULT);
        try {
            $stmt = $pdo->prepare("INSERT INTO users (first_name, last_name, email, phone, password, role, created_at) VALUES (?, ?, ?, ?, ?, 'user', NOW())");
            $stmt->execute([$first_name, $last_name, $email, $phone, $password_hash]);
            $user_id = $pdo->lastInsertId();

            // Автоматический вход после регистрации
            $_SESSION['user_id'] = $user_id;
            $_SESSION['user_email'] = $email;
            $_SESSION['user_name'] = $first_name;
            $_SESSION['user_role'] = 'user';
            $_SESSION['logged_in'] = true;

            set_message('success', '✅ Регистрация успешна! Добро пожаловать в Аудиотопию!');
            redirect('/users.php');
        } catch (PDOException $e) {
            set_message('error', 'Ошибка регистрации. Попробуйте позже.');
        }
    } else {
        $_SESSION['reg_errors'] = $errors;
        $_SESSION['reg_old'] = compact('first_name', 'last_name', 'email', 'phone');
        redirect('/register.php');
    }
}

$csrf_token = generate_csrf_token();
$old = $_SESSION['reg_old'] ?? [];
unset($_SESSION['reg_old']);
$reg_errors = $_SESSION['reg_errors'] ?? [];
unset($_SESSION['reg_errors']);

include_header('Регистрация');
?>

<section class="auth-container" style="max-width: 550px;">
    <h1 class="auth-title">Регистрация</h1>
    <p style="text-align: center; color: var(--text-light); margin-bottom: 30px; font-size: 14px;">
        Создайте аккаунт для покупок и отслеживания заказов
    </p>

    <?php if (!empty($reg_errors)): ?>
        <div style="background: #ffebee; border: 1px solid #d63031; border-radius: 8px; padding: 15px; margin-bottom: 20px;">
            <strong style="color: #d63031; display: block; margin-bottom: 8px;">⚠️ Исправьте ошибки:</strong>
            <?php foreach ($reg_errors as $error): ?>
                <div style="color: #d63031; font-size: 14px; margin: 5px 0;">• <?= clean($error) ?></div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form method="POST" id="registerForm" novalidate>
        <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">

        <!-- Имя и фамилия в одну строку -->
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 20px;">
            <div class="form-group" style="margin-bottom: 0;">
                <label>Фамилия *</label>
                <input type="text" name="last_name" 
                       id="lastNameInput"
                       value="<?= clean($old['last_name'] ?? '') ?>" 
                       required
                       pattern="[a-zA-Zа-яА-ЯёЁ\s\-]{2,}"
                       title="Минимум 2 символа, только буквы"
                       style="width: 100%; padding: 12px 15px; border: 1px solid var(--border-color); border-radius: 8px; font-size: 14px;">
                <small id="lastNameError" style="color: #d63031; font-size: 12px; display: none; margin-top: 5px;">
                    ✗ Только буквы разрешены
                </small>
            </div>
            <div class="form-group" style="margin-bottom: 0;">
                <label>Имя *</label>
                <input type="text" name="first_name" 
                       id="firstNameInput"
                       value="<?= clean($old['first_name'] ?? '') ?>" 
                       required
                       pattern="[a-zA-Zа-яА-ЯёЁ\s\-]{2,}"
                       title="Минимум 2 символа, только буквы"
                       style="width: 100%; padding: 12px 15px; border: 1px solid var(--border-color); border-radius: 8px; font-size: 14px;">
                <small id="firstNameError" style="color: #d63031; font-size: 12px; display: none; margin-top: 5px;">
                    ✗ Только буквы разрешены
                </small>
            </div>
        </div>

        <div class="form-group">
            <label>Email *</label>
            <input type="email" name="email" 
                   value="<?= clean($old['email'] ?? '') ?>" 
                   required
                   placeholder="example@mail.ru"
                   style="width: 100%; padding: 12px 15px; border: 1px solid var(--border-color); border-radius: 8px; font-size: 14px;">
        </div>

        <div class="form-group">
            <label>Телефон</label>
            <input type="tel" name="phone" 
                   id="phoneInput"
                   value="<?= clean($old['phone'] ?? '') ?>" 
                   placeholder="+7 (999) 000-00-00"
                   style="width: 100%; padding: 12px 15px; border: 1px solid var(--border-color); border-radius: 8px; font-size: 14px;">
            <small style="color: var(--text-light); font-size: 12px;">Необязательно, но поможет при доставке</small>
        </div>

        <div class="form-group">
            <label>Пароль *</label>
            <input type="password" name="password" 
                   required 
                   id="regPassword" 
                   minlength="8"
                   placeholder="Минимум 8 символов"
                   style="width: 100%; padding: 12px 15px; border: 1px solid var(--border-color); border-radius: 8px; font-size: 14px;">
            
            <!-- Индикатор силы пароля -->
            <div style="margin-top: 10px; padding: 12px; background: var(--bg-light); border-radius: 8px;">
                <div style="height: 4px; background: var(--border-color); border-radius: 2px; margin-bottom: 8px; overflow: hidden;">
                    <div class="strength-bar" id="strengthBar" style="height: 100%; width: 0%; background: var(--border-color); transition: all 0.3s;"></div>
                </div>
                <div style="font-size: 12px; color: var(--text-light);" id="strengthText">Надёжность пароля</div>
            </div>

            <!-- Требования к паролю -->
            <ul style="margin-top: 10px; list-style: none; padding: 12px; background: var(--bg-light); border-radius: 8px; font-size: 12px;">
                <li id="req-length" style="color: var(--text-light); padding: 4px 0; transition: color 0.3s;">✗ Минимум 8 символов</li>
                <li id="req-letter" style="color: var(--text-light); padding: 4px 0; transition: color 0.3s;">✗ Содержит буквы</li>
                <li id="req-number" style="color: var(--text-light); padding: 4px 0; transition: color 0.3s;">✗ Содержит цифры</li>
                <li id="req-special" style="color: var(--text-light); padding: 4px 0; transition: color 0.3s;">✗ Содержит спецсимвол (рекомендуется)</li>
            </ul>
        </div>

        <div class="form-group">
            <label>Подтвердите пароль *</label>
            <input type="password" name="password_confirm" 
                   required 
                   id="regPasswordConfirm"
                   placeholder="Повторите пароль"
                   style="width: 100%; padding: 12px 15px; border: 1px solid var(--border-color); border-radius: 8px; font-size: 14px;">
            <div id="passwordMatchError" style="color: #d63031; font-size: 12px; margin-top: 5px; display: none;">
                ✗ Пароли не совпадают
            </div>
        </div>

        <div class="form-group" style="margin: 20px 0;">
            <label style="display: flex; align-items: flex-start; gap: 10px; cursor: pointer; font-size: 14px; color: var(--text-light);">
                <input type="checkbox" name="agree" id="agree" required 
                       style="width: 18px; height: 18px; margin-top: 2px; accent-color: var(--primary-color);">
                <span>Я согласен на <a href="#" style="color: var(--primary-color); text-decoration: underline;">обработку персональных данных</a> *</span>
            </label>
        </div>

        <div class="form-group" style="margin-bottom: 25px;">
            <label style="display: flex; align-items: center; gap: 10px; cursor: pointer; font-size: 14px; color: var(--text-light);">
                <input type="checkbox" name="notifications" id="notifications"
                       style="width: 18px; height: 18px; accent-color: var(--primary-color);">
                <span>Получать уведомления о скидках и акциях</span>
            </label>
        </div>

        <button type="submit" class="btn" id="submitBtn">Зарегистрироваться</button>
    </form>

    <p class="auth-footer">Уже есть аккаунт? <a href="/login.php">Войти</a></p>
</section>

<script>
(function() {
    const passwordInput = document.getElementById('regPassword');
    const confirmInput = document.getElementById('regPasswordConfirm');
    const strengthBar = document.getElementById('strengthBar');
    const strengthText = document.getElementById('strengthText');
    const reqLength = document.getElementById('req-length');
    const reqLetter = document.getElementById('req-letter');
    const reqNumber = document.getElementById('req-number');
    const reqSpecial = document.getElementById('req-special');
    const matchError = document.getElementById('passwordMatchError');
    const phoneInput = document.getElementById('phoneInput');
    const submitBtn = document.getElementById('submitBtn');
    const form = document.getElementById('registerForm');
    
    // Поля имени и фамилии
    const firstNameInput = document.getElementById('firstNameInput');
    const lastNameInput = document.getElementById('lastNameInput');
    const firstNameError = document.getElementById('firstNameError');
    const lastNameError = document.getElementById('lastNameError');

    // ============================================
    // ЗАПРЕТ ВВОДА ЦИФР В ИМЯ И ФАМИЛИЮ
    // ============================================
    
    // Функция для обработки полей имени/фамилии
    function setupNameInput(input, errorElement) {
        if (!input) return;
        
        input.addEventListener('input', function(e) {
            const originalValue = e.target.value;
            // Удаляем все цифры
            const cleanValue = originalValue.replace(/\d/g, '');
            
            // Если были удалены цифры
            if (originalValue !== cleanValue) {
                e.target.value = cleanValue;
                
                // Показываем ошибку на короткое время
                if (errorElement) {
                    errorElement.style.display = 'block';
                    setTimeout(() => {
                        errorElement.style.display = 'none';
                    }, 2000);
                }
                
                // Визуальная обратная связь - красная рамка на мгновение
                e.target.style.borderColor = '#d63031';
                setTimeout(() => {
                    e.target.style.borderColor = 'var(--border-color)';
                }, 500);
            }
        });
        
        // Также блокируем вставку цифр через paste
        input.addEventListener('paste', function(e) {
            e.preventDefault();
            const pasteData = (e.clipboardData || window.clipboardData).getData('text');
            const cleanData = pasteData.replace(/\d/g, '');
            
            // Вставляем только очищенные данные
            const start = e.target.selectionStart;
            const end = e.target.selectionEnd;
            const currentValue = e.target.value;
            e.target.value = currentValue.substring(0, start) + cleanData + currentValue.substring(end);
            
            // Устанавливаем курсор в правильное место
            e.target.selectionStart = e.target.selectionEnd = start + cleanData.length;
            
            if (pasteData !== cleanData && errorElement) {
                errorElement.style.display = 'block';
                setTimeout(() => {
                    errorElement.style.display = 'none';
                }, 2000);
            }
        });
        
        // Блокируем ввод цифр через keydown (дополнительная защита)
        input.addEventListener('keydown', function(e) {
            // Разрешаем: Backspace, Delete, Tab, Escape, Enter, стрелки
            if ([46, 8, 9, 27, 13, 110, 190].indexOf(e.keyCode) !== -1 ||
                // Разрешаем Ctrl+A, Ctrl+C, Ctrl+V, Ctrl+X
                (e.keyCode === 65 && (e.ctrlKey || e.metaKey)) ||
                (e.keyCode === 67 && (e.ctrlKey || e.metaKey)) ||
                (e.keyCode === 86 && (e.ctrlKey || e.metaKey)) ||
                (e.keyCode === 88 && (e.ctrlKey || e.metaKey)) ||
                // Разрешаем Home, End
                (e.keyCode >= 35 && e.keyCode <= 40)) {
                return;
            }
            // Блокируем цифры (0-9 на основной клавиатуре и на numpad)
            if ((e.keyCode >= 48 && e.keyCode <= 57) || (e.keyCode >= 96 && e.keyCode <= 105)) {
                e.preventDefault();
                if (errorElement) {
                    errorElement.style.display = 'block';
                    setTimeout(() => {
                        errorElement.style.display = 'none';
                    }, 1500);
                }
            }
        });
    }
    
    // Применяем к обоим полям
    setupNameInput(firstNameInput, firstNameError);
    setupNameInput(lastNameInput, lastNameError);

    // ============================================
    // МАСКА ДЛЯ ТЕЛЕФОНА
    // ============================================
    
    if (phoneInput) {
        phoneInput.addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, '');
            if (value.startsWith('7') || value.startsWith('8')) {
                value = value.substring(1);
            }
            let formatted = '+7';
            if (value.length > 0) formatted += ' (' + value.substring(0, 3);
            if (value.length >= 3) formatted += ') ' + value.substring(3, 6);
            if (value.length >= 6) formatted += '-' + value.substring(6, 8);
            if (value.length >= 8) formatted += '-' + value.substring(8, 10);
            e.target.value = formatted;
        });
    }

    // ============================================
    // ПРОВЕРКА СИЛЫ ПАРОЛЯ
    // ============================================
    
    if (passwordInput) {
        passwordInput.addEventListener('input', function() {
            const password = this.value;
            let strength = 0;

            const hasLength = password.length >= 8;
            const hasLetter = /[A-Za-zА-Яа-я]/.test(password);
            const hasNumber = /[0-9]/.test(password);
            const hasSpecial = /[^A-Za-z0-9А-Яа-я]/.test(password);

            if (hasLength) strength++;
            if (hasLetter && hasNumber) strength++;
            if (hasSpecial) strength++;
            if (password.length >= 12) strength++;

            // Обновляем индикатор
            const colors = ['#d63031', '#fdcb6e', '#00b894', '#0984e3'];
            const texts = ['Слабый', 'Средний', 'Надёжный', 'Очень надёжный'];
            const widths = ['25%', '50%', '75%', '100%'];

            if (password.length === 0) {
                strengthBar.style.width = '0%';
                strengthBar.style.background = 'var(--border-color)';
                strengthText.textContent = 'Надёжность пароля';
            } else {
                const idx = Math.min(strength, 3);
                strengthBar.style.width = widths[idx];
                strengthBar.style.background = colors[idx];
                strengthText.textContent = texts[idx];
                strengthText.style.color = colors[idx];
            }

            // Обновляем требования
            reqLength.textContent = (hasLength ? '✓' : '✗') + ' Минимум 8 символов';
            reqLength.style.color = hasLength ? 'var(--success)' : 'var(--text-light)';

            reqLetter.textContent = (hasLetter ? '✓' : '✗') + ' Содержит буквы';
            reqLetter.style.color = hasLetter ? 'var(--success)' : 'var(--text-light)';

            reqNumber.textContent = (hasNumber ? '✓' : '✗') + ' Содержит цифры';
            reqNumber.style.color = hasNumber ? 'var(--success)' : 'var(--text-light)';

            reqSpecial.textContent = (hasSpecial ? '✓' : '✗') + ' Содержит спецсимвол (рекомендуется)';
            reqSpecial.style.color = hasSpecial ? 'var(--success)' : 'var(--text-light)';

            // Проверяем совпадение паролей
            checkPasswordMatch();
        });
    }

    // ============================================
    // ПРОВЕРКА СОВПАДЕНИЯ ПАРОЛЕЙ
    // ============================================
    
    function checkPasswordMatch() {
        if (!passwordInput || !confirmInput) return;
        const password = passwordInput.value;
        const confirm = confirmInput.value;

        if (confirm.length === 0) {
            matchError.style.display = 'none';
            confirmInput.style.borderColor = 'var(--border-color)';
            return;
        }

        if (password !== confirm) {
            matchError.style.display = 'block';
            confirmInput.style.borderColor = '#d63031';
        } else {
            matchError.style.display = 'none';
            confirmInput.style.borderColor = 'var(--success)';
        }
    }

    if (confirmInput) {
        confirmInput.addEventListener('input', checkPasswordMatch);
    }

    // ============================================
    // ВАЛИДАЦИЯ ПРИ ОТПРАВКЕ ФОРМЫ
    // ============================================
    
    if (form) {
        form.addEventListener('submit', function(e) {
            const password = passwordInput ? passwordInput.value : '';
            const confirm = confirmInput ? confirmInput.value : '';
            const firstName = firstNameInput ? firstNameInput.value : '';
            const lastName = lastNameInput ? lastNameInput.value : '';

            // Проверка имени и фамилии на цифры (двойная защита)
            if (/\d/.test(firstName)) {
                e.preventDefault();
                alert('Имя не должно содержать цифры!');
                if (firstNameInput) firstNameInput.focus();
                return false;
            }
            
            if (/\d/.test(lastName)) {
                e.preventDefault();
                alert('Фамилия не должна содержать цифры!');
                if (lastNameInput) lastNameInput.focus();
                return false;
            }

            if (password !== confirm) {
                e.preventDefault();
                alert('Пароли не совпадают!');
                if (confirmInput) confirmInput.focus();
                return false;
            }

            if (password.length < 8) {
                e.preventDefault();
                alert('Пароль должен содержать минимум 8 символов!');
                if (passwordInput) passwordInput.focus();
                return false;
            }

            // Блокируем кнопку на время отправки
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.textContent = 'Регистрация...';
                submitBtn.style.opacity = '0.7';
            }
        });
    }
})();
</script>

<?php include_footer(); ?>
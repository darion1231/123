<?php
require_once 'config.php';
session_start();

$message = ''; 
$errors = []; 
$data = [];
$login_attempts = $_SESSION['login_attempts'] ?? 0;
$lockout_time = $_SESSION['lockout_time'] ?? 0;

if($_POST) {
    $data = [
        'login' => trim($_POST['login'] ?? ''),
        'password' => $_POST['password'] ?? ''
    ];

    // АДМИН ВХОД
    if($data['login'] === 'Admin' && $data['password'] === 'P@ssw0rd') {
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['login_attempts'] = 0;
        header('Location: admin.php');
        exit;
    }

    if($login_attempts >= 5 && time() - $lockout_time < 300) {
        $errors[] = 'Слишком много попыток. Подождите 5 минут.';
    } else {
        $stmt = $pdo->prepare('SELECT id, login, password FROM users WHERE login = ?');
        $stmt->execute([$data['login']]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if($user && password_verify($data['password'], $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_login'] = $user['login'];
            $_SESSION['login_attempts'] = 0;
            header('Location: dashboard.php');
            exit;
        } else {
            $_SESSION['login_attempts'] = $login_attempts + 1;
            $_SESSION['lockout_time'] = time();
            $errors[] = 'Неверный логин или пароль';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Вход - АрендаЖильё.ру</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

        html, body {
            height: 100%;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f5f5;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
        }

        .header {
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
            color: white;
            padding: 30px 0;
            text-align: center;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            flex-shrink: 0;
        }

        .header h1 {
            font-size: 36px;
            margin-bottom: 10px;
        }

        .header p {
            font-size: 16px;
            opacity: 0.9;
        }

        .container {
            max-width: 450px;
            margin: 0 auto;
            padding: 40px 20px;
            flex: 1 0 auto;
            width: 100%;
        }

        .nav {
            background: white;
            box-shadow: 0 2px 20px rgba(0,0,0,0.08);
            position: sticky;
            top: 0;
            z-index: 100;
            flex-shrink: 0;
        }

        .nav-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 15px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo {
            font-size: 24px;
            font-weight: bold;
            background: linear-gradient(135deg, #1e3c72, #2a5298);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
            text-decoration: none;
        }

        .nav-links {
            display: flex;
            gap: 25px;
        }

        .nav-links a {
            text-decoration: none;
            color: #333;
            font-weight: 500;
            transition: color 0.3s;
        }

        .nav-links a:hover {
            color: #1e3c72;
        }

        .card {
            background: white;
            border-radius: 16px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            padding: 40px;
        }

        h2 {
            color: #1f2937;
            margin-bottom: 32px;
            text-align: center;
            font-size: 28px;
        }

        .form-group { margin-bottom: 24px; }

        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #374151;
            font-size: 14px;
        }

        input {
            width: 100%;
            padding: 12px;
            border: 2px solid #e5e7eb;
            border-radius: 8px;
            font-size: 16px;
            transition: all 0.2s;
        }

        input:focus {
            border-color: #667eea;
            outline: none;
            box-shadow: 0 0 0 3px rgba(102,126,234,0.1);
        }

        .error { border-color: #ef4444 !important; background: #fef2f2; }
        .error-msg {
            color: #dc2626;
            font-size: 12px;
            margin-top: 6px;
            display: none;
        }

        .server-error {
            background: #fee2e2;
            color: #991b1b;
            padding: 16px;
            border-radius: 8px;
            margin-bottom: 24px;
        }

        .server-error ul { margin-left: 20px; margin-top: 8px; }

        button {
            width: 100%;
            padding: 14px;
            background: #667eea;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s;
        }

        button:hover:not(:disabled) { background: #5a67d8; }
        button:disabled { background: #9ca3af; cursor: not-allowed; }

        .link-btn {
            display: block;
            text-align: center;
            margin-top: 24px;
            color: #667eea;
            text-decoration: none;
            font-weight: 600;
        }

        .link-btn:hover { text-decoration: underline; }

        .attempts {
            background: #fffbeb;
            border: 1px solid #fde68a;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            text-align: center;
            font-weight: 500;
            color: #92400e;
            font-size: 14px;
        }

        .lockout { background: #fee2e2 !important; border-color: #fecaca !important; color: #991b1b !important; }

        .footer {
            background: #1a1a2e;
            color: white;
            text-align: center;
            padding: 40px;
            flex-shrink: 0;
            margin-top: auto;
        }

        @media (max-width: 768px) {
            .nav-container {
                flex-direction: column;
                gap: 15px;
            }
            .nav-links {
                flex-wrap: wrap;
                justify-content: center;
                gap: 15px;
            }
        }
    </style>
</head>
<body>
    <div class="nav">
        <div class="nav-container">
            <a href="index.php" class="logo">Домовой</a>
            <div class="nav-links">
                <a href="index.php">Главная</a>
                <a href="login.php">Вход</a>
                <a href="register.php">Регистрация</a>
            </div>
        </div>
    </div>

    <div class="header">
        <h1>Домовой</h1>
        <p>Снимите жилье своей мечты с комфортом и выгодой</p>
    </div>

    <div class="container">
        <div class="card">
            <h2>Вход в систему</h2>

            <?php if($errors): ?>
                <div class="server-error">
                    <strong>Ошибка авторизации:</strong>
                    <ul>
                        <?php foreach($errors as $error): ?>
                            <li><?=$error?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <?php if($login_attempts >= 3): ?>
                <div class="attempts <?=($login_attempts >= 5 && time() - $lockout_time < 300) ? 'lockout' : '' ?>">
                    Попыток: <?=$login_attempts?>/5 
                    <?php if($login_attempts >= 5 && time() - $lockout_time < 300): ?>
                        (блокировка <?=(300 - (time() - $lockout_time))?> сек)
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <form method="POST" id="loginForm">
                <div class="form-group">
                    <label>Логин</label>
                    <input type="text" name="login" value="<?=htmlspecialchars($data['login']??'')?>" required autocomplete="username">
                    <div class="error-msg" id="login-error">Введите корректный логин</div>
                </div>

                <div class="form-group">
                    <label>Пароль</label>
                    <input type="password" name="password" required autocomplete="current-password">
                    <div class="error-msg" id="password-error">Введите пароль</div>
                </div>

                <button type="submit" id="submitBtn" disabled>Войти</button>
            </form>

            <a href="register.php" class="link-btn">Еще не зарегистрированы? Регистрация</a>
        </div>
    </div>

    <div class="footer">
        <p>© 2026 Домовой. Все права защищены.</p>
        <p style="margin-top: 10px; font-size: 14px;">Телефон: 8 (800) 123-45-67 | Email: support@mail.ru</p>
    </div>

    <script>
    const validators = {
        login: value => value.trim().length >= 3,
        password: value => value.length >= 1
    };

    const inputs = document.querySelectorAll('input');
    const submitBtn = document.getElementById('submitBtn');

    function validateField(name) {
        const input = document.querySelector(`[name="${name}"]`);
        const error = document.getElementById(name + '-error');
        const value = input.value;
        
        const isValid = value && validators[name](value);
        input.classList.toggle('error', !isValid);
        error.style.display = isValid ? 'none' : 'block';
        return isValid;
    }

    function checkForm() {
        const allValid = Array.from(inputs).every(input => validateField(input.name));
        submitBtn.disabled = !allValid;
        submitBtn.textContent = allValid ? 'Войти' : 'Заполните поля';
    }

    inputs.forEach(input => {
        input.addEventListener('input', () => {
            validateField(input.name);
            checkForm();
        });
    });

    checkForm();
    </script>
</body>
</html>
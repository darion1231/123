<?php
require_once 'config.php';
session_start();

$message = ''; 
$errors = []; 
$data = [];

if($_POST) {
    $data = [
        'login' => trim($_POST['login'] ?? ''),
        'password' => $_POST['password'] ?? '',
        'fio' => trim($_POST['fio'] ?? ''),
        'phone' => trim($_POST['phone'] ?? ''),
        'email' => trim($_POST['email'] ?? '')
    ];

    if(!preg_match('/^[a-zA-Z0-9]{6,50}$/', $data['login'])) 
        $errors[] = 'Логин: 6-50 латинских букв/цифр';
    if(strlen($data['password']) < 8) 
        $errors[] = 'Пароль: минимум 8 символов';
    if(!preg_match('/^[а-яА-ЯёЁ\s]{2,100}$/u', $data['fio'])) 
        $errors[] = 'ФИО: только кириллица (2-100 символов)';
    if(!preg_match('/^8\(\d{3}\)\d{3}-\d{2}-\d{2}$/', $data['phone'])) 
        $errors[] = 'Телефон: 8(XXX)XXX-XX-XX';
    if(!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) 
        $errors[] = 'Неверный email';

    if(empty($errors)) {
        $stmt = $pdo->prepare('SELECT 1 FROM users WHERE login = ?');
        $stmt->execute([$data['login']]);
        if($stmt->fetch()) 
            $errors[] = 'Логин уже занят';
    }

    if(empty($errors)) {
        $hash = password_hash($data['password'], PASSWORD_DEFAULT);
        $stmt = $pdo->prepare('INSERT INTO users(login, password, fio, phone, email) VALUES(?,?,?,?,?)');
        $stmt->execute([$data['login'], $hash, $data['fio'], $data['phone'], $data['email']]);
        $message = 'Пользователь успешно создан!';
        $data = [];
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Регистрация - Домовой</title>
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
            max-width: 500px;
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

        .form-group { margin-bottom: 20px; }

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

        .success {
            background: #d1fae5;
            color: #065f46;
            padding: 16px;
            border-radius: 8px;
            margin-bottom: 24px;
            text-align: center;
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
            <h2>Регистрация</h2>

            <?php if($message): ?>
                <div class="success"><?=$message?></div>
            <?php endif; ?>

            <?php if($errors): ?>
                <div class="server-error">
                    <strong>Ошибки:</strong>
                    <ul>
                        <?php foreach($errors as $error): ?>
                            <li><?=$error?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form method="POST" id="regForm">
                <div class="form-group">
                    <label>Логин (латинские буквы+цифры, 6-50 символов)</label>
                    <input type="text" name="login" value="<?=htmlspecialchars($data['login']??'')?>" required maxlength="50">
                    <div class="error-msg" id="login-error">Логин должен содержать 6+ латинских букв/цифр</div>
                </div>

                <div class="form-group">
                    <label>Пароль (минимум 8 символов)</label>
                    <input type="password" name="password" required minlength="8">
                    <div class="error-msg" id="password-error">Пароль должен содержать минимум 8 символов</div>
                </div>

                <div class="form-group">
                    <label>ФИО (только кириллица)</label>
                    <input type="text" name="fio" value="<?=htmlspecialchars($data['fio']??'')?>" required>
                    <div class="error-msg" id="fio-error">ФИО должно содержать только русские буквы и пробелы</div>
                </div>

                <div class="form-group">
                    <label>Телефон (формат: 8(XXX)XXX-XX-XX)</label>
                    <input type="tel" name="phone" value="<?=htmlspecialchars($data['phone']??'')?>" required placeholder="8(912)345-67-89">
                    <div class="error-msg" id="phone-error">Введите телефон в формате 8(XXX)XXX-XX-XX</div>
                </div>

                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" value="<?=htmlspecialchars($data['email']??'')?>" required>
                    <div class="error-msg" id="email-error">Введите корректный email адрес</div>
                </div>

                <button type="submit" id="submitBtn" disabled>Создать аккаунт</button>
            </form>

            <a href="login.php" class="link-btn">Уже есть аккаунт? Войти</a>
        </div>
    </div>

    <div class="footer">
        <p>© 2026 Домовой. Все права защищены.</p>
        <p style="margin-top: 10px; font-size: 14px;">Телефон: 8 (800) 123-45-67 | Email: support@mail.ru</p>
    </div>

    <script>
    const validators = {
        login: value => /^[a-zA-Z0-9]{6,50}$/.test(value),
        password: value => value.length >= 8,
        fio: value => /^[а-яА-ЯёЁ\s]{2,100}$/u.test(value.trim()),
        phone: value => /^8\(\d{3}\)\d{3}-\d{2}-\d{2}$/.test(value),
        email: value => /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value)
    };

    const inputs = document.querySelectorAll('input');
    const submitBtn = document.getElementById('submitBtn');

    function validateField(name) {
        const input = document.querySelector(`[name="${name}"]`);
        const error = document.getElementById(name + '-error');
        const value = input.value;
        
        if (!value.trim()) {
            input.classList.remove('error');
            error.style.display = 'none';
            return true;
        }
        
        const isValid = validators[name](value);
        input.classList.toggle('error', !isValid);
        error.style.display = isValid ? 'none' : 'block';
        return isValid;
    }

    function checkForm() {
        const allValid = Array.from(inputs).every(input => {
            return input.value.trim() && validateField(input.name);
        });
        submitBtn.disabled = !allValid;
        submitBtn.textContent = allValid ? 'Создать аккаунт' : 'Заполните все поля корректно';
    }

    inputs.forEach(input => {
        input.addEventListener('input', () => {
            validateField(input.name);
            checkForm();
        });
        input.addEventListener('blur', () => checkForm());
    });

    checkForm();
    </script>
</body>
</html>
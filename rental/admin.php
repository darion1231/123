<?php
session_start();
require_once 'config.php';

define('ADMIN_LOGIN', 'Admin');
define('ADMIN_PASS', 'P@ssw0rd');

if(!isset($_SESSION['admin_logged_in'])) {
    if($_POST && $_POST['login']==ADMIN_LOGIN && $_POST['password']==ADMIN_PASS) {
        $_SESSION['admin_logged_in'] = true;
    } else {
        if($_POST) $error = 'Неверный логин/пароль';
        ?>
        <!DOCTYPE html>
        <html>
        <head>
            <title>Админ панель - вход</title>
            <style>
                * { margin: 0; padding: 0; box-sizing: border-box; }
                body { 
                    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
                    background: #f5f5f5;
                }
                .nav {
                    background: white;
                    box-shadow: 0 2px 20px rgba(0,0,0,0.08);
                    position: sticky;
                    top: 0;
                    z-index: 100;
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
                .header {
                    background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
                    color: white;
                    padding: 30px 0;
                    text-align: center;
                    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
                }
                .header h1 {
                    font-size: 36px;
                    margin-bottom: 10px;
                }
                .header p {
                    font-size: 16px;
                    opacity: 0.9;
                }
                .container { max-width: 400px; margin: 0 auto; padding: 40px 20px; }
                .login-form {
                    background: white;
                    padding: 40px;
                    border-radius: 16px;
                    box-shadow: 0 20px 40px rgba(0,0,0,0.1);
                }
                h2 { color: #1f2937; margin-bottom: 24px; text-align: center; }
                input {
                    width: 100%;
                    padding: 12px;
                    margin: 10px 0;
                    border: 2px solid #e5e7eb;
                    border-radius: 8px;
                    font-size: 16px;
                }
                input:focus {
                    border-color: #667eea;
                    outline: none;
                }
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
                    margin-top: 10px;
                }
                button:hover { background: #5a67d8; }
                .error {
                    background: #fee2e2;
                    color: #991b1b;
                    padding: 12px;
                    border-radius: 8px;
                    margin-bottom: 20px;
                    text-align: center;
                }
                .footer {
                    background: #1a1a2e;
                    color: white;
                    text-align: center;
                    padding: 40px;
                    margin-top: 40px;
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
                <h1>Админ панель</h1>
                <p>Управление заявками и недвижимостью</p>
            </div>
            <div class="container">
                <div class="login-form">
                    <h2>Вход администратора</h2>
                    <?php if(isset($error)) echo "<div class='error'>$error</div>"; ?>
                    <form method="POST">
                        <input type="text" name="login" placeholder="Логин" required autofocus>
                        <input type="password" name="password" placeholder="Пароль" required>
                        <button type="submit">Войти</button>
                    </form>
                </div>
            </div>
            <div class="footer">
                <p>© 2026 Домовой. Все права защищены.</p>
                <p style="margin-top: 10px; font-size: 14px;">Телефон: 8 (800) 123-45-67 | ✉ Email: support@mail.ru</p>
            </div>
        </body>
        </html>
        <?php
        exit;
    }
}

// Обновление статуса
if($_POST && isset($_POST['order_id'])) {
    $id = (int)$_POST['order_id'];
    $status = $_POST['status'];
    
    $valid_status = ['new','processing','in_work','completed','cancelled'];
    if(in_array($status, $valid_status)) {
        $stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?");
        $stmt->execute([$status, $id]);
    }
}

// Все заявки
$stmt = $pdo->query("
    SELECT o.*, u.login, 
    CASE o.status 
        WHEN 'new' THEN 'Новая'
        WHEN 'processing' THEN 'В рассмотрении' 
        WHEN 'in_work' THEN 'В работе'
        WHEN 'completed' THEN 'Выполнено'
        WHEN 'cancelled' THEN 'Отменено'
        ELSE 'Неизвестно'
    END as status_label
    FROM orders o LEFT JOIN users u ON o.user_id = u.id 
    ORDER BY o.created_at DESC
");
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Админ панель - Домовой</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
            background: #f5f5f5;
        }
        .nav {
            background: white;
            box-shadow: 0 2px 20px rgba(0,0,0,0.08);
            position: sticky;
            top: 0;
            z-index: 100;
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
            align-items: center;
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
        .header {
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
            color: white;
            padding: 30px 0;
            text-align: center;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        .header h1 {
            font-size: 36px;
            margin-bottom: 10px;
        }
        .header p {
            font-size: 16px;
            opacity: 0.9;
        }
        .container { max-width: 1200px; margin: 0 auto; padding: 40px 20px; }
        
        .btn {
            padding: 8px 16px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.2s;
            display: inline-block;
        }
        .btn-danger { background: #ef4444; color: white; }
        .btn-danger:hover { background: #dc2626; }
        .btn-success { background: #10b981; color: white; }
        .btn-success:hover { background: #059669; }
        .btn-primary { background: #667eea; color: white; }
        .btn-primary:hover { background: #5a67d8; }
        
        .orders { display: grid; gap: 20px; }
        .card {
            background: white;
            padding: 24px;
            border-radius: 12px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            border-left: 4px solid #667eea;
        }
        .card.new { border-left-color: #3b82f6; }
        .card.processing { border-left-color: #f59e0b; }
        .card.in_work { border-left-color: #10b981; }
        .card.completed { border-left-color: #059669; }
        .card.cancelled { border-left-color: #ef4444; }
        .top-row {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 20px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }
        .order-info h3 { font-size: 18px; color: #1e293b; margin: 0 0 8px 0; }
        .user-info { color: #64748b; font-weight: 500; font-size: 14px; }
        .date-info { font-size: 14px; color: #94a3b8; }
        .status-form { display: flex; gap: 10px; align-items: center; flex-wrap: wrap; }
        .status-select {
            padding: 8px 12px;
            border: 2px solid #e5e7eb;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 500;
            min-width: 160px;
            background: white;
            cursor: pointer;
        }
        .status-select:focus {
            border-color: #667eea;
            outline: none;
        }
        .details {
            padding: 16px;
            background: #f8fafc;
            border-radius: 8px;
            margin-top: 16px;
        }
        .details h4 { color: #1e293b; margin: 0 0 12px 0; font-size: 16px; }
        .details p { margin: 8px 0; line-height: 1.6; font-size: 14px; }
        .apartment-info {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 12px 16px;
            border-radius: 8px;
            margin-top: 12px;
        }
        .apartment-info strong { display: block; margin-bottom: 8px; }
        .no-orders {
            text-align: center;
            padding: 80px 40px;
            background: white;
            border-radius: 12px;
            color: #6b7280;
        }
        .footer {
            background: #1a1a2e;
            color: white;
            text-align: center;
            padding: 40px;
            margin-top: 40px;
        }
        @media (max-width: 768px) {
            .top-row { flex-direction: column; gap: 15px; }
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
                <a href="admin_apartments.php">Управление объектами</a>
                <a href="?logout=1" class="btn btn-danger">Выйти</a>
            </div>
        </div>
    </div>

    <div class="header">
        <h1>Панель администратора</h1>
        <p>Управление заявками и недвижимостью</p>
    </div>

    <div class="container">
        <?php if(empty($orders)): ?>
            <div class="no-orders">
                <p>Нет заявок. Заявки появятся после создания пользователями.</p>
            </div>
        <?php else: ?>
            <div class="orders">
                <?php foreach($orders as $order): ?>
                    <div class="card <?=$order['status']?>">
                        <div class="top-row">
                            <div class="order-info">
                                <h3>Заявка #<?=$order['id']?> — <?=htmlspecialchars($order['title'])?></h3>
                                <div class="user-info">Пользователь: <?=htmlspecialchars($order['login'] ?? 'Гость')?></div>
                            </div>
                            <div class="status-form">
                                <form method="POST" style="display:inline;">
                                    <input type="hidden" name="order_id" value="<?=$order['id']?>">
                                    <select name="status" class="status-select" onchange="this.form.submit()">
                                        <option value="new" <?= $order['status']=='new'?'selected':''?>>Новая</option>
                                        <option value="processing" <?= $order['status']=='processing'?'selected':''?>>В рассмотрении</option>
                                        <option value="in_work" <?= $order['status']=='in_work'?'selected':''?>>В работе</option>
                                        <option value="completed" <?= $order['status']=='completed'?'selected':''?>>Выполнено</option>
                                        <option value="cancelled" <?= $order['status']=='cancelled'?'selected':''?>>Отменено</option>
                                    </select>
                                </form>
                                <div class="date-info"><?=date('d.m.Y H:i',strtotime($order['created_at']))?></div>
                            </div>
                        </div>

                        <div class="details">
                            <h4>Информация о заявке</h4>
                            <p><strong>Дата/время:</strong> <?=date('d.m.Y', strtotime($order['desired_date']))?> <?=$order['desired_time']?></p>
                            <p><strong>Оплата:</strong> <?= $order['payment_method']=='cash'?'Наличными':'Картой' ?></p>
                            <p><strong>Описание:</strong><br><?=nl2br(htmlspecialchars($order['description']))?></p>
                            
                            <?php if(!empty($order['apartment_info'])): ?>
                                <div class="apartment-info">
                                    <strong>Информация об объекте:</strong>
                                    <?=htmlspecialchars($order['apartment_info'])?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="footer">
        <p>© 2026 Домовой. Все права защищены.</p>
        <p style="margin-top: 10px; font-size: 14px;">Телефон: 8 (800) 123-45-67 | Email: support@mail.ru</p>
    </div>

    <?php
    if(isset($_GET['logout'])) {
        session_destroy();
        header('Location: admin.php');
        exit;
    }
    ?>
</body>
</html>
<?php
require_once 'config.php';
session_start();

if(!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$errors = []; 
$success = ''; 
$orders = [];

// Получение заявок пользователя
$stmt = $pdo->prepare('
    SELECT o.*, r.rating, r.comment, r.created_at as review_date 
    FROM orders o 
    LEFT JOIN reviews r ON o.id = r.order_id 
    WHERE o.user_id = ? 
    ORDER BY o.created_at DESC
');
$stmt->execute([$user_id]);
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Добавление отзыва
if($_POST && isset($_POST['order_id'])) {
    $order_id = (int)$_POST['order_id'];
    $rating = (int)$_POST['rating'];
    $comment = trim($_POST['comment'] ?? '');

    if($rating < 1 || $rating > 5) $errors[] = 'Рейтинг от 1 до 5';
    if(strlen($comment) < 10) $errors[] = 'Отзыв минимум 10 символов';

    if(empty($errors)) {
        $check = $pdo->prepare('SELECT 1 FROM reviews WHERE order_id = ? AND user_id = ?');
        $check->execute([$order_id, $user_id]);
        
        if($check->fetch()) {
            $errors[] = 'Отзыв уже оставлен';
        } else {
            $stmt = $pdo->prepare('INSERT INTO reviews (order_id, user_id, rating, comment) VALUES(?,?,?,?)');
            $stmt->execute([$order_id, $user_id, $rating, $comment]);
            $_SESSION['success_message'] = 'Отзыв добавлен!';
            header('Location: dashboard.php');
            exit;
        }
    }
}

$success = $_SESSION['success_message'] ?? '';
unset($_SESSION['success_message']);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Мои заявки - Домовой</title>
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

        /* Шапка */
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
            max-width: 800px;
            margin: 0 auto;
            padding: 40px 20px;
            flex: 1 0 auto;
            width: 100%;
        }

        /* Навигация */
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

        .user-info {
            font-weight: 600;
            color: #4b5563;
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .btn {
            padding: 8px 16px;
            background: #ef4444;
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            transition: all 0.2s;
        }

        .btn:hover { background: #dc2626; }

        .btn-primary {
            background: #667eea;
        }

        .btn-primary:hover { background: #5a67d8; }

        .orders-list { margin-bottom: 40px; }

        .order-card {
            background: white;
            border-radius: 12px;
            padding: 24px;
            margin-bottom: 20px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }

        .order-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 16px;
            padding-bottom: 12px;
            border-bottom: 2px solid #f3f4f6;
            flex-wrap: wrap;
            gap: 10px;
        }

        .order-id { font-weight: 700; color: #1f2937; font-size: 18px; }
        .order-date { color: #6b7280; font-size: 14px; margin-top: 4px; }

        .order-status {
            font-weight: 600;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 14px;
        }

        .status-completed { background: #d1fae5; color: #065f46; }
        .status-other { background: #fed7aa; color: #92400e; }

        .order-details { color: #374151; margin-bottom: 20px; line-height: 1.6; }

        .apartment-info-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 15px;
            border-radius: 8px;
            margin: 15px 0;
        }

        .apartment-info-card strong {
            display: block;
            margin-bottom: 5px;
            font-size: 14px;
            opacity: 0.9;
        }

        .apartment-info-card .info-text {
            font-size: 16px;
            font-weight: 500;
        }

        .review-section {
            background: #f8fafc;
            padding: 20px;
            border-radius: 8px;
            border-left: 4px solid #667eea;
            margin-top: 16px;
        }

        .review-display {
            margin-top: 12px;
            padding: 12px;
            background: white;
            border-radius: 6px;
            border: 1px solid #e5e7eb;
        }

        .rating { color: #f59e0b; font-weight: 600; }

        .form-group { margin-bottom: 20px; }

        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #374151;
            font-size: 14px;
        }

        input, textarea, select {
            width: 100%;
            padding: 10px;
            border: 2px solid #e5e7eb;
            border-radius: 8px;
            font-size: 14px;
            font-family: inherit;
        }

        input:focus, textarea:focus, select:focus {
            border-color: #667eea;
            outline: none;
        }

        .error { border-color: #ef4444 !important; background: #fef2f2; }
        .error-msg { color: #dc2626; font-size: 12px; margin-top: 6px; display: none; }

        .success {
            background: #d1fae5;
            color: #065f46;
            padding: 16px;
            border-radius: 8px;
            margin-bottom: 24px;
        }

        .server-error {
            background: #fee2e2;
            color: #991b1b;
            padding: 16px;
            border-radius: 8px;
            margin-bottom: 24px;
        }

        .server-error ul { margin-left: 20px; margin-top: 8px; }

        .submit-btn {
            padding: 12px 24px;
            background: #667eea;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s;
        }

        .submit-btn:hover:not(:disabled) { background: #5a67d8; }
        .submit-btn:disabled { background: #9ca3af; cursor: not-allowed; }

        .no-orders {
            text-align: center;
            padding: 60px 40px;
            background: white;
            border-radius: 12px;
            color: #6b7280;
        }

        .new-order-btn {
            text-align: center;
            margin-top: 20px;
        }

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
                <a href="dashboard.php">Мои заявки</a>
                <a href="create_order.php">Создать заявку</a>
                <div class="user-info">
                    <?=htmlspecialchars($_SESSION['user_login'])?>
                    <a href="logout.php" class="btn">Выйти</a>
                </div>
            </div>
        </div>
    </div>

    <div class="header">
        <h1>Мои заявки</h1>
        <p>История и статусы ваших обращений</p>
    </div>

    <div class="container">
        <?php if($success): ?>
            <div class="success"><?=$success?></div>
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

        <div class="orders-list">
            <?php if(empty($orders)): ?>
                <div class="no-orders">
                    <p>У вас пока нет заявок. Создайте первую!</p>
                </div>
            <?php else: ?>
                <?php foreach($orders as $order): ?>
                    <div class="order-card">
                        <div class="order-header">
                            <div>
                                <div class="order-id">Заявка #<?=$order['id']?></div>
                                <div class="order-date"><?=date('d.m.Y H:i', strtotime($order['created_at']))?></div>
                            </div>
                            <div class="order-status <?=$order['status']=='completed' ? 'status-completed' : 'status-other'?>">
                                <?php
                                $statuses = [
                                    'new' => 'Новая',
                                    'processing' => 'В рассмотрении',
                                    'in_work' => 'В работе',
                                    'completed' => 'Выполнена',
                                    'cancelled' => 'Отменена'
                                ];
                                echo $statuses[$order['status']] ?? 'Неизвестно';
                                ?>
                            </div>
                        </div>
                        
                        <div class="order-details">
                            <strong>Название:</strong> <?=htmlspecialchars($order['title'])?><br><br>
                            <strong>Описание:</strong><br>
                            <?=nl2br(htmlspecialchars($order['description']))?>
                        </div>

                        <?php if(!empty($order['apartment_info'])): ?>
                            <div class="apartment-info-card">
                                <strong>Выбранный объект:</strong>
                                <div class="info-text"><?=htmlspecialchars($order['apartment_info'])?></div>
                            </div>
                        <?php endif; ?>

                        <?php if($order['rating']): ?>
                            <div class="review-section">
                                <strong>Ваш отзыв:</strong><br>
                                <span class="rating">Рейтинг: <?=$order['rating']?>/5</span> 
                                <div class="review-display">
                                    <?=htmlspecialchars($order['comment'])?><br>
                                    <small style="color: #6b7280;"><?=date('d.m.Y', strtotime($order['review_date']))?></small>
                                </div>
                            </div>
                        <?php else: ?>
                            <?php if($order['status'] == 'completed'): ?>
                                <div class="review-section">
                                    <form method="POST" class="review-form">
                                        <input type="hidden" name="order_id" value="<?=$order['id']?>">
                                        
                                        <div class="form-group">
                                            <label>Оценка (1-5)</label>
                                            <select name="rating" required>
                                                <option value="">Выберите оценку</option>
                                                <?php for($i=1; $i<=5; $i++): ?>
                                                    <option value="<?=$i?>"><?=$i?> звезд</option>
                                                <?php endfor; ?>
                                            </select>
                                        </div>
                                        
                                        <div class="form-group">
                                            <label>Отзыв (минимум 10 символов)</label>
                                            <textarea name="comment" rows="4" required minlength="10" placeholder="Расскажите о качестве услуги..."></textarea>
                                            <div class="error-msg" id="comment-error-<?=$order['id']?>">Минимум 10 символов</div>
                                        </div>
                                        
                                        <button type="submit" class="submit-btn" disabled>Оставить отзыв</button>
                                    </form>
                                </div>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        
        <div class="new-order-btn">
            <a href="create_order.php" class="btn btn-primary">Новая заявка</a>
        </div>
    </div>

    <div class="footer">
        <p>© 2026 Домовой. Все права защищены.</p>
        <p style="margin-top: 10px; font-size: 14px;">Телефон: 8 (800) 123-45-67 | Email: support@mail.ru</p>
    </div>

    <script>
    const reviewForms = document.querySelectorAll('.review-form');
    reviewForms.forEach(form => {
        const inputs = form.querySelectorAll('input, textarea, select');
        const submitBtn = form.querySelector('button[type="submit"]');
        
        function validateForm() {
            let allValid = true;
            
            inputs.forEach(input => {
                if (input.required && !input.value.trim()) {
                    allValid = false;
                }
                if (input.name === 'comment' && input.value.trim().length < 10) {
                    allValid = false;
                    input.classList.add('error');
                } else {
                    input.classList.remove('error');
                }
            });
            
            submitBtn.disabled = !allValid;
        }
        
        inputs.forEach(input => {
            input.addEventListener('input', validateForm);
            input.addEventListener('change', validateForm);
        });
        
        validateForm();
    });
    </script>
</body>
</html>
<?php
require_once 'config.php';
session_start();

if(!isset($_SESSION['user_id'])) { 
    header('Location: login.php'); 
    exit; 
}

$user_id = $_SESSION['user_id'];
$success = ''; 
$errors = [];

// Типы недвижимости для отображения
$property_types = [
    'apartment' => 'Квартира',
    'house' => 'Загородный дом',
    'new_building' => 'Новостройка',
    'studio' => 'Студия',
    'commercial' => 'Коммерческая недвижимость'
];

// Получение списка свободных объектов из БД
$stmt = $pdo->query("SELECT * FROM apartments WHERE status = 'free' ORDER BY property_type, number ASC");
$apartments = $stmt->fetchAll(PDO::FETCH_ASSOC);

if($_POST) {
    $apartment_id = !empty($_POST['apartment_id']) ? (int)$_POST['apartment_id'] : null;
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $date = $_POST['date'];
    $time = $_POST['time'];
    $payment = $_POST['payment'];

    // Валидация
    if(!$apartment_id) $errors[] = 'Выберите объект недвижимости';
    if(strlen($title) < 3) $errors[] = 'Название слишком короткое (минимум 3 символа)';
    if(strlen($description) < 10) $errors[] = 'Описание минимум 10 символов';
    if(empty($date)) $errors[] = 'Выберите дату';
    if(empty($time)) $errors[] = 'Выберите время';
    if(empty($payment)) $errors[] = 'Выберите способ оплаты';

    if(empty($errors)) {
        // Получаем информацию об объекте
        $stmt = $pdo->prepare("SELECT * FROM apartments WHERE id = ? AND status = 'free'");
        $stmt->execute([$apartment_id]);
        $apartment = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if($apartment) {
            // Формируем описание объекта в зависимости от типа
            $type_name = $property_types[$apartment['property_type']] ?? 'Недвижимость';
            $object_info = "";
            
            if($apartment['property_type'] == 'apartment') {
                $object_info = "{$type_name} №{$apartment['number']}, {$apartment['rooms']}-комн., {$apartment['area']} м², этаж {$apartment['floor']}, {$apartment['price']} ₽/мес, адрес: {$apartment['address']}";
            } elseif($apartment['property_type'] == 'house') {
                $object_info = "{$type_name}, {$apartment['rooms']} комн., {$apartment['area']} м², {$apartment['price']} ₽/мес, адрес: {$apartment['address']}";
                if($apartment['number']) $object_info .= ", уч. №{$apartment['number']}";
            } elseif($apartment['property_type'] == 'new_building') {
                $object_info = "{$type_name}, кв. №{$apartment['number']}, {$apartment['rooms']}-комн., {$apartment['area']} м², этаж {$apartment['floor']}, {$apartment['price']} ₽/мес, адрес: {$apartment['address']}";
            } elseif($apartment['property_type'] == 'studio') {
                $object_info = "{$type_name}, {$apartment['area']} м², {$apartment['price']} ₽/мес, адрес: {$apartment['address']}";
                if($apartment['number']) $object_info .= ", №{$apartment['number']}";
                if($apartment['floor']) $object_info .= ", этаж {$apartment['floor']}";
            } else {
                $object_info = "{$type_name}, {$apartment['area']} м², {$apartment['price']} ₽/мес, адрес: {$apartment['address']}";
            }
            
            // Вставляем заявку
            $stmt = $pdo->prepare('INSERT INTO orders (user_id, title, description, desired_date, desired_time, payment_method, apartment_id, apartment_info) VALUES(?,?,?,?,?,?,?,?)');
            $stmt->execute([$user_id, $title, $description, $date, $time, $payment, $apartment_id, $object_info]);
            
            // Обновляем статус объекта на 'booked'
            $stmt = $pdo->prepare("UPDATE apartments SET status = 'booked', booked_by = ?, booked_date = NOW() WHERE id = ?");
            $stmt->execute([$user_id, $apartment_id]);
            
            $success = 'Заявка создана успешно!';
            $_POST = [];
            
            // Обновляем список свободных объектов
            $stmt = $pdo->query("SELECT * FROM apartments WHERE status = 'free' ORDER BY property_type, number ASC");
            $apartments = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } else {
            $errors[] = 'Выбранный объект уже недоступен';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Создать заявку - АрендаЖильё.ру</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f5f5;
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

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 40px 20px;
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

        .apartments-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .apartment-card {
            background: white;
            border-radius: 12px;
            overflow: hidden;
            cursor: pointer;
            transition: all 0.3s;
            border: 3px solid transparent;
            position: relative;
        }

        .apartment-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.15);
        }

        .apartment-card.selected {
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102,126,234,0.3);
        }

        .apartment-header {
            height: 120px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 24px;
            font-weight: bold;
        }

        .apartment-info {
            padding: 20px;
        }

        .apartment-title {
            font-size: 20px;
            font-weight: bold;
            color: #1f2937;
            margin-bottom: 10px;
        }

        .apartment-details {
            display: flex;
            gap: 15px;
            margin-bottom: 15px;
            flex-wrap: wrap;
        }

        .detail {
            display: flex;
            align-items: center;
            gap: 5px;
            color: #6b7280;
            font-size: 14px;
        }

        .apartment-address {
            color: #4b5563;
            font-size: 13px;
            margin: 10px 0;
            padding: 8px;
            background: #f3f4f6;
            border-radius: 6px;
        }

        .apartment-price {
            font-size: 22px;
            font-weight: bold;
            color: #667eea;
            margin: 15px 0;
        }

        .select-badge {
            position: absolute;
            top: 10px;
            right: 10px;
            background: #667eea;
            color: white;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        .request-form {
            background: white;
            border-radius: 12px;
            padding: 30px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }

        .request-form h2 {
            color: #1f2937;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid #e5e7eb;
        }

        .form-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #374151;
            font-size: 14px;
        }

        .form-group input, .form-group textarea, .form-group select {
            width: 100%;
            padding: 12px;
            border: 2px solid #e5e7eb;
            border-radius: 8px;
            font-size: 16px;
            font-family: inherit;
        }

        .form-group input:focus, .form-group textarea:focus, .form-group select:focus {
            border-color: #667eea;
            outline: none;
        }

        textarea { height: 100px; resize: vertical; }

        .payment-row {
            display: flex;
            gap: 15px;
        }

        .payment-option {
            flex: 1;
            padding: 12px;
            border: 2px solid #e5e7eb;
            border-radius: 8px;
            cursor: pointer;
            text-align: center;
            transition: all 0.2s;
        }

        .payment-option.selected {
            border-color: #667eea;
            background: #f0f4ff;
        }

        .payment-option input {
            display: none;
        }

        .submit-btn {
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

        .submit-btn:hover:not(:disabled) {
            background: #5a67d8;
            transform: translateY(-2px);
        }

        .submit-btn:disabled {
            background: #9ca3af;
            cursor: not-allowed;
        }

        .success {
            background: #d1fae5;
            color: #065f46;
            padding: 16px;
            border-radius: 8px;
            margin-bottom: 24px;
        }

        .error {
            background: #fee2e2;
            color: #991b1b;
            padding: 16px;
            border-radius: 8px;
            margin-bottom: 24px;
        }

        .error-list { margin-left: 20px; margin-top: 8px; }

        .no-apartments {
            text-align: center;
            padding: 60px;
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
            .apartments-grid {
                grid-template-columns: 1fr;
            }
            .nav-container {
                flex-direction: column;
                gap: 15px;
            }
            .nav-links {
                flex-wrap: wrap;
                justify-content: center;
                gap: 15px;
            }
            .payment-row {
                flex-direction: column;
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
        <h1>Новая заявка</h1>
        <p>Выберите объект и заполните данные</p>
    </div>

    <div class="container">
        <?php if($success): ?>
            <div class="success">
                <?=$success?>
                <script>
                    setTimeout(() => {
                        window.location.href = 'dashboard.php';
                    }, 2000);
                </script>
            </div>
        <?php endif; ?>

        <?php if($errors): ?>
            <div class="error">
                <strong>Ошибки:</strong>
                <ul class="error-list">
                    <?php foreach($errors as $error): ?>
                        <li><?=$error?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <h2 style="margin-bottom: 20px;">Шаг 1: Выберите объект недвижимости</h2>
        
        <?php if(empty($apartments)): ?>
            <div class="no-apartments">
                <p>К сожалению, сейчас нет свободных объектов недвижимости</p>
                <p style="margin-top: 10px;">Пожалуйста, зайдите позже или свяжитесь с нами</p>
            </div>
        <?php else: ?>
            <div class="apartments-grid">
                <?php foreach($apartments as $apt): ?>
                    <div class="apartment-card" data-id="<?=$apt['id']?>" onclick="selectApartment(<?=$apt['id']?>)">
                        <div class="apartment-header">
                            <?php 
                            $type_short = [
                                'apartment' => 'Квартира',
                                'house' => 'Дом',
                                'new_building' => 'Новостройка',
                                'studio' => 'Студия',
                                'commercial' => 'Коммерция'
                            ];
                            echo $type_short[$apt['property_type']] ?? 'Объект';
                            ?>
                        </div>
                        <div class="apartment-info">
                            <div class="apartment-title">
                                <?php
                                if($apt['property_type'] == 'apartment') {
                                    echo "Квартира №" . htmlspecialchars($apt['number']);
                                } elseif($apt['property_type'] == 'house') {
                                    echo "Загородный дом";
                                    if($apt['number']) echo " (уч. №" . htmlspecialchars($apt['number']) . ")";
                                } elseif($apt['property_type'] == 'new_building') {
                                    echo "Новостройка, кв. №" . htmlspecialchars($apt['number']);
                                } elseif($apt['property_type'] == 'studio') {
                                    echo "Студия";
                                    if($apt['number']) echo " №" . htmlspecialchars($apt['number']);
                                } else {
                                    echo "Коммерческая недвижимость";
                                }
                                ?>
                            </div>
                            <div class="apartment-details">
                                <?php if($apt['rooms']): ?>
                                    <div class="detail"><?=$apt['rooms']?> комн.</div>
                                <?php endif; ?>
                                <div class="detail"><?=$apt['area']?> м²</div>
                                <?php if($apt['floor']): ?>
                                    <div class="detail">Этаж <?=$apt['floor']?></div>
                                <?php endif; ?>
                            </div>
                            <?php if($apt['address']): ?>
                                <div class="apartment-address">
                                    Адрес: <?=htmlspecialchars($apt['address'])?>
                                </div>
                            <?php endif; ?>
                            <div class="apartment-price"><?=number_format($apt['price'], 0, '', ' ')?> ₽ / мес</div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="request-form">
                <h2>Шаг 2: Заполните данные заявки</h2>
                
                <form method="POST" id="orderForm">
                    <input type="hidden" name="apartment_id" id="selectedApartmentId" value="">
                    
                    <div class="form-group">
                        <label>Название заявки</label>
                        <input type="text" name="title" value="<?=htmlspecialchars($_POST['title']??'')?>" required placeholder="Например: Заявка на квартиру №101">
                    </div>

                    <div class="form-group">
                        <label>Описание (укажите дополнительные пожелания)</label>
                        <textarea name="description" required placeholder="Укажите желаемый срок аренды, количество проживающих, особые пожелания..."><?=htmlspecialchars($_POST['description']??'')?></textarea>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label>Желаемая дата просмотра</label>
                            <input type="date" name="date" value="<?=htmlspecialchars($_POST['date']??'')?>" required>
                        </div>
                        <div class="form-group">
                            <label>Желаемое время</label>
                            <input type="time" name="time" value="<?=htmlspecialchars($_POST['time']??'')?>" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Способ оплаты</label>
                        <div class="payment-row">
                            <div class="payment-option" onclick="selectPayment(this, 'cash')">
                                <input type="radio" name="payment" value="cash" <?=(isset($_POST['payment']) && $_POST['payment']=='cash') ? 'checked' : ''?>>
                                Наличными
                            </div>
                            <div class="payment-option" onclick="selectPayment(this, 'card')">
                                <input type="radio" name="payment" value="card" <?=(isset($_POST['payment']) && $_POST['payment']=='card') ? 'checked' : ''?>>
                                Картой
                            </div>
                        </div>
                    </div>

                    <button type="submit" class="submit-btn" id="submitBtn" disabled>Отправить заявку</button>
                </form>
            </div>
        <?php endif; ?>
    </div>

    <div class="footer">
        <p>© 2026 АрендаЖильё.ру. Все права защищены.</p>
        <p style="margin-top: 10px; font-size: 14px;">Телефон: 8 (800) 123-45-67 | Email: support@mail.ru</p>
    </div>

    <script>
        let selectedApartmentId = null;
        
        function selectApartment(id) {
            selectedApartmentId = id;
            document.getElementById('selectedApartmentId').value = id;
            
            document.querySelectorAll('.apartment-card').forEach(card => {
                card.classList.remove('selected');
                const badge = card.querySelector('.select-badge');
                if(badge) badge.remove();
            });
            
            const selectedCard = document.querySelector(`.apartment-card[data-id="${id}"]`);
            selectedCard.classList.add('selected');
            
            const badge = document.createElement('div');
            badge.className = 'select-badge';
            badge.textContent = 'Выбран';
            selectedCard.querySelector('.apartment-info').appendChild(badge);
            
            checkForm();
        }
        
        function selectPayment(element, value) {
            document.querySelectorAll('.payment-option').forEach(opt => {
                opt.classList.remove('selected');
            });
            element.classList.add('selected');
            element.querySelector('input').checked = true;
            checkForm();
        }
        
        const form = document.getElementById('orderForm');
        const submitBtn = document.getElementById('submitBtn');
        
        function checkForm() {
            const apartmentId = document.getElementById('selectedApartmentId').value;
            const title = form.title.value.trim().length >= 3;
            const desc = form.description.value.trim().length >= 10;
            const date = form.date.value;
            const time = form.time.value;
            const payment = form.querySelector('input[name="payment"]:checked');
            
            const isValid = apartmentId && title && desc && date && time && payment;
            submitBtn.disabled = !isValid;
            submitBtn.textContent = isValid ? 'Отправить заявку' : 'Заполните все поля и выберите объект';
        }
        
        form.title.addEventListener('input', checkForm);
        form.description.addEventListener('input', checkForm);
        form.date.addEventListener('change', checkForm);
        form.time.addEventListener('change', checkForm);
        
        checkForm();
    </script>
</body>
</html>
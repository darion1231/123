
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

// Создаем папку для изображений если её нет
$upload_dir = 'uploads/apartments/';
if (!file_exists($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

// Получение списка квартир из БД
$stmt = $pdo->query("SELECT * FROM apartments WHERE status = 'free' ORDER BY number ASC");
$apartments = $stmt->fetchAll(PDO::FETCH_ASSOC);

if($_POST) {
    $apartment_id = !empty($_POST['apartment_id']) ? (int)$_POST['apartment_id'] : null;
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $date = $_POST['date'];
    $time = $_POST['time'];
    $payment = $_POST['payment'];

    // Валидация
    if(!$apartment_id) $errors[] = 'Выберите квартиру';
    if(strlen($title) < 3) $errors[] = 'Название слишком короткое (минимум 3 символа)';
    if(strlen($description) < 10) $errors[] = 'Описание минимум 10 символов';
    if(empty($date)) $errors[] = 'Выберите дату';
    if(empty($time)) $errors[] = 'Выберите время';
    if(empty($payment)) $errors[] = 'Выберите способ оплаты';

    if(empty($errors)) {
        // Получаем информацию о квартире
        $stmt = $pdo->prepare("SELECT * FROM apartments WHERE id = ? AND status = 'free'");
        $stmt->execute([$apartment_id]);
        $apartment = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if($apartment) {
            $apartment_info = "Квартира №{$apartment['number']}, {$apartment['rooms']}-комн., {$apartment['area']} м², {$apartment['floor']} этаж, {$apartment['price']} ₽/мес";
            
            $stmt = $pdo->prepare('INSERT INTO orders (user_id, title, description, desired_date, desired_time, payment_method, apartment_id, apartment_info) VALUES(?,?,?,?,?,?,?,?)');
            $stmt->execute([$user_id, $title, $description, $date, $time, $payment, $apartment_id, $apartment_info]);
            
            // Обновляем статус квартиры на 'booked'
            $stmt = $pdo->prepare("UPDATE apartments SET status = 'booked', booked_by = ?, booked_date = NOW() WHERE id = ?");
            $stmt->execute([$user_id, $apartment_id]);
            
            $success = 'Заявка на квартиру создана успешно!';
            $_POST = [];
            
            // Обновляем список квартир
            $stmt = $pdo->query("SELECT * FROM apartments WHERE status = 'free' ORDER BY number ASC");
            $apartments = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } else {
            $errors[] = 'Выбранная квартира уже недоступна';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Создать заявку на квартиру</title>
    <style>
        /* Существующие стили остаются без изменений */
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
            background: #f3f4f6;
            min-height: 100vh;
        }
        .container { max-width: 1200px; margin: 0 auto; padding: 20px; }
        .header { 
            background: white; 
            padding: 24px; 
            border-radius: 12px; 
            margin-bottom: 30px; 
            display: flex; 
            justify-content: space-between; 
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }
        h1 { color: #1f2937; font-size: 24px; }
        .header-buttons { display: flex; gap: 15px; }
        .btn-home { 
            background: #10b981; 
            color: white; 
            text-decoration: none; 
            padding: 10px 20px;
            border-radius: 8px;
            font-weight: 600;
            transition: all 0.2s;
        }
        .btn-home:hover { background: #059669; }
        .back { 
            color: #667eea; 
            text-decoration: none; 
            font-weight: 600; 
            padding: 10px 20px;
            background: #f0f4ff;
            border-radius: 8px;
        }
        .back:hover { background: #e0e8ff; }
        
        /* Сетка квартир */
        .apartments-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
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
        .apartment-image {
            height: 180px;
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
            color: rgba(255,255,255,0.8);
            font-size: 48px;
        }
        .apartment-image::after {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.3);
        }
        .apartment-image.no-image {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        .apartment-info {
            padding: 20px;
        }
        .apartment-number {
            font-size: 22px;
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
        .apartment-price {
            font-size: 24px;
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
            z-index: 10;
        }
        
        /* Форма заявки */
        .request-form {
            background: white;
            border-radius: 12px;
            padding: 30px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }
        /* Остальные стили без изменений */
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
        .payment-option input { display: none; }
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
        
        @media (max-width: 768px) {
            .apartments-grid { grid-template-columns: 1fr; }
            .header { flex-direction: column; text-align: center; }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Новая заявка на квартиру</h1>
            <div class="header-buttons">
                <a href="index.php" class="btn-home">На главную</a>
                <a href="dashboard.php" class="back">Мои заявки</a>
            </div>
        </div>

        <?php if($success): ?>
            <div class="success">
                <?=$success?>
                <script>
                    setTimeout(() => { window.location.href = 'dashboard.php'; }, 2000);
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

        <!-- Выбор квартиры -->
        <h2 style="margin-bottom: 20px;">Шаг 1: Выберите квартиру</h2>
        
        <?php if(empty($apartments)): ?>
            <div class="no-apartments">
                <p>К сожалению, сейчас нет свободных квартир</p>
                <p style="margin-top: 10px;">Пожалуйста, зайдите позже или свяжитесь с нами</p>
            </div>
        <?php else: ?>
            <div class="apartments-grid">
                <?php foreach($apartments as $apt): ?>
                    <div class="apartment-card" data-id="<?=$apt['id']?>" onclick="selectApartment(<?=$apt['id']?>)">
                        <div class="apartment-image <?=empty($apt['image_path']) ? 'no-image' : ''?>"
                             style="background-image: <?=empty($apt['image_path']) ? 'none' : 'url(' . htmlspecialchars($apt['image_path']) . ')'?>">
                        </div>
                        <div class="apartment-info">
                            <div class="apartment-number">Квартира №<?=htmlspecialchars($apt['number'])?></div>
                            <div class="apartment-details">
                                <div class="detail"><?=$apt['rooms']?> комн.</div>
                                <div class="detail"><?=$apt['area']?> м²</div>
                                <div class="detail">Этаж <?=$apt['floor']?></div>
                            </div>
                            <div class="apartment-price"><?=number_format($apt['price'], 0, '', ' ')?> ₽ / мес</div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Форма создания заявки -->
            <div class="request-form">
                <h2>Шаг 2: Заполните данные заявки</h2>
                
                <form method="POST" id="orderForm" enctype="multipart/form-data">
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

    <script>
        let selectedApartmentId = null;
        
        function selectApartment(id) {
            selectedApartmentId = id;
            document.getElementById('selectedApartmentId').value = id;
            
            // Визуальное выделение
            document.querySelectorAll('.apartment-card').forEach(card => {
                card.classList.remove('selected');
                const badge = card.querySelector('.select-badge');
                if(badge) badge.remove();
            });
            
            const selectedCard = document.querySelector(`.apartment-card[data-id="${id}"]`);
            selectedCard.classList.add('selected');
            
            // Добавляем значок выбора
            const badge = document.createElement('div');
            badge.className = 'select-badge';
            badge.textContent = '✓ Выбрана';
            selectedCard.querySelector('.apartment-info').appendChild(badge);
            
            alert('Квартира выбрана! Теперь заполните форму заявки.');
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
        
        // Валидация формы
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
            submitBtn.textContent = isValid ? 'Отправить заявку' : 'Заполните все поля и выберите квартиру';
        }
        
        form.title.addEventListener('input', checkForm);
        form.description.addEventListener('input', checkForm);
        form.date.addEventListener('change', checkForm);
        form.time.addEventListener('change', checkForm);
        
        checkForm();
    </script>
</body>
</html>
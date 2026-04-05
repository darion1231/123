<?php
session_start();
require_once 'config.php';

$tracking_result = null;
$tracking_error = null;
$order_data = null;

// Обработка отслеживания заявки
if($_POST && isset($_POST['track_order'])) {
    $order_id = (int)$_POST['order_id'];
    
    if($order_id > 0) {
        $stmt = $pdo->prepare("
            SELECT o.*, u.login, 
            CASE o.status 
                WHEN 'new' THEN 'Новая'
                WHEN 'processing' THEN 'В рассмотрении' 
                WHEN 'in_work' THEN 'В работе'
                WHEN 'completed' THEN 'Выполнено'
                WHEN 'cancelled' THEN 'Отменено'
                ELSE 'Неизвестно'
            END as status_label
            FROM orders o 
            LEFT JOIN users u ON o.user_id = u.id 
            WHERE o.id = ?
        ");
        $stmt->execute([$order_id]);
        $order_data = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if($order_data) {
            $tracking_result = $order_data;
        } else {
            $tracking_error = 'Заявка с номером ' . $order_id . ' не найдена';
        }
    } else {
        $tracking_error = 'Введите корректный номер заявки';
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Домовой - Снять жилье мечты</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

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
            max-width: 1200px;
            margin: 0 auto;
            padding: 40px 20px;
            flex: 1 0 auto;
            width: 100%;
        }

        /* КРАСИВЫЙ СЛАЙДЕР */
        .slider-section {
            background: white;
            border-radius: 20px;
            padding: 30px;
            margin-bottom: 40px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.1);
        }

        .slider-section h2 {
            color: #333;
            margin-bottom: 25px;
            font-size: 28px;
            text-align: center;
            position: relative;
        }

        .slider-section h2:after {
            content: '';
            display: block;
            width: 60px;
            height: 3px;
            background: linear-gradient(90deg, #1e3c72, #2a5298);
            margin: 15px auto 0;
            border-radius: 2px;
        }

        .slider-container {
            position: relative;
            max-width: 1100px;
            margin: 0 auto;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 20px 40px rgba(0,0,0,0.2);
        }

        .slider {
            position: relative;
            height: 500px;
            overflow: hidden;
        }

        .slides {
            display: flex;
            transition: transform 0.6s cubic-bezier(0.4, 0, 0.2, 1);
            height: 100%;
        }

        .slide {
            min-width: 100%;
            height: 100%;
            position: relative;
        }

        .slide img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.3s ease;
        }

        /* Улучшенный оверлей с градиентом - делает текст читаемым */
        .slide::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(to bottom, 
                rgba(0,0,0,0.4) 0%, 
                rgba(0,0,0,0.7) 100%);
            z-index: 1;
        }

        /* Стили для текста - теперь видимый */
        .slide-caption {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            padding: 40px;
            text-align: center;
            z-index: 2;
            transform: translateY(0);
            transition: transform 0.3s ease;
        }

        .slide-caption h3 {
            font-size: 32px;
            margin-bottom: 12px;
            font-weight: 700;
            color: white;
            text-shadow: 2px 2px 8px rgba(0,0,0,0.5);
            letter-spacing: 1px;
        }

        .slide-caption p {
            font-size: 18px;
            color: white;
            text-shadow: 1px 1px 4px rgba(0,0,0,0.5);
            opacity: 0.95;
        }

        /* Кнопки слайдера - современные */
        .slider-btn {
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            background: rgba(255,255,255,0.3);
            backdrop-filter: blur(10px);
            color: white;
            border: 1px solid rgba(255,255,255,0.4);
            width: 50px;
            height: 50px;
            border-radius: 50%;
            cursor: pointer;
            font-size: 24px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s ease;
            z-index: 20;
            font-weight: bold;
        }

        .slider-btn:hover {
            background: rgba(255,255,255,0.5);
            transform: translateY(-50%) scale(1.1);
            border-color: rgba(255,255,255,0.8);
        }

        .slider-btn.prev {
            left: 20px;
        }

        .slider-btn.next {
            right: 20px;
        }

        /* Индикаторы - красивые точки */
        .dots {
            position: absolute;
            bottom: 25px;
            left: 0;
            right: 0;
            display: flex;
            justify-content: center;
            gap: 12px;
            z-index: 20;
        }

        .dot {
            width: 10px;
            height: 10px;
            border-radius: 50%;
            background: rgba(255,255,255,0.6);
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .dot.active {
            background: white;
            width: 30px;
            border-radius: 5px;
        }

        /* Анимация появления текста */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .slide.active-caption .slide-caption h3,
        .slide.active-caption .slide-caption p {
            animation: fadeInUp 0.5s ease forwards;
        }

        /* Блок отслеживания */
        .tracking-section {
            background: white;
            border-radius: 20px;
            padding: 30px;
            margin-bottom: 40px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.08);
        }

        .tracking-section h2 {
            color: #333;
            margin-bottom: 20px;
            font-size: 24px;
        }

        .tracking-form {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
        }

        .tracking-form input {
            flex: 1;
            padding: 15px;
            border: 2px solid #e0e0e0;
            border-radius: 12px;
            font-size: 16px;
            transition: all 0.3s;
            min-width: 200px;
        }

        .tracking-form input:focus {
            outline: none;
            border-color: #1e3c72;
            box-shadow: 0 0 0 3px rgba(30,60,114,0.1);
        }

        .tracking-form button {
            padding: 15px 35px;
            background: linear-gradient(135deg, #1e3c72, #2a5298);
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }

        .tracking-form button:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(30,60,114,0.3);
        }

        /* Результат отслеживания */
        .tracking-result {
            margin-top: 30px;
            padding: 25px;
            background: linear-gradient(135deg, #f8f9fa 0%, #f0f2f5 100%);
            border-radius: 16px;
            border-left: 4px solid #1e3c72;
        }

        .tracking-result h3 {
            color: #333;
            margin-bottom: 20px;
        }

        .tracking-error {
            margin-top: 20px;
            padding: 15px;
            background: #fee;
            color: #c33;
            border-radius: 12px;
            border-left: 4px solid #c33;
        }

        .order-details {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
        }

        .order-detail-item {
            padding: 12px;
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
        }

        .order-detail-item label {
            font-weight: 600;
            color: #666;
            display: block;
            margin-bottom: 5px;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .order-detail-item .value {
            font-size: 15px;
            color: #333;
            font-weight: 500;
        }

        .status-badge {
            display: inline-block;
            padding: 6px 14px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 600;
        }

        .status-new { background: #e3f2fd; color: #1976d2; }
        .status-processing { background: #fff3e0; color: #f57c00; }
        .status-in_work { background: #e8f5e9; color: #388e3c; }
        .status-completed { background: #e0f2f1; color: #00796b; }
        .status-cancelled { background: #ffebee; color: #d32f2f; }

        /* Преимущества */
        .advantages {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 30px;
            margin-bottom: 40px;
        }

        .advantage {
            text-align: center;
            padding: 30px 20px;
            background: white;
            border-radius: 20px;
            transition: all 0.3s;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
        }

        .advantage:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 35px rgba(0,0,0,0.1);
        }

        .advantage h3 {
            color: #1e3c72;
            margin-bottom: 10px;
            font-size: 20px;
        }

        .advantage p {
            color: #666;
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

        /* Футер */
        .footer {
            background: #1a1a2e;
            color: white;
            text-align: center;
            padding: 40px;
            flex-shrink: 0;
            margin-top: auto;
        }

        @media (max-width: 768px) {
            .slider {
                height: 300px;
            }
            
            .slide-caption h3 {
                font-size: 20px;
            }
            
            .slide-caption p {
                font-size: 12px;
            }
            
            .slide-caption {
                padding: 20px;
            }
            
            .slider-btn {
                width: 40px;
                height: 40px;
                font-size: 18px;
            }
            
            .order-details {
                grid-template-columns: 1fr;
            }
            
            .tracking-form {
                flex-direction: column;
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
        }
    </style>
</head>
<body>
    <div class="nav">
        <div class="nav-container">
            <a href="index.php" class="logo">Домовой</a>
            <div class="nav-links">
                <a href="index.php">Главная</a>
                <?php if(isset($_SESSION['user_id'])): ?>
                    <a href="dashboard.php">Мои заявки</a>
                    <a href="create_order.php">Создать заявку</a>
                    <a href="logout.php">Выйти</a>
                <?php else: ?>
                    <a href="login.php">Вход</a>
                    <a href="register.php">Регистрация</a>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="header">
        <h1>Домовой</h1>
        <p>Снимите жилье своей мечты с комфортом и выгодой</p>
    </div>

    <div class="container">
        <!-- КРАСИВЫЙ СЛАЙДЕР -->
        <div class="slider-section">
            <h2>Лучшие предложения аренды</h2>
            <div class="slider-container">
                <div class="slider">
                    <div class="slides" id="slides">
                        <div class="slide">
                            <img src="https://static.photoplace.pro/cache/cd86d3d4db21709a794f6bba10cea696650ffaa2/4592038c509e3ea30518addd78499baeddc2e2c8/487a6df2f2cb3eb6bc770f2de6986797811859ec.jpg" alt="Студия в центре">
                            <div class="slide-caption">
                                <h3>Студия в центре города</h3>
                                <p>Всё необходимое для комфортной жизни рядом с домом</p>
                            </div>
                        </div>
                        <div class="slide">
                            <img src="https://eventbooking.ru/full/dbfe392653d5c0b0773de240484f8ed4660c17d64a13f.webp" alt="Апартаменты с видом">
                            <div class="slide-caption">
                                <h3>Апартаменты с панорамным видом</h3>
                                <p>Роскошный интерьер и живописная панорама из окна</p>
                            </div>
                        </div>
                        <div class="slide">
                            <img src="https://izburg.ru/pic/catprev3/files/lists/Projects/51_Image_1547726998_683.jpg" alt="Загородный дом">
                            <div class="slide-caption">
                                <h3>Уютный загородный дом</h3>
                                <p>Просторный участок и свежий воздух для всей семьи</p>
                            </div>
                        </div>
                        <div class="slide">
                            <img src="https://hoff.ru/upload/medialibrary/5be/fngeynk1hetwf4d63rdc2lscvv9yf0m6.jpg" alt="Дизайнерский лофт">
                            <div class="slide-caption">
                                <h3>Стильный лофт в новостройке</h3>
                                <p>Современный ремонт и развитая инфраструктура</p>
                            </div>
                        </div>
                        <div class="slide">
                            <img src="https://cdn.mskguru.ru/uploads/news/apartamentyy-premiumklassa--lideryy-po-rostu-cen_l.jpg" alt="Элитные апартаменты">
                            <div class="slide-caption">
                                <h3>Премиум апартаменты</h3>
                                <p>Элитное жильё для ценителей комфорта</p>
                            </div>
                        </div>
                    </div>
                    <button class="slider-btn prev" id="prevBtn">←</button>
                    <button class="slider-btn next" id="nextBtn">→</button>
                    <div class="dots" id="dots"></div>
                </div>
            </div>
        </div>

        <!-- Блок отслеживания заявки -->
        <div class="tracking-section">
            <h2>Отследить заявку</h2>
            <form method="POST" class="tracking-form">
                <input type="text" name="order_id" placeholder="Введите номер заявки" required>
                <button type="submit" name="track_order">Найти заявку</button>
            </form>

            <?php if($tracking_error): ?>
                <div class="tracking-error">
                    <strong>Ошибка:</strong> <?=$tracking_error?>
                </div>
            <?php endif; ?>

            <?php if($tracking_result): ?>
                <div class="tracking-result">
                    <h3>Результат поиска</h3>
                    <div class="order-details">
                        <div class="order-detail-item">
                            <label>Номер заявки</label>
                            <div class="value">#<?=$tracking_result['id']?></div>
                        </div>
                        <div class="order-detail-item">
                            <label>Статус</label>
                            <div class="value">
                                <span class="status-badge status-<?=$tracking_result['status']?>">
                                    <?=$tracking_result['status_label']?>
                                </span>
                            </div>
                        </div>
                        <div class="order-detail-item">
                            <label>Название</label>
                            <div class="value"><?=htmlspecialchars($tracking_result['title'])?></div>
                        </div>
                        <div class="order-detail-item">
                            <label>Пользователь</label>
                            <div class="value"><?=htmlspecialchars($tracking_result['login'] ?? 'Гость')?></div>
                        </div>
                        <div class="order-detail-item">
                            <label>Дата создания</label>
                            <div class="value"><?=date('d.m.Y H:i', strtotime($tracking_result['created_at']))?></div>
                        </div>
                        <div class="order-detail-item">
                            <label>Желаемая дата</label>
                            <div class="value"><?=date('d.m.Y', strtotime($tracking_result['desired_date']))?> <?=$tracking_result['desired_time']?></div>
                        </div>
                        <div class="order-detail-item">
                            <label>Способ оплаты</label>
                            <div class="value"><?=$tracking_result['payment_method'] == 'cash' ? 'Наличными' : 'Картой'?></div>
                        </div>
                        <div class="order-detail-item">
                            <label>Описание</label>
                            <div class="value"><?=nl2br(htmlspecialchars($tracking_result['description']))?></div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <!-- Преимущества -->
        <h2 style="text-align: center; margin-bottom: 30px;">Почему выбирают нас</h2>
        <div class="advantages">
            <div class="advantage">
                <h3>Быстрое оформление</h3>
                <p>Создайте заявку за 1 минуту</p>
            </div>
            <div class="advantage">
                <h3>Отслеживание статуса</h3>
                <p>Контролируйте выполнение в реальном времени</p>
            </div>
            <div class="advantage">
                <h3>Круглосуточная поддержка</h3>
                <p>Мы всегда на связи 24/7</p>
            </div>
            <div class="advantage">
                <h3>Безопасность данных</h3>
                <p>Ваши данные под надежной защитой</p>
            </div>
        </div>
    </div>

    <div class="footer">
        <p>© 2026 АрендаЖильё.ру. Все права защищены.</p>
        <p style="margin-top: 10px; font-size: 14px;">Телефон: 8 (800) 123-45-67 | Email: support@mail.ru</p>
    </div>

    <script>
        // КРАСИВЫЙ СЛАЙДЕР
        let currentSlide = 0;
        const slides = document.querySelectorAll('.slide');
        const slidesContainer = document.getElementById('slides');
        const totalSlides = slides.length;
        let autoSlideInterval;
        let isPlaying = true;

        // Активация анимации для активного слайда
        function activateSlideAnimation() {
            slides.forEach((slide, index) => {
                if (index === currentSlide) {
                    slide.classList.add('active-caption');
                } else {
                    slide.classList.remove('active-caption');
                }
            });
        }

        // Создание индикаторов (точек)
        const dotsContainer = document.getElementById('dots');
        for (let i = 0; i < totalSlides; i++) {
            const dot = document.createElement('div');
            dot.classList.add('dot');
            if (i === 0) dot.classList.add('active');
            dot.addEventListener('click', () => goToSlide(i));
            dotsContainer.appendChild(dot);
        }

        // Обновление слайдов
        function updateSlides() {
            slidesContainer.style.transform = `translateX(-${currentSlide * 100}%)`;
            document.querySelectorAll('.dot').forEach((dot, index) => {
                if (index === currentSlide) {
                    dot.classList.add('active');
                } else {
                    dot.classList.remove('active');
                }
            });
            activateSlideAnimation();
        }

        // Следующий слайд
        function nextSlide() {
            currentSlide = (currentSlide + 1) % totalSlides;
            updateSlides();
        }

        // Предыдущий слайд
        function prevSlide() {
            currentSlide = (currentSlide - 1 + totalSlides) % totalSlides;
            updateSlides();
        }

        // Переход на конкретный слайд
        function goToSlide(index) {
            currentSlide = index;
            updateSlides();
            resetAutoSlide();
        }

        // Запуск автоматической смены слайдов
        function startAutoSlide() {
            if (autoSlideInterval) {
                clearInterval(autoSlideInterval);
            }
            autoSlideInterval = setInterval(nextSlide, 4000);
        }

        // Сброс автоматической смены
        function resetAutoSlide() {
            if (isPlaying) {
                startAutoSlide();
            }
        }

        // Остановка автоматической смены
        function stopAutoSlide() {
            if (autoSlideInterval) {
                clearInterval(autoSlideInterval);
                autoSlideInterval = null;
            }
        }

        // Обработчики кнопок
        document.getElementById('nextBtn').addEventListener('click', () => {
            nextSlide();
            resetAutoSlide();
        });

        document.getElementById('prevBtn').addEventListener('click', () => {
            prevSlide();
            resetAutoSlide();
        });

        // Пауза при наведении на слайдер
        const sliderContainer = document.querySelector('.slider-container');
        sliderContainer.addEventListener('mouseenter', () => {
            isPlaying = false;
            stopAutoSlide();
        });

        sliderContainer.addEventListener('mouseleave', () => {
            isPlaying = true;
            startAutoSlide();
        });

        // Активация анимации для первого слайда
        activateSlideAnimation();

        // Запуск слайдера
        startAutoSlide();
    </script>
</body>
</html>
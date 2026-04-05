<?php
session_start();
require_once 'config.php';

// Проверка авторизации администратора
if(!isset($_SESSION['admin_logged_in'])) {
    header('Location: admin.php');
    exit;
}

$success = '';
$error = '';

// Типы недвижимости
$property_types = [
    'apartment' => 'Квартира',
    'house' => 'Загородный дом',
    'new_building' => 'Новостройка',
    'townhouse' => 'Студия',
    'commercial' => 'Коммерческая недвижимость'
];

// Проверяем/обновляем структуру таблицы apartments
try {
    $columns = $pdo->query("SHOW COLUMNS FROM apartments")->fetchAll(PDO::FETCH_COLUMN);
    
    if(!in_array('image_path', $columns)) {
        $pdo->exec("ALTER TABLE apartments ADD COLUMN image_path VARCHAR(255) DEFAULT NULL");
    }
    if(!in_array('property_type', $columns)) {
        $pdo->exec("ALTER TABLE apartments ADD COLUMN property_type VARCHAR(50) DEFAULT 'apartment'");
    }
    if(!in_array('address', $columns)) {
        $pdo->exec("ALTER TABLE apartments ADD COLUMN address VARCHAR(500) DEFAULT NULL");
    }
    
} catch(PDOException $e) {
    // Создаем таблицу с новыми полями
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS apartments (
            id INT AUTO_INCREMENT PRIMARY KEY,
            property_type VARCHAR(50) DEFAULT 'apartment',
            number VARCHAR(10) DEFAULT NULL UNIQUE,
            address VARCHAR(500) DEFAULT NULL,
            floor INT DEFAULT NULL,
            rooms INT DEFAULT NULL,
            area DECIMAL(5,1) NOT NULL,
            price DECIMAL(10,2) NOT NULL,
            status ENUM('free', 'booked', 'occupied') DEFAULT 'free',
            booked_by INT NULL,
            booked_date DATETIME NULL,
            image_path VARCHAR(255) DEFAULT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ");
}

// === ОБРАБОТКА ДОБАВЛЕНИЯ/РЕДАКТИРОВАНИЯ ===
if($_POST && (isset($_POST['add_apartment']) || isset($_POST['edit_apartment']))) {
    $property_type = $_POST['property_type'] ?? 'apartment';
    $number = !empty($_POST['number']) ? trim($_POST['number']) : null;
    $address = trim($_POST['address'] ?? '');
    $floor = !empty($_POST['floor']) ? (int)$_POST['floor'] : null;
    $rooms = !empty($_POST['rooms']) ? (int)$_POST['rooms'] : null;
    $area = (float)($_POST['area'] ?? 0);
    $price = (float)($_POST['price'] ?? 0);
    $status = $_POST['status'] ?? 'free';
    
    if(isset($_POST['add_apartment'])) {
        // === ИСПРАВЛЕНИЕ ОШИБКИ: проверка на дубликат номера ===
        if(!empty($number)) {
            $checkStmt = $pdo->prepare("SELECT id FROM apartments WHERE number = ?");
            $checkStmt->execute([$number]);
            if($checkStmt->rowCount() > 0) {
                $error = "Ошибка: Квартира/объект с номером '{$number}' уже существует! Используйте другой номер.";
            } else {
                $stmt = $pdo->prepare("INSERT INTO apartments (property_type, number, address, floor, rooms, area, price, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                if($stmt->execute([$property_type, $number, $address, $floor, $rooms, $area, $price, $status])) {
                    $success = "Объект успешно добавлен!";
                } else {
                    $error = "Ошибка при добавлении объекта";
                }
            }
        } else {
            // Если номер пустой - вставляем без проверки (NULL допустим)
            $stmt = $pdo->prepare("INSERT INTO apartments (property_type, number, address, floor, rooms, area, price, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            if($stmt->execute([$property_type, $number, $address, $floor, $rooms, $area, $price, $status])) {
                $success = "Объект успешно добавлен!";
            } else {
                $error = "Ошибка при добавлении объекта";
            }
        }
    } elseif(isset($_POST['edit_apartment'])) {
        $id = (int)($_POST['id'] ?? 0);
        
        // При редактировании тоже проверяем, не занят ли номер другим объектом
        if(!empty($number)) {
            $checkStmt = $pdo->prepare("SELECT id FROM apartments WHERE number = ? AND id != ?");
            $checkStmt->execute([$number, $id]);
            if($checkStmt->rowCount() > 0) {
                $error = "Ошибка: Квартира/объект с номером '{$number}' уже существует у другого объекта!";
            } else {
                $stmt = $pdo->prepare("UPDATE apartments SET property_type = ?, number = ?, address = ?, floor = ?, rooms = ?, area = ?, price = ?, status = ? WHERE id = ?");
                if($stmt->execute([$property_type, $number, $address, $floor, $rooms, $area, $price, $status, $id])) {
                    $success = "Объект успешно обновлен!";
                } else {
                    $error = "Ошибка при обновлении объекта";
                }
            }
        } else {
            $stmt = $pdo->prepare("UPDATE apartments SET property_type = ?, number = ?, address = ?, floor = ?, rooms = ?, area = ?, price = ?, status = ? WHERE id = ?");
            if($stmt->execute([$property_type, $number, $address, $floor, $rooms, $area, $price, $status, $id])) {
                $success = "Объект успешно обновлен!";
            } else {
                $error = "Ошибка при обновлении объекта";
            }
        }
    }
}

// Обработка удаления
if(isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE apartment_id = ?");
    $stmt->execute([$id]);
    $count = $stmt->fetchColumn();
    
    if($count == 0) {
        $stmt = $pdo->prepare("SELECT image_path FROM apartments WHERE id = ?");
        $stmt->execute([$id]);
        $apartment = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!empty($apartment['image_path']) && file_exists($apartment['image_path'])) {
            unlink($apartment['image_path']);
        }
        
        $stmt = $pdo->prepare("DELETE FROM apartments WHERE id = ?");
        if($stmt->execute([$id])) {
            $success = "Объект удален!";
        } else {
            $error = "Ошибка при удалении";
        }
    } else {
        $error = "Нельзя удалить - есть заявки!";
    }
}

// Получение списка объектов
$apartments = [];
try {
    $stmt = $pdo->query("SELECT * FROM apartments ORDER BY id DESC");
    $apartments = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $pdo->exec("
        INSERT IGNORE INTO apartments (property_type, number, address, floor, rooms, area, price, status) VALUES
        ('apartment', '101', 'ул. Центральная, д. 1, кв. 101', 1, 1, 35.5, 25000, 'free'),
        ('apartment', '102', 'ул. Центральная, д. 1, кв. 102', 1, 2, 48.2, 35000, 'free'),
        ('house', NULL, 'пос. Солнечный, ул. Лесная, 15', NULL, 4, 120.5, 85000, 'free'),
        ('new_building', '45', 'ЖК \"Новое небо\", корп. 2, кв. 45', 5, 2, 55.0, 45000, 'free'),
        ('townhouse', NULL, 'КП \"Английский квартал\", д. 12', NULL, 3, 95.8, 65000, 'free')
    ");
    $stmt = $pdo->query("SELECT * FROM apartments ORDER BY id DESC");
    $apartments = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Объект для редактирования
$edit_apartment = null;
if(isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    $stmt = $pdo->prepare("SELECT * FROM apartments WHERE id = ?");
    $stmt->execute([$id]);
    $edit_apartment = $stmt->fetch(PDO::FETCH_ASSOC);
}

function getTypeName($type, $types) {
    return $types[$type] ?? $type;
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Управление недвижимостью - Админ панель</title>

        <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        body { 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
            background: #f5f5f5;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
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
            max-width: 1400px; 
            margin: 0 auto; 
            padding: 40px 20px;
            flex: 1 0 auto;
            width: 100%;
        }
        
        .btn {
            padding: 10px 20px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.2s;
            display: inline-block;
            border: none;
            cursor: pointer;
        }
        
        .btn-primary { background: #667eea; color: white; }
        .btn-primary:hover { background: #5a67d8; transform: translateY(-2px); }
        .btn-danger { background: #ef4444; color: white; }
        .btn-danger:hover { background: #dc2626; }
        .btn-success { background: #10b981; color: white; }
        .btn-success:hover { background: #059669; }
        .btn-secondary { background: #6b7280; color: white; }
        .btn-secondary:hover { background: #4b5563; }
        
        .success { background: #d1fae5; color: #065f46; padding: 16px; border-radius: 8px; margin-bottom: 24px; }
        .error { background: #fee2e2; color: #991b1b; padding: 16px; border-radius: 8px; margin-bottom: 24px; }
        
        .form-card {
            background: white;
            border-radius: 12px;
            padding: 24px;
            margin-bottom: 30px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }
        
        .form-card h2 {
            color: #1f2937;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #e5e7eb;
        }
        
        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
        }
        
        .form-group {
            margin-bottom: 15px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #374151;
            font-size: 14px;
        }
        
        .form-group input, .form-group select, .form-group textarea {
            width: 100%;
            padding: 10px;
            border: 2px solid #e5e7eb;
            border-radius: 8px;
            font-size: 14px;
        }
        
        .form-group input:focus, .form-group select:focus, .form-group textarea:focus {
            border-color: #667eea;
            outline: none;
        }
        
        .form-group textarea {
            resize: vertical;
            min-height: 60px;
        }
        
        .apartments-table {
            background: white;
            border-radius: 12px;
            overflow-x: auto;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }
        
        table { width: 100%; border-collapse: collapse; min-width: 800px; }
        
        th {
            background: #f8fafc;
            padding: 15px;
            text-align: left;
            font-weight: 600;
            color: #1f2937;
            border-bottom: 2px solid #e5e7eb;
        }
        
        td { padding: 15px; border-bottom: 1px solid #e5e7eb; vertical-align: middle; }
        
        .status-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        
        .status-free { background: #d1fae5; color: #065f46; }
        .status-booked { background: #fed7aa; color: #92400e; }
        .status-occupied { background: #fee2e2; color: #991b1b; }
        
        .action-buttons { display: flex; gap: 10px; flex-wrap: wrap; }
        .btn-small { padding: 5px 12px; font-size: 12px; }
        
        .type-badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
        }
        
        .type-apartment { background: #dbeafe; color: #1e40af; }
        .type-house { background: #dcfce7; color: #166534; }
        .type-new_building { background: #fef08a; color: #854d0e; }
        .type-townhouse { background: #fce7f3; color: #9d174d; }
        .type-commercial { background: #fed7aa; color: #9a3412; }
        
        .address-text {
            max-width: 250px;
            white-space: normal;
            word-break: break-word;
            font-size: 13px;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-top: 15px;
        }
        
        .stat-card {
            background: white;
            padding: 15px;
            border-radius: 10px;
            text-align: center;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
        }
        
        .stat-number {
            font-size: 28px;
            font-weight: bold;
            color: #667eea;
        }
        
        .stat-label {
            color: #6b7280;
            margin-top: 5px;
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
            .form-grid { grid-template-columns: 1fr; }
            .action-buttons { flex-direction: column; }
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
                <a href="admin.php">Заявки</a>
                <a href="admin_apartments.php">Управление объектами</a>
                <a href="admin.php?logout=1" class="btn btn-danger">Выйти</a>
            </div>
        </div>
    </div>

    <div class="header">
        <h1>Управление недвижимостью</h1>
        <p>Добавление, редактирование и удаление объектов</p>
    </div>

    <div class="container">
        <?php if($success): ?>
            <div class="success"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>
        <?php if($error): ?>
            <div class="error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <!-- ФОРМА ДОБАВЛЕНИЯ/РЕДАКТИРОВАНИЯ -->
        <div class="form-card">
            <h2><?= $edit_apartment ? 'Редактировать объект' : 'Добавить объект недвижимости' ?></h2>
            <form method="POST">
                <?php if($edit_apartment): ?>
                    <input type="hidden" name="id" value="<?= $edit_apartment['id'] ?>">
                    <input type="hidden" name="edit_apartment" value="1">
                <?php else: ?>
                    <input type="hidden" name="add_apartment" value="1">
                <?php endif; ?>

                <div class="form-grid">
                    <div class="form-group">
                        <label>Тип недвижимости *</label>
                        <select name="property_type" required>
                            <?php foreach($property_types as $key => $name): ?>
                                <option value="<?= $key ?>" <?= (isset($edit_apartment['property_type']) && $edit_apartment['property_type'] == $key) ? 'selected' : '' ?>>
                                    <?= $name ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Номер/Корпус (если есть)</label>
                        <input type="text" name="number" value="<?= htmlspecialchars($edit_apartment['number'] ?? '') ?>" maxlength="10" placeholder="Напр.: 101, корп.2">
                    </div>
                    
                    <div class="form-group">
                        <label>Адрес *</label>
                        <textarea name="address" rows="2" placeholder="Напр.: г. Москва, ул. Ленина, д. 10"><?= htmlspecialchars($edit_apartment['address'] ?? '') ?></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label>Этаж</label>
                        <input type="number" name="floor" value="<?= $edit_apartment['floor'] ?? '' ?>" min="1" max="50" placeholder="Для дома - оставьте пустым">
                    </div>
                    
                    <div class="form-group">
                        <label>Комнат</label>
                        <input type="number" name="rooms" value="<?= $edit_apartment['rooms'] ?? '' ?>" min="1" max="10" placeholder="Количество комнат">
                    </div>
                    
                    <div class="form-group">
                        <label>Площадь (м²) *</label>
                        <input type="number" step="0.1" name="area" value="<?= $edit_apartment['area'] ?? '' ?>" required min="10" max="1000">
                    </div>
                    
                    <div class="form-group">
                        <label>Цена (₽/мес) *</label>
                        <input type="number" name="price" value="<?= $edit_apartment['price'] ?? '' ?>" required min="5000" step="1000">
                    </div>
                    
                    <div class="form-group">
                        <label>Статус *</label>
                        <select name="status" required>
                            <option value="free" <?= (isset($edit_apartment['status']) && $edit_apartment['status'] == 'free') ? 'selected' : '' ?>>Свободна</option>
                            <option value="booked" <?= (isset($edit_apartment['status']) && $edit_apartment['status'] == 'booked') ? 'selected' : '' ?>>Забронирована</option>
                            <option value="occupied" <?= (isset($edit_apartment['status']) && $edit_apartment['status'] == 'occupied') ? 'selected' : '' ?>>Занята</option>
                        </select>
                    </div>
                </div>
                
                <div style="margin-top: 25px; padding-top: 20px; border-top: 2px solid #e5e7eb;">
                    <?php if($edit_apartment): ?>
                        <button type="submit" class="btn btn-primary" style="padding: 12px 30px; font-size: 16px;">Сохранить изменения</button>
                        <a href="admin_apartments.php" class="btn btn-secondary">Отмена</a>
                    <?php else: ?>
                        <button type="submit" class="btn btn-primary" style="padding: 12px 30px; font-size: 16px;">Добавить объект</button>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <!-- ТАБЛИЦА ОБЪЕКТОВ -->
        <div class="apartments-table">
            <h2 style="padding: 20px; margin: 0; background: #f8fafc; border-bottom: 1px solid #e5e7eb;">
                Список объектов (<?= count($apartments) ?>)
            </h2>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Тип</th>
                        <th>Номер</th>
                        <th>Адрес</th>
                        <th>Этаж</th>
                        <th>Комн.</th>
                        <th>Площ.</th>
                        <th>Цена (₽)</th>
                        <th>Статус</th>
                        <th>Действия</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(empty($apartments)): ?>
                        <tr>
                            <td colspan="10" style="text-align: center; padding: 40px; color: #6b7280;">
                                Нет объектов недвижимости. Добавьте первый!
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach($apartments as $apt): ?>
                        <tr>
                            <td><?= $apt['id'] ?></td>
                            <td>
                                <span class="type-badge type-<?= $apt['property_type'] ?>">
                                    <?= getTypeName($apt['property_type'], $property_types) ?>
                                </span>
                            </td>
                            <td><?= htmlspecialchars($apt['number'] ?? '—') ?></td>
                            <td class="address-text"><?= htmlspecialchars($apt['address'] ?? '—') ?></td>
                            <td><?= $apt['floor'] ?? '—' ?></td>
                            <td><?= $apt['rooms'] ?? '—' ?></td>
                            <td><?= $apt['area'] ?> м²</td>
                            <td><?= number_format($apt['price'], 0, '', ' ') ?></td>
                            <td>
                                <span class="status-badge status-<?= $apt['status'] ?>">
                                    <?= [
                                        'free' => 'Свободна',
                                        'booked' => 'Бронь', 
                                        'occupied' => 'Занята'
                                    ][$apt['status']] ?? $apt['status'] ?>
                                </span>
                            </td>
                            <td class="action-buttons">
                                <a href="?edit=<?= $apt['id'] ?>" class="btn btn-primary btn-small">Ред.</a>
                                <a href="?delete=<?= $apt['id'] ?>" class="btn btn-danger btn-small" 
                                   onclick="return confirm('Удалить объект?')">Удалить</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php if(!empty($apartments)): ?>
        <div style="margin-top: 30px; padding: 25px; background: white; border-radius: 12px; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
            <h3 style="margin-bottom: 20px; color: #1f2937;">Статистика по типам недвижимости</h3>
            <?php
            $type_stats = [];
            $status_stats = ['free' => 0, 'booked' => 0, 'occupied' => 0];
            
            foreach($apartments as $apt) {
                $type = $apt['property_type'];
                if(!isset($type_stats[$type])) $type_stats[$type] = 0;
                $type_stats[$type]++;
                $status_stats[$apt['status']]++;
            }
            ?>
            <div class="stats-grid">
                <?php foreach($property_types as $key => $name): ?>
                    <?php if(isset($type_stats[$key])): ?>
                        <div class="stat-card">
                            <div class="stat-number"><?= $type_stats[$key] ?></div>
                            <div class="stat-label"><?= $name ?></div>
                        </div>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
            
            <h3 style="margin: 25px 0 15px 0;">Статусы</h3>
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-number" style="color: #10b981;"><?= $status_stats['free'] ?></div>
                    <div class="stat-label">Свободно</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number" style="color: #f59e0b;"><?= $status_stats['booked'] ?></div>
                    <div class="stat-label">Забронировано</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number" style="color: #ef4444;"><?= $status_stats['occupied'] ?></div>
                    <div class="stat-label">Занято</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?= count($apartments) ?></div>
                    <div class="stat-label">Всего объектов</div>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <div class="footer">
        <p>© 2026 АрендаЖильё.ру. Все права защищены.</p>
        <p style="margin-top: 10px; font-size: 14px;">Телефон: 8 (800) 123-45-67 | Email: support@mail.ru</p>
    </div>
</body>
</html>
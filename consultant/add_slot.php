<?php
require_once '../config.php';
require_once '../includes/auth_functions.php';
require_once '../includes/utils.php';

requireLogin();
requireRole('consultant');

$userId = getCurrentUserId();
$pdo = getConnection();
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $consultationTypeId = (int)$_POST['consultation_type_id'];
    $startTime = $_POST['start_time'];
    $endTime = $_POST['end_time'];
    
    if (empty($consultationTypeId) || empty($startTime) || empty($endTime)) {
        $error = 'Пожалуйста, заполните все поля';
    } elseif (strtotime($startTime) >= strtotime($endTime)) {
        $error = 'Время окончания должно быть позже времени начала';
    } elseif (strtotime($startTime) < time()) {
        $error = 'Нельзя создать слот на прошедшее время';
    } else {
        if (createFreeSlot($userId, $consultationTypeId, $startTime, $endTime)) {
            $success = 'Свободный слот успешно создан';
        } else {
            $error = 'Ошибка при создании слота';
        }
    }
}

// Get all consultation types
$consultationTypes = getAllConsultationTypes();
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Добавить свободный слот</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <header>
        <div class="header-content">
            <h1>Добавить свободный слот</h1>
            <nav>
                <ul>
                    <li><a href="../index.php">Главная</a></li>
                    <li><a href="index.php">Кабинет консультанта</a></li>
                    <li><a href="../logout.php">Выйти (<?= htmlspecialchars(getUserName()) ?>)</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <div class="main-content">
        <div class="container">
            <div class="card">
                <h2 class="card-header">Создать новый свободный слот</h2>
                
                <?php if ($error): ?>
                    <div style="color: red; margin-bottom: 15px;"><?= htmlspecialchars($error) ?></div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div style="color: green; margin-bottom: 15px;"><?= htmlspecialchars($success) ?></div>
                    <a href="my_slots.php" class="btn">Просмотреть мои слоты</a>
                <?php endif; ?>
                
                <form method="post">
                    <div class="form-group">
                        <label for="consultation_type_id">Тип консультации*:</label>
                        <select id="consultation_type_id" name="consultation_type_id" required>
                            <option value="">Выберите тип консультации</option>
                            <?php foreach ($consultationTypes as $type): ?>
                                <option value="<?= $type['id'] ?>"><?= htmlspecialchars($type['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="start_time">Время начала*:</label>
                        <input type="datetime-local" id="start_time" name="start_time" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="end_time">Время окончания*:</label>
                        <input type="datetime-local" id="end_time" name="end_time" required>
                    </div>
                    
                    <button type="submit" class="btn btn-success">Создать слот</button>
                    <a href="index.php" class="btn">Отмена</a>
                </form>
            </div>
        </div>
    </div>

    <footer>
        <div class="container">
            <p>&copy; 2026 Система бронирования консультаций. Все права защищены.</p>
        </div>
    </footer>
</body>
</html>
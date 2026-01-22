<?php
require_once 'config.php';
require_once 'includes/auth_functions.php';
require_once 'includes/utils.php';

requireLogin();

if (getUserRole() !== 'client') {
    header('Location: dashboard.php');
    exit();
}

$userId = getCurrentUserId();
$error = '';
$success = '';

// Handle booking
if (isset($_GET['slot_id'])) {
    $slotId = (int)$_GET['slot_id'];
    
    if (bookSlot($slotId, $userId)) {
        $success = 'Вы успешно записались на консультацию!';
    } else {
        $error = 'Ошибка при записи на консультацию. Возможно, слот уже занят.';
    }
}

// Get available slots
$availableSlots = getAvailableSlots();

// Filter by date if specified
$dateFilter = isset($_GET['date']) ? $_GET['date'] : null;
if ($dateFilter) {
    $availableSlots = array_filter($availableSlots, function($slot) use ($dateFilter) {
        return date('Y-m-d', strtotime($slot['start_time'])) === $dateFilter;
    });
}

// Get all consultation types
$consultationTypes = getAllConsultationTypes();

// Get all consultants
try {
    $pdo = getConnection();
    $stmt = $pdo->query("SELECT id, first_name, last_name FROM users WHERE role = 'consultant'");
    $consultants = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $consultants = [];
    error_log("Error fetching consultants: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Запись на консультацию</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <header>
        <div class="header-content">
            <h1>Запись на консультацию</h1>
            <nav>
                <ul>
                    <li><a href="index.php">Главная</a></li>
                    <li><a href="dashboard.php">Мой кабинет</a></li>
                    <li><a href="logout.php">Выйти (<?= htmlspecialchars(getUserName()) ?>)</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <div class="main-content">
        <div class="container">
            <div class="card">
                <h2 class="card-header">Доступные слоты для записи</h2>
                
                <?php if ($error): ?>
                    <div style="color: red; margin-bottom: 15px;"><?= htmlspecialchars($error) ?></div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div style="color: green; margin-bottom: 15px;"><?= htmlspecialchars($success) ?></div>
                    <a href="dashboard.php" class="btn">Вернуться в личный кабинет</a>
                <?php endif; ?>
                
                <form method="get" style="margin-bottom: 20px;">
                    <div style="display: flex; gap: 15px; flex-wrap: wrap; align-items: center;">
                        <div class="form-group">
                            <label for="date">Фильтр по дате:</label>
                            <input type="date" id="date" name="date" value="<?= htmlspecialchars($dateFilter ?? '') ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="consultant">Консультант:</label>
                            <select id="consultant" name="consultant">
                                <option value="">Все консультанты</option>
                                <?php foreach ($consultants as $consultant): ?>
                                    <option value="<?= $consultant['id'] ?>" 
                                        <?= (isset($_GET['consultant']) && $_GET['consultant'] == $consultant['id']) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($consultant['first_name'] . ' ' . $consultant['last_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="type">Тип консультации:</label>
                            <select id="type" name="type">
                                <option value="">Все типы</option>
                                <?php foreach ($consultationTypes as $type): ?>
                                    <option value="<?= $type['id'] ?>" 
                                        <?= (isset($_GET['type']) && $_GET['type'] == $type['id']) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($type['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <button type="submit" class="btn">Применить фильтр</button>
                        <a href="book_consultation.php" class="btn btn-warning">Сбросить фильтры</a>
                    </div>
                </form>
                
                <?php if (count($availableSlots) > 0): ?>
                    <div>
                        <p>Найдено <?= count($availableSlots) ?> доступных слотов:</p>
                        <?php foreach ($availableSlots as $slot): ?>
                            <div class="slot-item">
                                <div class="slot-time"><?= formatDate($slot['start_time']) ?> - <?= formatTime($slot['end_time']) ?></div>
                                <div class="slot-type"><strong>Тип:</strong> <?= htmlspecialchars($slot['type_name']) ?></div>
                                <div class="slot-consultant"><strong>Консультант:</strong> <?= htmlspecialchars($slot['first_name'] . ' ' . $slot['last_name']) ?></div>
                                <button class="book-btn" onclick="confirmBooking(<?= $slot['id'] ?>)">Записаться</button>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p>К сожалению, в настоящее время нет доступных слотов для записи.</p>
                    <p>Попробуйте изменить параметры фильтрации или зайдите позже.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <footer>
        <div class="container">
            <p>&copy; 2026 Система бронирования консультаций. Все права защищены.</p>
        </div>
    </footer>

    <script>
        function confirmBooking(slotId) {
            if (confirm('Вы уверены, что хотите записаться на эту консультацию?')) {
                window.location.href = 'book_consultation.php?slot_id=' + slotId;
            }
        }
    </script>
</body>
</html>
<?php
require_once '../config.php';
require_once '../includes/auth_functions.php';
require_once '../includes/utils.php';

requireLogin();
requireRole('consultant');

$userId = getCurrentUserId();
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Кабинет консультанта</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <header>
        <div class="header-content">
            <h1>Кабинет консультанта</h1>
            <nav>
                <ul>
                    <li><a href="../index.php">Главная</a></li>
                    <li><a href="../dashboard.php">Личный кабинет</a></li>
                    <li><a href="../logout.php">Выйти (<?= htmlspecialchars(getUserName()) ?>)</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <div class="main-content">
        <div class="container">
            <div class="card">
                <h2 class="card-header">Добро пожаловать, <?= htmlspecialchars(getUserName()) ?>!</h2>
                <p>Вы вошли как консультант системы бронирования консультаций.</p>
            </div>

            <div class="dashboard-grid">
                <div class="dashboard-card">
                    <h3>Мои предстоящие консультации</h3>
                    <?php
                    $stmt = $pdo->prepare("
                        SELECT COUNT(*) as count 
                        FROM appointments a
                        JOIN time_slots ts ON a.slot_id = ts.id
                        WHERE a.consultant_id = :consultant_id 
                        AND a.status = 'scheduled' 
                        AND ts.start_time >= NOW()
                    ");
                    $stmt->bindParam(':consultant_id', $userId);
                    $stmt->execute();
                    $upcomingCount = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
                    ?>
                    <p><?= $upcomingCount ?></p>
                    <a href="my_appointments.php" class="btn">Просмотреть</a>
                </div>
                
                <div class="dashboard-card">
                    <h3>Добавить свободный слот</h3>
                    <p></p>
                    <a href="add_slot.php" class="btn btn-success">Создать слот</a>
                </div>
                
                <div class="dashboard-card">
                    <h3>Мои свободные слоты</h3>
                    <?php
                    $stmt = $pdo->prepare("
                        SELECT COUNT(*) as count 
                        FROM time_slots 
                        WHERE consultant_id = :consultant_id 
                        AND is_booked = 0
                    ");
                    $stmt->bindParam(':consultant_id', $userId);
                    $stmt->execute();
                    $freeSlotsCount = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
                    ?>
                    <p><?= $freeSlotsCount ?></p>
                    <a href="my_slots.php" class="btn">Просмотреть</a>
                </div>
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
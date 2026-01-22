<?php
require_once '../config.php';
require_once '../includes/auth_functions.php';
require_once '../includes/utils.php';

requireLogin();
requireRole('client');
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Личный кабинет клиента</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <header>
        <div class="header-content">
            <h1>Личный кабинет клиента</h1>
            <nav>
                <ul>
                    <li><a href="../index.php">Главная</a></li>
                    <li><a href="../dashboard.php">Мой кабинет</a></li>
                    <li><a href="../logout.php">Выйти (<?= htmlspecialchars(getUserName()) ?>)</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <div class="main-content">
        <div class="container">
            <div class="card">
                <h2 class="card-header">Добро пожаловать, <?= htmlspecialchars(getUserName()) ?>!</h2>
                <p>Вы вошли как клиент системы бронирования консультаций.</p>
            </div>

            <div class="dashboard-grid">
                <div class="dashboard-card">
                    <h3>Мои записи</h3>
                    <?php
                    $stmt = $pdo->prepare("
                        SELECT COUNT(*) as count 
                        FROM appointments 
                        WHERE user_id = :user_id 
                        AND status = 'booked'
                    ");
                    $stmt->bindParam(':user_id', $_SESSION['user_id']);
                    $stmt->execute();
                    $scheduledCount = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
                    ?>
                    <p><?= $scheduledCount ?></p>
                    <a href="../dashboard.php" class="btn">Просмотреть</a>
                </div>
                
                <div class="dashboard-card">
                    <h3>Записаться на консультацию</h3>
                    <p></p>
                    <a href="../book_consultation.php" class="btn btn-success">Найти слот</a>
                </div>
                
                <div class="dashboard-card">
                    <h3>История консультаций</h3>
                    <?php
                    $stmt = $pdo->prepare("
                        SELECT COUNT(*) as count 
                        FROM appointments 
                        WHERE user_id = :user_id 
                        AND status != 'booked'
                    ");
                    $stmt->bindParam(':user_id', $_SESSION['user_id']);
                    $stmt->execute();
                    $historyCount = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
                    ?>
                    <p><?= $historyCount ?></p>
                    <a href="../dashboard.php" class="btn">Просмотреть</a>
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
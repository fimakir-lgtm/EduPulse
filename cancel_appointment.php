<?php
require_once 'config.php';
require_once 'includes/auth_functions.php';
require_once 'includes/utils.php';

requireLogin();

if (isset($_GET['id'])) {
    $appointmentId = (int)$_GET['id'];
    $userId = getCurrentUserId();
    $userRole = getUserRole();
    
    if (cancelAppointment($appointmentId, $userId, $userRole)) {
        $success = 'Запись на консультацию успешно отменена.';
    } else {
        $error = 'Ошибка при отмене записи. Возможно, у вас нет прав на отмену этой записи.';
    }
} else {
    header('Location: dashboard.php');
    exit();
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Отмена записи</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <header>
        <div class="header-content">
            <h1>Отмена записи</h1>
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
                <h2 class="card-header">Результат отмены записи</h2>
                
                <?php if (isset($success)): ?>
                    <div style="color: green; margin-bottom: 15px;"><?= htmlspecialchars($success) ?></div>
                    <a href="dashboard.php" class="btn btn-success">Вернуться в личный кабинет</a>
                <?php elseif (isset($error)): ?>
                    <div style="color: red; margin-bottom: 15px;"><?= htmlspecialchars($error) ?></div>
                    <a href="javascript:history.back()" class="btn">Вернуться назад</a>
                <?php endif; ?>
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
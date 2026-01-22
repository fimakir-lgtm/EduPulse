<?php
require_once '../config.php';
require_once '../includes/auth_functions.php';
require_once '../includes/utils.php';

requireLogin();
requireRole('admin');
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Панель администратора</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <header>
        <div class="header-content">
            <h1>Панель администратора</h1>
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
                <p>Вы вошли как администратор системы бронирования консультаций.</p>
            </div>

            <div class="dashboard-grid">
                <div class="dashboard-card">
                    <h3>Управление пользователями</h3>
                    <a href="manage_users.php" class="btn">Просмотреть пользователей</a>
                </div>
                
                <div class="dashboard-card">
                    <h3>Управление консультациями</h3>
                    <a href="manage_appointments.php" class="btn">Просмотреть записи</a>
                </div>
                
                <div class="dashboard-card">
                    <h3>Управление типами консультаций</h3>
                    <a href="manage_types.php" class="btn">Управление типами</a>
                </div>
                
                <div class="dashboard-card">
                    <h3>Статистика</h3>
                    <a href="statistics.php" class="btn">Просмотреть статистику</a>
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
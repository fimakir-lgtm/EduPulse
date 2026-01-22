<?php
require_once 'config.php';
require_once 'includes/auth_functions.php';
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Система бронирования консультаций</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <header>
        <div class="header-content">
            <h1>Система бронирования консультаций</h1>
            <nav>
                <ul>
                    <?php if (isLoggedIn()): ?>
                        <li><a href="dashboard.php">Личный кабинет</a></li>
                        <li><a href="logout.php">Выйти (<?= htmlspecialchars(getUserName()) ?>)</a></li>
                    <?php else: ?>
                        <li><a href="login.php">Вход</a></li>
                        <li><a href="register.php">Регистрация</a></li>
                    <?php endif; ?>
                </ul>
            </nav>
        </div>
    </header>

    <div class="main-content">
        <div class="container">
            <div class="card">
                <h2 class="card-header">Добро пожаловать в систему бронирования консультаций</h2>
                <p>Наш сервис предоставляет возможность записаться на консультации по запуску бизнеса и налогообложению.</p>
                
                <?php if (!isLoggedIn()): ?>
                <div style="margin-top: 20px;">
                    <a href="login.php" class="btn btn-success">Войти в систему</a>
                    <a href="register.php" class="btn">Зарегистрироваться</a>
                    <a href="book_consultation_guest.php" class="btn btn-info">Записаться без регистрации</a>
                </div>
                <?php else: ?>
                <div style="margin-top: 20px;">
                    <a href="dashboard.php" class="btn btn-success">Перейти в личный кабинет</a>
                </div>
                <?php endif; ?>
            </div>

            <div class="card">
                <h2 class="card-header">Наши услуги</h2>
                <ul>
                    <li><strong>Консультации по запуску бизнеса:</strong> Помощь в регистрации ИП/ООО, выборе системы налогообложения, открытии расчетного счета и других аспектах старта бизнеса</li>
                    <li><strong>Консультации по налогообложению:</strong> Разъяснение по всем видам налогов, оптимизация налоговой нагрузки, составление налоговых календарей</li>
                    <li><strong>Финансовое планирование:</strong> Разработка финансовых моделей, бюджетирование, анализ рисков</li>
                </ul>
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
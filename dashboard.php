<?php
require_once 'config.php';
require_once 'includes/auth_functions.php';
require_once 'includes/utils.php';

requireLogin();

$userRole = getUserRole();
$userId = getCurrentUserId();
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Личный кабинет - <?= htmlspecialchars(getUserName()) ?></title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <header>
        <div class="header-content">
            <h1>Личный кабинет</h1>
            <nav>
                <ul>
                    <li><a href="index.php">Главная</a></li>
                    <li><a href="dashboard.php">Мой кабинет</a></li>
                    <?php if ($userRole === 'admin'): ?>
                        <li><a href="admin/">Панель администратора</a></li>
                    <?php elseif ($userRole === 'consultant'): ?>
                        <li><a href="consultant/">Кабинет консультанта</a></li>
                    <?php endif; ?>
                    <li><a href="logout.php">Выйти (<?= htmlspecialchars(getUserName()) ?>)</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <div class="main-content">
        <div class="container">
            <div class="card">
                <h2 class="card-header">Добро пожаловать, <?= htmlspecialchars(getUserName()) ?>!</h2>
                <p>Вы вошли как: <strong><?= $userRole === 'admin' ? 'Администратор' : ($userRole === 'consultant' ? 'Консультант' : 'Клиент') ?></strong></p>
            </div>

            <?php if ($userRole === 'client'): ?>
            <!-- Client specific content -->
            <div class="card">
                <h2 class="card-header">Мои записи на консультации</h2>
                <?php
                $appointments = getMyAppointments($userId, $userRole);
                if (count($appointments) > 0):
                ?>
                <table>
                    <thead>
                        <tr>
                            <th>Дата и время</th>
                            <th>Тип консультации</th>
                            <th>Консультант</th>
                            <th>Статус</th>
                            <th>Действия</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($appointments as $appt): ?>
                        <tr>
                            <td><?= formatDate($appt['appointment_date']) ?></td>
                            <td><?= htmlspecialchars($appt['type_name']) ?></td>
                            <td><?= htmlspecialchars($appt['consultant_first_name'] . ' ' . $appt['consultant_last_name']) ?></td>
                            <td><span class="status-<?= $appt['status'] ?>"><?= $appt['status'] === 'scheduled' ? 'Запланировано' : ($appt['status'] === 'completed' ? 'Завершено' : ($appt['status'] === 'cancelled' ? 'Отменено' : 'Неявка')) ?></span></td>
                            <td>
                                <?php if ($appt['status'] === 'scheduled'): ?>
                                    <a href="cancel_appointment.php?id=<?= $appt['id'] ?>" class="btn btn-danger" onclick="return confirm('Вы уверены, что хотите отменить эту запись?')">Отменить</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php else: ?>
                <p>У вас пока нет записей на консультации.</p>
                <?php endif; ?>
            </div>

            <div class="card">
                <h2 class="card-header">Записаться на консультацию</h2>
                <p>Выберите удобное время для консультации:</p>
                <a href="book_consultation.php" class="btn btn-success">Найти доступные слоты</a>
            </div>

            <?php elseif ($userRole === 'consultant'): ?>
            <!-- Consultant specific content -->
            <div class="card">
                <h2 class="card-header">Мои предстоящие консультации</h2>
                <?php
                $appointments = getMyAppointments($userId, $userRole);
                if (count($appointments) > 0):
                ?>
                <table>
                    <thead>
                        <tr>
                            <th>Дата и время</th>
                            <th>Тип консультации</th>
                            <th>Клиент</th>
                            <th>Статус</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($appointments as $appt): ?>
                        <tr>
                            <td><?= formatDate($appt['appointment_date']) ?></td>
                            <td><?= htmlspecialchars($appt['type_name']) ?></td>
                            <td><?= htmlspecialchars($appt['client_first_name'] . ' ' . $appt['client_last_name']) ?></td>
                            <td><span class="status-<?= $appt['status'] ?>"><?= $appt['status'] === 'scheduled' ? 'Запланировано' : ($appt['status'] === 'completed' ? 'Завершено' : ($appt['status'] === 'cancelled' ? 'Отменено' : 'Неявка')) ?></span></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php else: ?>
                <p>У вас пока нет запланированных консультаций.</p>
                <?php endif; ?>
            </div>

            <div class="card">
                <h2 class="card-header">Добавить свободный слот</h2>
                <p>Создайте новый временной слот для записи клиентов:</p>
                <a href="consultant/add_slot.php" class="btn btn-success">Добавить слот</a>
            </div>

            <?php elseif ($userRole === 'admin'): ?>
            <!-- Admin specific content -->
            <div class="dashboard-grid">
                <div class="dashboard-card">
                    <h3>Всего пользователей</h3>
                    <?php
                    $stmt = $pdo->query("SELECT COUNT(*) as count FROM users");
                    $usersCount = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
                    ?>
                    <p><?= $usersCount ?></p>
                </div>
                
                <div class="dashboard-card">
                    <h3>Всего консультаций</h3>
                    <?php
                    $stmt = $pdo->query("SELECT COUNT(*) as count FROM appointments");
                    $appointmentsCount = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
                    ?>
                    <p><?= $appointmentsCount ?></p>
                </div>
                
                <div class="dashboard-card">
                    <h3>Предстоящие консультации</h3>
                    <?php
                    $stmt = $pdo->query("SELECT COUNT(*) as count FROM appointments WHERE appointment_date >= NOW() AND status = 'scheduled'");
                    $upcomingCount = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
                    ?>
                    <p><?= $upcomingCount ?></p>
                </div>
            </div>

            <div class="card">
                <h2 class="card-header">Последние записи</h2>
                <?php
                $stmt = $pdo->query("
                    SELECT a.*, ct.name as type_name, 
                           u_client.first_name as client_first_name, u_client.last_name as client_last_name,
                           u_consultant.first_name as consultant_first_name, u_consultant.last_name as consultant_last_name
                    FROM appointments a
                    JOIN consultation_types ct ON a.consultation_type_id = ct.id
                    JOIN users u_client ON a.client_id = u_client.id
                    JOIN users u_consultant ON a.consultant_id = u_consultant.id
                    ORDER BY a.created_at DESC
                    LIMIT 5
                ");
                $recentAppointments = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                if (count($recentAppointments) > 0):
                ?>
                <table>
                    <thead>
                        <tr>
                            <th>Дата</th>
                            <th>Клиент</th>
                            <th>Консультант</th>
                            <th>Тип</th>
                            <th>Статус</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentAppointments as $appt): ?>
                        <tr>
                            <td><?= formatDate($appt['appointment_date']) ?></td>
                            <td><?= htmlspecialchars($appt['client_first_name'] . ' ' . $appt['client_last_name']) ?></td>
                            <td><?= htmlspecialchars($appt['consultant_first_name'] . ' ' . $appt['consultant_last_name']) ?></td>
                            <td><?= htmlspecialchars($appt['type_name']) ?></td>
                            <td><span class="status-<?= $appt['status'] ?>"><?= $appt['status'] === 'scheduled' ? 'Запланировано' : ($appt['status'] === 'completed' ? 'Завершено' : ($appt['status'] === 'cancelled' ? 'Отменено' : 'Неявка')) ?></span></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php else: ?>
                <p>Пока нет записей на консультации.</p>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <footer>
        <div class="container">
            <p>&copy; 2026 Система бронирования консультаций. Все права защищены.</p>
        </div>
    </footer>
</body>
</html>
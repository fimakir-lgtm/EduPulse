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

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action']) && $_POST['action'] == 'update_status') {
        $appointmentId = (int)$_POST['appointment_id'];
        $newStatus = $_POST['status'];
        
        // Verify this appointment belongs to this consultant
        $verifyStmt = $pdo->prepare("SELECT id FROM appointments WHERE id = :id AND consultant_id = :consultant_id");
        $verifyStmt->bindParam(':id', $appointmentId);
        $verifyStmt->bindParam(':consultant_id', $userId);
        $verifyStmt->execute();
        
        if ($verifyStmt->rowCount() == 0) {
            $error = 'У вас нет прав для изменения этой записи';
        } else {
            try {
                $stmt = $pdo->prepare("UPDATE appointments SET status = :status WHERE id = :id");
                $stmt->bindParam(':status', $newStatus);
                $stmt->bindParam(':id', $appointmentId);
                
                if ($stmt->execute()) {
                    $success = 'Статус записи успешно обновлен';
                } else {
                    $error = 'Ошибка при обновлении статуса записи';
                }
            } catch (PDOException $e) {
                $error = 'Ошибка базы данных: ' . $e->getMessage();
            }
        }
    }
}

// Get consultant's appointments
$stmt = $pdo->prepare("
    SELECT a.*, ct.name as type_name, 
           u_client.first_name as client_first_name, u_client.last_name as client_last_name,
           u_client.phone as client_phone, u_client.email as client_email,
           ts.start_time as slot_start_time
    FROM appointments a
    JOIN consultation_types ct ON a.consultation_type_id = ct.id
    JOIN users u_client ON a.client_id = u_client.id
    JOIN time_slots ts ON a.slot_id = ts.id
    WHERE a.consultant_id = :consultant_id
    ORDER BY a.appointment_date DESC
");
$stmt->bindParam(':consultant_id', $userId);
$stmt->execute();
$appointments = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Мои консультации</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <header>
        <div class="header-content">
            <h1>Мои консультации</h1>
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
                <h2 class="card-header">Мои записи на консультации</h2>
                
                <?php if ($error): ?>
                    <div style="color: red; margin-bottom: 15px;"><?= htmlspecialchars($error) ?></div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div style="color: green; margin-bottom: 15px;"><?= htmlspecialchars($success) ?></div>
                <?php endif; ?>
                
                <?php if (count($appointments) > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Клиент</th>
                            <th>Тип консультации</th>
                            <th>Дата и время</th>
                            <th>Статус</th>
                            <th>Контактная информация клиента</th>
                            <th>Действия</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($appointments as $appointment): ?>
                        <tr>
                            <td><?= $appointment['id'] ?></td>
                            <td>
                                <?= htmlspecialchars($appointment['client_first_name'] . ' ' . $appointment['client_last_name']) ?>
                            </td>
                            <td><?= htmlspecialchars($appointment['type_name']) ?></td>
                            <td><?= formatDate($appointment['appointment_date']) ?></td>
                            <td>
                                <span class="status-<?= $appointment['status'] ?>">
                                    <?= $appointment['status'] === 'scheduled' ? 'Запланировано' : ($appointment['status'] === 'completed' ? 'Завершено' : ($appointment['status'] === 'cancelled' ? 'Отменено' : 'Неявка')) ?>
                                </span>
                            </td>
                            <td>
                                <?= htmlspecialchars($appointment['client_phone']) ?><br>
                                <?= htmlspecialchars($appointment['client_email']) ?>
                            </td>
                            <td>
                                <form method="post" style="display: inline;">
                                    <input type="hidden" name="action" value="update_status">
                                    <input type="hidden" name="appointment_id" value="<?= $appointment['id'] ?>">
                                    <select name="status" onchange="this.form.submit()">
                                        <option value="scheduled" <?= $appointment['status'] === 'scheduled' ? 'selected' : '' ?>>Запланировано</option>
                                        <option value="completed" <?= $appointment['status'] === 'completed' ? 'selected' : '' ?>>Завершено</option>
                                        <option value="cancelled" <?= $appointment['status'] === 'cancelled' ? 'selected' : '' ?>>Отменено</option>
                                        <option value="no_show" <?= $appointment['status'] === 'no_show' ? 'selected' : '' ?>>Неявка</option>
                                    </select>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php else: ?>
                <p>У вас пока нет записей на консультации.</p>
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
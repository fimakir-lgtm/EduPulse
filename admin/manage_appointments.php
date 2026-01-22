<?php
require_once '../config.php';
require_once '../includes/auth_functions.php';
require_once '../includes/utils.php';

requireLogin();
requireRole('admin');

$pdo = getConnection();
$error = '';
$success = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] == 'update_status') {
            $appointmentId = (int)$_POST['appointment_id'];
            $newStatus = $_POST['status'];
            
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
        } elseif ($_POST['action'] == 'delete_appointment') {
            $appointmentId = (int)$_POST['appointment_id'];
            
            try {
                // Start transaction
                $pdo->beginTransaction();
                
                // Get appointment to free up the slot
                $stmt = $pdo->prepare("
                    SELECT a.*, ts.id as slot_id
                    FROM appointments a
                    JOIN time_slots ts ON a.slot_id = ts.id
                    WHERE a.id = :id
                ");
                $stmt->bindParam(':id', $appointmentId);
                $stmt->execute();
                $appointment = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($appointment) {
                    // Update appointment status to cancelled
                    $updateApptStmt = $pdo->prepare("UPDATE appointments SET status = 'cancelled' WHERE id = :id");
                    $updateApptStmt->bindParam(':id', $appointmentId);
                    $updateApptStmt->execute();
                    
                    // Free up the slot
                    $updateSlotStmt = $pdo->prepare("UPDATE time_slots SET is_booked = 0, booked_by_client_id = NULL WHERE id = :slot_id");
                    $updateSlotStmt->bindParam(':slot_id', $appointment['slot_id']);
                    $updateSlotStmt->execute();
                    
                    $pdo->commit();
                    $success = 'Запись успешно отменена';
                } else {
                    $pdo->rollback();
                    $error = 'Запись не найдена';
                }
            } catch (Exception $e) {
                $pdo->rollback();
                $error = 'Ошибка базы данных: ' . $e->getMessage();
            }
        }
    }
}

// Get all appointments with related info
$stmt = $pdo->query("
    SELECT a.*, ct.name as type_name, 
           u_client.username as client_username, u_client.first_name as client_first_name, u_client.last_name as client_last_name,
           u_consultant.username as consultant_username, u_consultant.first_name as consultant_first_name, u_consultant.last_name as consultant_last_name,
           ts.start_time as slot_start_time
    FROM appointments a
    JOIN consultation_types ct ON a.consultation_type_id = ct.id
    JOIN users u_client ON a.client_id = u_client.id
    JOIN users u_consultant ON a.consultant_id = u_consultant.id
    JOIN time_slots ts ON a.slot_id = ts.id
    ORDER BY a.appointment_date DESC
");
$appointments = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Управление записями на консультации</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <header>
        <div class="header-content">
            <h1>Управление записями на консультации</h1>
            <nav>
                <ul>
                    <li><a href="../index.php">Главная</a></li>
                    <li><a href="index.php">Панель администратора</a></li>
                    <li><a href="../logout.php">Выйти (<?= htmlspecialchars(getUserName()) ?>)</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <div class="main-content">
        <div class="container">
            <div class="card">
                <h2 class="card-header">Все записи на консультации</h2>
                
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
                            <th>Консультант</th>
                            <th>Тип консультации</th>
                            <th>Дата и время</th>
                            <th>Статус</th>
                            <th>Дата создания</th>
                            <th>Действия</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($appointments as $appointment): ?>
                        <tr>
                            <td><?= $appointment['id'] ?></td>
                            <td>
                                <?= htmlspecialchars($appointment['client_first_name'] . ' ' . $appointment['client_last_name']) ?>
                                <?php if ($appointment['client_username']): ?>
                                    (<?= htmlspecialchars($appointment['client_username']) ?>)
                                <?php endif; ?>
                            </td>
                            <td>
                                <?= htmlspecialchars($appointment['consultant_first_name'] . ' ' . $appointment['consultant_last_name']) ?>
                                <?php if ($appointment['consultant_username']): ?>
                                    (<?= htmlspecialchars($appointment['consultant_username']) ?>)
                                <?php endif; ?>
                            </td>
                            <td><?= htmlspecialchars($appointment['type_name']) ?></td>
                            <td><?= formatDate($appointment['appointment_date']) ?></td>
                            <td>
                                <span class="status-<?= $appointment['status'] ?>">
                                    <?= $appointment['status'] === 'scheduled' ? 'Запланировано' : ($appointment['status'] === 'completed' ? 'Завершено' : ($appointment['status'] === 'cancelled' ? 'Отменено' : 'Неявка')) ?>
                                </span>
                            </td>
                            <td><?= formatDate($appointment['created_at']) ?></td>
                            <td>
                                <div style="display: flex; flex-direction: column; gap: 5px;">
                                    <!-- Status update form -->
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
                                    
                                    <!-- Cancel appointment button -->
                                    <form method="post" style="display: inline;" onsubmit="return confirm('Вы уверены, что хотите отменить эту запись?')">
                                        <input type="hidden" name="action" value="delete_appointment">
                                        <input type="hidden" name="appointment_id" value="<?= $appointment['id'] ?>">
                                        <button type="submit" class="btn btn-danger" style="font-size: 12px; padding: 4px 8px;">Отменить</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php else: ?>
                <p>Пока нет записей на консультации.</p>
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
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
    if (isset($_POST['action']) && $_POST['action'] == 'delete_slot') {
        $slotId = (int)$_POST['slot_id'];
        
        try {
            // Verify this slot belongs to this consultant
            $verifyStmt = $pdo->prepare("SELECT id FROM time_slots WHERE id = :id AND consultant_id = :consultant_id");
            $verifyStmt->bindParam(':id', $slotId);
            $verifyStmt->bindParam(':consultant_id', $userId);
            $verifyStmt->execute();
            
            if ($verifyStmt->rowCount() == 0) {
                $error = 'У вас нет прав для удаления этого слота';
            } else {
                // Check if slot is already booked
                $checkStmt = $pdo->prepare("SELECT is_booked FROM time_slots WHERE id = :id");
                $checkStmt->bindParam(':id', $slotId);
                $checkStmt->execute();
                $slot = $checkStmt->fetch(PDO::FETCH_ASSOC);
                
                if ($slot && $slot['is_booked'] == 1) {
                    $error = 'Нельзя удалить уже забронированный слот';
                } else {
                    // Delete the slot
                    $stmt = $pdo->prepare("DELETE FROM time_slots WHERE id = :id");
                    $stmt->bindParam(':id', $slotId);
                    
                    if ($stmt->execute()) {
                        $success = 'Слот успешно удален';
                    } else {
                        $error = 'Ошибка при удалении слота';
                    }
                }
            }
        } catch (PDOException $e) {
            $error = 'Ошибка базы данных: ' . $e->getMessage();
        }
    }
}

// Get consultant's slots
$stmt = $pdo->prepare("
    SELECT ts.*, ct.name as type_name
    FROM time_slots ts
    JOIN consultation_types ct ON ts.consultation_type_id = ct.id
    WHERE ts.consultant_id = :consultant_id
    ORDER BY ts.start_time DESC
");
$stmt->bindParam(':consultant_id', $userId);
$stmt->execute();
$slots = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Мои свободные слоты</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <header>
        <div class="header-content">
            <h1>Мои свободные слоты</h1>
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
                <h2 class="card-header">Мои временные слоты</h2>
                
                <?php if ($error): ?>
                    <div style="color: red; margin-bottom: 15px;"><?= htmlspecialchars($error) ?></div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div style="color: green; margin-bottom: 15px;"><?= htmlspecialchars($success) ?></div>
                <?php endif; ?>
                
                <a href="add_slot.php" class="btn btn-success" style="margin-bottom: 20px;">Добавить новый слот</a>
                
                <?php if (count($slots) > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Тип консультации</th>
                            <th>Время начала</th>
                            <th>Время окончания</th>
                            <th>Статус</th>
                            <th>Забронирован клиентом</th>
                            <th>Действия</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($slots as $slot): ?>
                        <tr>
                            <td><?= $slot['id'] ?></td>
                            <td><?= htmlspecialchars($slot['type_name']) ?></td>
                            <td><?= formatDate($slot['start_time']) ?></td>
                            <td><?= formatDate($slot['end_time']) ?></td>
                            <td>
                                <?php if ($slot['is_booked']): ?>
                                    <span style="color: #e74c3c; font-weight: bold;">Забронирован</span>
                                <?php else: ?>
                                    <span style="color: #27ae60; font-weight: bold;">Свободен</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($slot['booked_by_client_id']): ?>
                                    <?php
                                    $clientStmt = $pdo->prepare("SELECT first_name, last_name FROM users WHERE id = :id");
                                    $clientStmt->bindParam(':id', $slot['booked_by_client_id']);
                                    $clientStmt->execute();
                                    $client = $clientStmt->fetch(PDO::FETCH_ASSOC);
                                    if ($client) {
                                        echo htmlspecialchars($client['first_name'] . ' ' . $client['last_name']);
                                    } else {
                                        echo 'Клиент удален';
                                    }
                                    ?>
                                <?php else: ?>
                                    -
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if (!$slot['is_booked']): ?>
                                    <form method="post" style="display: inline;" onsubmit="return confirm('Вы уверены, что хотите удалить этот слот?')">
                                        <input type="hidden" name="action" value="delete_slot">
                                        <input type="hidden" name="slot_id" value="<?= $slot['id'] ?>">
                                        <button type="submit" class="btn btn-danger">Удалить</button>
                                    </form>
                                <?php else: ?>
                                    <span style="color: #999;">Недоступно</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php else: ?>
                <p>У вас пока нет созданных временных слотов.</p>
                <a href="add_slot.php" class="btn btn-success">Создать первый слот</a>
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
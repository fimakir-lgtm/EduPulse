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
        if ($_POST['action'] == 'add_type') {
            $name = trim($_POST['name']);
            $description = trim($_POST['description']);
            $duration = (int)$_POST['duration'];
            $price = floatval($_POST['price']);
            
            if (empty($name)) {
                $error = 'Пожалуйста, укажите название типа консультации';
            } else {
                try {
                    // Insert new consultation type
                    $stmt = $pdo->prepare("
                        INSERT INTO consultation_types (name, description, duration_minutes, price)
                        VALUES (:name, :description, :duration, :price)
                    ");
                    $stmt->bindParam(':name', $name);
                    $stmt->bindParam(':description', $description);
                    $stmt->bindParam(':duration', $duration);
                    $stmt->bindParam(':price', $price);
                    
                    if ($stmt->execute()) {
                        $success = 'Тип консультации успешно добавлен';
                    } else {
                        $error = 'Ошибка при добавлении типа консультации';
                    }
                } catch (PDOException $e) {
                    $error = 'Ошибка базы данных: ' . $e->getMessage();
                }
            }
        } elseif ($_POST['action'] == 'update_type') {
            $typeId = (int)$_POST['type_id'];
            $name = trim($_POST['name']);
            $description = trim($_POST['description']);
            $duration = (int)$_POST['duration'];
            $price = floatval($_POST['price']);
            
            if (empty($name)) {
                $error = 'Пожалуйста, укажите название типа консультации';
            } else {
                try {
                    // Update consultation type
                    $stmt = $pdo->prepare("
                        UPDATE consultation_types 
                        SET name = :name, description = :description, duration_minutes = :duration, price = :price
                        WHERE id = :id
                    ");
                    $stmt->bindParam(':name', $name);
                    $stmt->bindParam(':description', $description);
                    $stmt->bindParam(':duration', $duration);
                    $stmt->bindParam(':price', $price);
                    $stmt->bindParam(':id', $typeId);
                    
                    if ($stmt->execute()) {
                        $success = 'Тип консультации успешно обновлен';
                    } else {
                        $error = 'Ошибка при обновлении типа консультации';
                    }
                } catch (PDOException $e) {
                    $error = 'Ошибка базы данных: ' . $e->getMessage();
                }
            }
        } elseif ($_POST['action'] == 'delete_type') {
            $typeId = (int)$_POST['type_id'];
            
            try {
                // Delete consultation type
                $stmt = $pdo->prepare("DELETE FROM consultation_types WHERE id = :id");
                $stmt->bindParam(':id', $typeId);
                
                if ($stmt->execute()) {
                    $success = 'Тип консультации успешно удален';
                } else {
                    $error = 'Ошибка при удалении типа консультации';
                }
            } catch (PDOException $e) {
                $error = 'Ошибка базы данных: ' . $e->getMessage();
            }
        }
    }
}

// Get all consultation types
$stmt = $pdo->query("SELECT * FROM consultation_types ORDER BY name");
$types = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Управление типами консультаций</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <header>
        <div class="header-content">
            <h1>Управление типами консультаций</h1>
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
                <h2 class="card-header">Добавить новый тип консультации</h2>
                
                <?php if ($error): ?>
                    <div style="color: red; margin-bottom: 15px;"><?= htmlspecialchars($error) ?></div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div style="color: green; margin-bottom: 15px;"><?= htmlspecialchars($success) ?></div>
                <?php endif; ?>
                
                <form method="post">
                    <input type="hidden" name="action" value="add_type">
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 15px;">
                        <div class="form-group">
                            <label for="name">Название*:</label>
                            <input type="text" id="name" name="name" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="duration">Длительность (минуты):</label>
                            <input type="number" id="duration" name="duration" value="60" min="1">
                        </div>
                        
                        <div class="form-group">
                            <label for="price">Цена (руб.):</label>
                            <input type="number" id="price" name="price" step="0.01" value="0.00" min="0">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="description">Описание:</label>
                        <textarea id="description" name="description" rows="3"></textarea>
                    </div>
                    
                    <button type="submit" class="btn btn-success">Добавить тип</button>
                </form>
            </div>

            <div class="card">
                <h2 class="card-header">Список типов консультаций</h2>
                
                <?php if (count($types) > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Название</th>
                            <th>Описание</th>
                            <th>Длительность (мин)</th>
                            <th>Цена (руб.)</th>
                            <th>Действия</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($types as $type): ?>
                        <tr>
                            <td><?= $type['id'] ?></td>
                            <td><?= htmlspecialchars($type['name']) ?></td>
                            <td><?= htmlspecialchars($type['description']) ?></td>
                            <td><?= $type['duration_minutes'] ?></td>
                            <td><?= number_format($type['price'], 2, '.', ' ') ?> руб.</td>
                            <td>
                                <button onclick="showEditForm(<?= $type['id'] ?>)" class="btn">Редактировать</button>
                                
                                <form method="post" style="display: inline;" onsubmit="return confirm('Вы уверены, что хотите удалить этот тип консультации?')">
                                    <input type="hidden" name="action" value="delete_type">
                                    <input type="hidden" name="type_id" value="<?= $type['id'] ?>">
                                    <button type="submit" class="btn btn-danger">Удалить</button>
                                </form>
                            </td>
                        </tr>
                        
                        <!-- Edit form (initially hidden) -->
                        <tr id="edit_form_<?= $type['id'] ?>" style="display: none; background-color: #f9f9f9;">
                            <td colspan="6">
                                <form method="post" style="padding: 15px; border: 1px solid #ddd; border-radius: 4px;">
                                    <input type="hidden" name="action" value="update_type">
                                    <input type="hidden" name="type_id" value="<?= $type['id'] ?>">
                                    
                                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px;">
                                        <div class="form-group">
                                            <label for="edit_name_<?= $type['id'] ?>">Название*:</label>
                                            <input type="text" id="edit_name_<?= $type['id'] ?>" name="name" value="<?= htmlspecialchars($type['name']) ?>" required>
                                        </div>
                                        
                                        <div class="form-group">
                                            <label for="edit_duration_<?= $type['id'] ?>">Длительность (минуты):</label>
                                            <input type="number" id="edit_duration_<?= $type['id'] ?>" name="duration" value="<?= $type['duration_minutes'] ?>" min="1">
                                        </div>
                                        
                                        <div class="form-group">
                                            <label for="edit_price_<?= $type['id'] ?>">Цена (руб.):</label>
                                            <input type="number" id="edit_price_<?= $type['id'] ?>" name="price" step="0.01" value="<?= $type['price'] ?>" min="0">
                                        </div>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label for="edit_description_<?= $type['id'] ?>">Описание:</label>
                                        <textarea id="edit_description_<?= $type['id'] ?>" name="description" rows="3"><?= htmlspecialchars($type['description']) ?></textarea>
                                    </div>
                                    
                                    <button type="submit" class="btn btn-success">Сохранить изменения</button>
                                    <button type="button" class="btn" onclick="hideEditForm(<?= $type['id'] ?>)">Отмена</button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php else: ?>
                <p>Пока не создано ни одного типа консультации.</p>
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
        function showEditForm(typeId) {
            // Hide all edit forms first
            const editForms = document.querySelectorAll('[id^="edit_form_"]');
            editForms.forEach(form => form.style.display = 'none');
            
            // Show the specific edit form
            document.getElementById('edit_form_' + typeId).style.display = 'table-row';
        }
        
        function hideEditForm(typeId) {
            document.getElementById('edit_form_' + typeId).style.display = 'none';
        }
    </script>
</body>
</html>
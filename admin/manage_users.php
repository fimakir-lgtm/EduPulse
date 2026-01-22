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
        if ($_POST['action'] == 'add_user') {
            $username = trim($_POST['username']);
            $email = trim($_POST['email']);
            $password = $_POST['password'];
            $role = $_POST['role'];
            $first_name = trim($_POST['first_name']);
            $last_name = trim($_POST['last_name']);
            $phone = trim($_POST['phone']);
            
            if (empty($username) || empty($email) || empty($password) || empty($role)) {
                $error = 'Пожалуйста, заполните все обязательные поля';
            } else {
                try {
                    // Check if username or email already exists
                    $stmt = $pdo->prepare("SELECT id FROM users WHERE username = :username OR email = :email");
                    $stmt->bindParam(':username', $username);
                    $stmt->bindParam(':email', $email);
                    $stmt->execute();
                    
                    if ($stmt->rowCount() > 0) {
                        $error = 'Имя пользователя или email уже используется';
                    } else {
                        // Hash the password
                        $hashed_password = generatePasswordHash($password);
                        
                        // Insert new user
                        $stmt = $pdo->prepare("
                            INSERT INTO users (username, email, password, role, first_name, last_name, phone)
                            VALUES (:username, :email, :password, :role, :first_name, :last_name, :phone)
                        ");
                        $stmt->bindParam(':username', $username);
                        $stmt->bindParam(':email', $email);
                        $stmt->bindParam(':password', $hashed_password);
                        $stmt->bindParam(':role', $role);
                        $stmt->bindParam(':first_name', $first_name);
                        $stmt->bindParam(':last_name', $last_name);
                        $stmt->bindParam(':phone', $phone);
                        
                        if ($stmt->execute()) {
                            $success = 'Пользователь успешно добавлен';
                        } else {
                            $error = 'Ошибка при добавлении пользователя';
                        }
                    }
                } catch (PDOException $e) {
                    $error = 'Ошибка базы данных: ' . $e->getMessage();
                }
            }
        } elseif ($_POST['action'] == 'delete_user') {
            $userId = (int)$_POST['user_id'];
            
            if ($userId == $_SESSION['user_id']) {
                $error = 'Вы не можете удалить собственную учетную запись';
            } else {
                try {
                    // Delete user (this will fail if there are related records due to foreign key constraints)
                    $stmt = $pdo->prepare("DELETE FROM users WHERE id = :id");
                    $stmt->bindParam(':id', $userId);
                    
                    if ($stmt->execute()) {
                        $success = 'Пользователь успешно удален';
                    } else {
                        $error = 'Ошибка при удалении пользователя';
                    }
                } catch (PDOException $e) {
                    $error = 'Ошибка базы данных: ' . $e->getMessage();
                }
            }
        }
    }
}

// Get all users
$stmt = $pdo->query("
    SELECT id, username, email, role, first_name, last_name, phone, created_at 
    FROM users 
    ORDER BY created_at DESC
");
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Управление пользователями</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <header>
        <div class="header-content">
            <h1>Управление пользователями</h1>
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
                <h2 class="card-header">Добавить нового пользователя</h2>
                
                <?php if ($error): ?>
                    <div style="color: red; margin-bottom: 15px;"><?= htmlspecialchars($error) ?></div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div style="color: green; margin-bottom: 15px;"><?= htmlspecialchars($success) ?></div>
                <?php endif; ?>
                
                <form method="post">
                    <input type="hidden" name="action" value="add_user">
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 15px;">
                        <div class="form-group">
                            <label for="username">Имя пользователя*:</label>
                            <input type="text" id="username" name="username" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="email">Email*:</label>
                            <input type="email" id="email" name="email" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="password">Пароль*:</label>
                            <input type="password" id="password" name="password" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="role">Роль*:</label>
                            <select id="role" name="role" required>
                                <option value="">Выберите роль</option>
                                <option value="client">Клиент</option>
                                <option value="consultant">Консультант</option>
                                <option value="admin">Администратор</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="first_name">Имя:</label>
                            <input type="text" id="first_name" name="first_name">
                        </div>
                        
                        <div class="form-group">
                            <label for="last_name">Фамилия:</label>
                            <input type="text" id="last_name" name="last_name">
                        </div>
                        
                        <div class="form-group">
                            <label for="phone">Телефон:</label>
                            <input type="text" id="phone" name="phone">
                        </div>
                    </div>
                    
                    <button type="submit" class="btn btn-success" style="margin-top: 15px;">Добавить пользователя</button>
                </form>
            </div>

            <div class="card">
                <h2 class="card-header">Список всех пользователей</h2>
                
                <?php if (count($users) > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Имя пользователя</th>
                            <th>Email</th>
                            <th>Роль</th>
                            <th>Имя Фамилия</th>
                            <th>Телефон</th>
                            <th>Дата регистрации</th>
                            <th>Действия</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $user): ?>
                        <tr>
                            <td><?= $user['id'] ?></td>
                            <td><?= htmlspecialchars($user['username']) ?></td>
                            <td><?= htmlspecialchars($user['email']) ?></td>
                            <td>
                                <?php 
                                switch($user['role']) {
                                    case 'admin': echo 'Администратор'; break;
                                    case 'consultant': echo 'Консультант'; break;
                                    case 'client': echo 'Клиент'; break;
                                    default: echo htmlspecialchars($user['role']);
                                }
                                ?>
                            </td>
                            <td><?= htmlspecialchars($user['first_name'] . ' ' . $user['last_name']) ?></td>
                            <td><?= htmlspecialchars($user['phone']) ?></td>
                            <td><?= formatDate($user['created_at']) ?></td>
                            <td>
                                <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                <form method="post" style="display: inline;" onsubmit="return confirm('Вы уверены, что хотите удалить этого пользователя?')">
                                    <input type="hidden" name="action" value="delete_user">
                                    <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                                    <button type="submit" class="btn btn-danger">Удалить</button>
                                </form>
                                <?php else: ?>
                                <span style="color: #999;">-</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php else: ?>
                <p>Пока нет зарегистрированных пользователей.</p>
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
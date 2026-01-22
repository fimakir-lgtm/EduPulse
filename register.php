<?php
require_once 'config.php';
require_once 'includes/auth_functions.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $phone = trim($_POST['phone']);
    $role = $_POST['role'];
    
    // Validation
    if (empty($username) || empty($email) || empty($password) || empty($first_name) || empty($last_name) || empty($phone) || empty($role)) {
        $error = 'Пожалуйста, заполните все обязательные поля';
    } elseif ($password !== $confirm_password) {
        $error = 'Пароли не совпадают';
    } elseif (strlen($password) < 6) {
        $error = 'Пароль должен содержать не менее 6 символов';
    } else {
        try {
            $pdo = getConnection();
            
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
                    $success = 'Регистрация прошла успешно! Теперь вы можете войти в систему.';
                } else {
                    $error = 'Ошибка при регистрации. Попробуйте снова.';
                }
            }
        } catch (PDOException $e) {
            $error = 'Ошибка базы данных: ' . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Регистрация</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <header>
        <div class="header-content">
            <h1>Система бронирования консультаций</h1>
            <nav>
                <ul>
                    <li><a href="index.php">Главная</a></li>
                    <li><a href="login.php">Вход</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <div class="main-content">
        <div class="container">
            <div class="card" style="max-width: 600px; margin: 0 auto;">
                <h2 class="card-header">Регистрация нового пользователя</h2>
                
                <?php if ($error): ?>
                    <div style="color: red; margin-bottom: 15px;"><?= htmlspecialchars($error) ?></div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div style="color: green; margin-bottom: 15px;"><?= htmlspecialchars($success) ?></div>
                <?php endif; ?>
                
                <form method="post">
                    <div class="form-group">
                        <label for="username">Имя пользователя*:</label>
                        <input type="text" id="username" name="username" required value="<?= isset($_POST['username']) ? htmlspecialchars($_POST['username']) : '' ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="email">Email*:</label>
                        <input type="email" id="email" name="email" required value="<?= isset($_POST['email']) ? htmlspecialchars($_POST['email']) : '' ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="password">Пароль* (не менее 6 символов):</label>
                        <input type="password" id="password" name="password" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="confirm_password">Подтверждение пароля*:</label>
                        <input type="password" id="confirm_password" name="confirm_password" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="first_name">Имя*:</label>
                        <input type="text" id="first_name" name="first_name" required value="<?= isset($_POST['first_name']) ? htmlspecialchars($_POST['first_name']) : '' ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="last_name">Фамилия*:</label>
                        <input type="text" id="last_name" name="last_name" required value="<?= isset($_POST['last_name']) ? htmlspecialchars($_POST['last_name']) : '' ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="phone">Телефон*:</label>
                        <input type="text" id="phone" name="phone" required value="<?= isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : '' ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="role">Роль*:</label>
                        <select id="role" name="role" required>
                            <option value="">Выберите роль</option>
                            <option value="client" <?= (isset($_POST['role']) && $_POST['role'] === 'client') ? 'selected' : '' ?>>Клиент</option>
                            <option value="consultant" <?= (isset($_POST['role']) && $_POST['role'] === 'consultant') ? 'selected' : '' ?>>Консультант</option>
                        </select>
                    </div>
                    
                    <button type="submit" class="btn btn-success">Зарегистрироваться</button>
                </form>
                
                <div style="margin-top: 15px;">
                    <p>Уже есть аккаунт? <a href="login.php">Войдите здесь</a></p>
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
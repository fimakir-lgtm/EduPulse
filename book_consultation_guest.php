<?php
session_start();
require_once 'config.php';
require_once 'includes/auth_functions.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $consultant_id = $_POST['consultant_id'];
    $slot_id = $_POST['slot_id'];
    $consultation_type_id = $_POST['consultation_type_id'];
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    
    // Проверяем, существует ли уже пользователь с таким email
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $existing_user = $stmt->fetch();
    
    if ($existing_user) {
        $_SESSION['error'] = 'Пользователь с таким email уже существует. Пожалуйста, войдите в систему.';
        header('Location: login.php');
        exit;
    }
    
    // Начинаем транзакцию
    try {
        $pdo->beginTransaction();
        
        // Создаем нового пользователя
        $password = bin2hex(random_bytes(8)); // Генерируем временный пароль
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        $stmt = $pdo->prepare("INSERT INTO users (first_name, email, phone, password, role) VALUES (?, ?, ?, ?, 'client')");
        $stmt->execute([$name, $email, $phone, $hashed_password]);
        $user_id = $pdo->lastInsertId();
        
        // Получаем время слота для назначения
        $stmt = $pdo->prepare("SELECT start_time FROM time_slots WHERE id = ?");
        $stmt->execute([$slot_id]);
        $slot_info = $stmt->fetch();
        $appointment_date = $slot_info['start_time'];
        
        // Создаем запись на консультацию
        $stmt = $pdo->prepare("INSERT INTO appointments (client_id, consultant_id, consultation_type_id, slot_id, appointment_date, status) VALUES (?, ?, ?, ?, ?, 'scheduled')");
        $stmt->execute([$user_id, $consultant_id, $consultation_type_id, $slot_id, $appointment_date]);
        
        // Обновляем слот, чтобы отметить его как забронированный
        $stmt = $pdo->prepare("UPDATE time_slots SET is_booked = 1, booked_by_client_id = ? WHERE id = ?");
        $stmt->execute([$user_id, $slot_id]);
        
        $pdo->commit();
        
        // Авторизуем пользователя
        $_SESSION['user_id'] = $user_id;
        $_SESSION['role'] = 'client';
        $_SESSION['success'] = 'Вы успешно записались на консультацию! Логин: ' . $email . ', временный пароль: ' . $password . '. Пожалуйста, измените пароль после входа.';
        
        header('Location: dashboard.php');
        exit;
    } catch (Exception $e) {
        $pdo->rollback();
        $_SESSION['error'] = 'Ошибка при записи на консультацию: ' . $e->getMessage();
        header('Location: book_consultation_guest.php');
        exit;
    }
} else {
    // Показываем форму для выбора слота
    $stmt = $pdo->query("
        SELECT ts.id as slot_id, ts.consultant_id, ts.consultation_type_id as consultation_type, ts.start_time, ts.end_time, u.first_name, u.last_name, ct.name as type_name
        FROM time_slots ts
        JOIN users u ON ts.consultant_id = u.id
        JOIN consultation_types ct ON ts.consultation_type_id = ct.id
        WHERE ts.is_booked = 0
        ORDER BY ts.start_time
    ");
    $available_slots = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Запись на консультацию</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="container">
        <h1>Запись на консультацию</h1>
        
        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-error"><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></div>
        <?php endif; ?>
        
        <form method="post" action="">
            <div class="form-group">
                <label for="name">Ваше имя:</label>
                <input type="text" name="name" id="name" required>
            </div>
            
            <div class="form-group">
                <label for="email">Email:</label>
                <input type="email" name="email" id="email" required>
            </div>
            
            <div class="form-group">
                <label for="phone">Телефон:</label>
                <input type="tel" name="phone" id="phone" required>
            </div>
            
            <div class="form-group">
                <label for="slot_id">Выберите свободное время:</label>
                <select name="slot_id" id="slot_id" required>
                    <option value="">Выберите время</option>
                    <?php foreach ($available_slots as $slot): ?>
                        <option value="<?php echo $slot['slot_id']; ?>" data-consultant-id="<?php echo $slot['consultant_id']; ?>" data-type-id="<?php echo $slot['consultation_type']; ?>">
                            <?php echo htmlspecialchars($slot['first_name'] . ' ' . $slot['last_name']); ?> - 
                            <?php echo htmlspecialchars($slot['type_name']); ?> - 
                            <?php echo date('d.m.Y H:i', strtotime($slot['start_time'])); ?> - 
                            <?php echo date('H:i', strtotime($slot['end_time'])); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <input type="hidden" name="consultant_id" id="consultant_id" value="">
            <input type="hidden" name="consultation_type_id" id="consultation_type_id" value="">
            
            <button type="submit" class="btn">Записаться</button>
        </form>
        
        <p><a href="index.php">На главную</a></p>
    </div>
    
    <script>
        document.getElementById('slot_id').addEventListener('change', function() {
            const selectedOption = this.options[this.selectedIndex];
            if (selectedOption.value) {
                const consultantId = selectedOption.getAttribute('data-consultant-id');
                const typeId = selectedOption.getAttribute('data-type-id');
                document.getElementById('consultant_id').value = consultantId;
                document.getElementById('consultation_type_id').value = typeId;
            } else {
                document.getElementById('consultant_id').value = '';
                document.getElementById('consultation_type_id').value = '';
            }
        });
        
        // Обновляем форму для корректной обработки
        document.querySelector('form').addEventListener('submit', function(e) {
            const slotSelect = document.getElementById('slot_id');
            if (!slotSelect.value) {
                e.preventDefault();
                alert('Пожалуйста, выберите свободное время');
            }
        });
    </script>
</body>
</html>
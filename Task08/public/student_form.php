<?php
require_once __DIR__ . '/db.php';

// Получаем список групп для выпадающего списка
$stmt = $pdo->query("SELECT id, name FROM Groups ORDER BY name");
$groups = $stmt->fetchAll(PDO::FETCH_ASSOC);

$studentId = isset($_GET['id']) ? (int)$_GET['id'] : null;
$student = [
    'group_id' => '',
    'last_name' => '',
    'first_name' => '',
    'middle_name' => '',
    'birth_date' => '',
    'gender' => 'М'
];
$isEdit = false;
$error = '';

// Если есть id — загружаем данные студента для редактирования
if ($studentId !== null) {
    $stmt = $pdo->prepare("SELECT * FROM Students WHERE id = :id");
    $stmt->execute([':id' => $studentId]);
    $found = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($found) {
        $student = $found;
        $isEdit = true;
    } else {
        die('Студент не найден.');
    }
}

// Обработка отправки формы
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $group_id = (int)$_POST['group_id'];
    $last_name = trim($_POST['last_name']);
    $first_name = trim($_POST['first_name']);
    $middle_name = trim($_POST['middle_name']);
    $birth_date = $_POST['birth_date'];
    $gender = $_POST['gender'];

    // Простейшая валидация
    if ($group_id <= 0 || $last_name === '' || $first_name === '' || $birth_date === '') {
        $error = 'Пожалуйста, заполните все обязательные поля.';
    } else {
        if ($isEdit) {
            $sql = "UPDATE Students 
                    SET group_id = :group_id, last_name = :last_name, first_name = :first_name, 
                        middle_name = :middle_name, birth_date = :birth_date, gender = :gender 
                    WHERE id = :id";
            $params = [
                ':group_id' => $group_id,
                ':last_name' => $last_name,
                ':first_name' => $first_name,
                ':middle_name' => $middle_name,
                ':birth_date' => $birth_date,
                ':gender' => $gender,
                ':id' => $studentId
            ];
        } else {
            $sql = "INSERT INTO Students (group_id, last_name, first_name, middle_name, birth_date, gender) 
                    VALUES (:group_id, :last_name, :first_name, :middle_name, :birth_date, :gender)";
            $params = [
                ':group_id' => $group_id,
                ':last_name' => $last_name,
                ':first_name' => $first_name,
                ':middle_name' => $middle_name,
                ':birth_date' => $birth_date,
                ':gender' => $gender
            ];
        }
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        header('Location: index.php');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title><?= $isEdit ? 'Редактировать студента' : 'Добавить студента' ?></title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        form { max-width: 500px; }
        label { display: block; margin-top: 10px; font-weight: bold; }
        input[type="text"], input[type="date"], select { width: 100%; padding: 6px; margin-top: 4px; box-sizing: border-box; }
        button { margin-top: 15px; padding: 8px 15px; background-color: #007bff; color: white; border: none; border-radius: 4px; cursor: pointer; }
        .error { color: red; margin-bottom: 10px; }
        .back-link { display: inline-block; margin-top: 15px; color: #007bff; text-decoration: none; }
    </style>
</head>
<body>

<h1><?= $isEdit ? 'Редактировать студента' : 'Добавить студента' ?></h1>

<?php if ($error !== ''): ?>
    <p class="error"><?= htmlspecialchars($error) ?></p>
<?php endif; ?>

<form method="POST">
    <label for="group_id">Группа:</label>
    <select name="group_id" id="group_id" required>
        <option value="">-- Выберите группу --</option>
        <?php foreach ($groups as $group): ?>
            <option value="<?= $group['id'] ?>" <?= ($student['group_id'] == $group['id']) ? 'selected' : '' ?>>
                <?= htmlspecialchars($group['name']) ?>
            </option>
        <?php endforeach; ?>
    </select>

    <label for="last_name">Фамилия:</label>
    <input type="text" name="last_name" id="last_name" value="<?= htmlspecialchars($student['last_name']) ?>" required>

    <label for="first_name">Имя:</label>
    <input type="text" name="first_name" id="first_name" value="<?= htmlspecialchars($student['first_name']) ?>" required>

    <label for="middle_name">Отчество:</label>
    <input type="text" name="middle_name" id="middle_name" value="<?= htmlspecialchars($student['middle_name'] ?? '') ?>">

    <label for="birth_date">Дата рождения:</label>
    <input type="date" name="birth_date" id="birth_date" value="<?= htmlspecialchars($student['birth_date']) ?>" required>

    <label for="gender">Пол:</label>
    <select name="gender" id="gender">
        <option value="М" <?= $student['gender'] === 'М' ? 'selected' : '' ?>>М</option>
        <option value="Ж" <?= $student['gender'] === 'Ж' ? 'selected' : '' ?>>Ж</option>
    </select>

    <button type="submit"><?= $isEdit ? 'Сохранить изменения' : 'Добавить' ?></button>
</form>

<a href="index.php" class="back-link">← Назад к списку</a>

</body>
</html>
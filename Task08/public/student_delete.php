<?php
require_once __DIR__ . '/db.php';

$studentId = isset($_GET['id']) ? (int)$_GET['id'] : null;

if ($studentId === null) {
    header('Location: index.php');
    exit;
}

// Получаем данные студента для отображения в запросе на удаление
$stmt = $pdo->prepare("SELECT s.*, g.name AS group_name 
                       FROM Students s 
                       JOIN Groups g ON s.group_id = g.id 
                       WHERE s.id = :id");
$stmt->execute([':id' => $studentId]);
$student = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$student) {
    die('Студент не найден.');
}

// Если подтвердили удаление
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $stmt = $pdo->prepare("DELETE FROM Students WHERE id = :id");
    $stmt->execute([':id' => $studentId]);
    header('Location: index.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Удаление студента</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .warning { color: #dc3545; font-weight: bold; }
        button { padding: 8px 15px; background-color: #dc3545; color: white; border: none; border-radius: 4px; cursor: pointer; margin-right: 10px; }
        a.cancel { text-decoration: none; color: #007bff; }
    </style>
</head>
<body>

<h1>Удаление студента</h1>

<p class="warning">Вы уверены, что хотите удалить следующего студента?</p>

<p>
    <strong>Группа:</strong> <?= htmlspecialchars($student['group_name']) ?><br>
    <strong>ФИО:</strong> <?= htmlspecialchars($student['last_name']) ?> <?= htmlspecialchars($student['first_name']) ?> <?= htmlspecialchars($student['middle_name'] ?? '') ?><br>
    <strong>Дата рождения:</strong> <?= htmlspecialchars($student['birth_date']) ?>
</p>

<form method="POST">
    <button type="submit">Удалить</button>
    <a href="index.php" class="cancel">Отмена</a>
</form>

</body>
</html>
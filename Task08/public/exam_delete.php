<?php
require_once __DIR__ . '/db.php';

$gradeId = isset($_GET['id']) ? (int)$_GET['id'] : null;
$studentId = isset($_GET['student_id']) ? (int)$_GET['student_id'] : null;

if ($gradeId === null || $studentId === null) {
    header('Location: index.php');
    exit;
}

// Получаем информацию о записи экзамена для отображения
$stmt = $pdo->prepare("SELECT gr.*, d.name AS discipline_name, s.last_name, s.first_name 
                       FROM Grades gr
                       JOIN Disciplines d ON gr.discipline_id = d.id
                       JOIN Students s ON gr.student_id = s.id
                       WHERE gr.id = :id AND gr.student_id = :student_id");
$stmt->execute([':id' => $gradeId, ':student_id' => $studentId]);
$grade = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$grade) {
    die('Запись об экзамене не найдена.');
}

// Если подтвердили удаление
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $stmt = $pdo->prepare("DELETE FROM Grades WHERE id = :id AND student_id = :student_id");
    $stmt->execute([':id' => $gradeId, ':student_id' => $studentId]);
    header('Location: exams.php?student_id=' . $studentId);
    exit;
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Удаление экзамена</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .warning { color: #dc3545; font-weight: bold; }
        button { padding: 8px 15px; background-color: #dc3545; color: white; border: none; border-radius: 4px; cursor: pointer; margin-right: 10px; }
        a.cancel { text-decoration: none; color: #007bff; }
    </style>
</head>
<body>

<h1>Удаление записи об экзамене</h1>

<p class="warning">Вы уверены, что хотите удалить эту запись?</p>

<p>
    <strong>Студент:</strong> <?= htmlspecialchars($grade['last_name'] . ' ' . $grade['first_name']) ?><br>
    <strong>Дисциплина:</strong> <?= htmlspecialchars($grade['discipline_name']) ?><br>
    <strong>Дата экзамена:</strong> <?= htmlspecialchars($grade['exam_date']) ?><br>
    <strong>Оценка:</strong> <?= htmlspecialchars($grade['grade']) ?>
</p>

<form method="POST">
    <button type="submit">Удалить</button>
    <a href="exams.php?student_id=<?= $studentId ?>" class="cancel">Отмена</a>
</form>

</body>
</html>
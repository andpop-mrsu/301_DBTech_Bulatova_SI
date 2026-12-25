<?php
require_once __DIR__ . '/db.php';

$studentId = isset($_GET['student_id']) ? (int)$_GET['student_id'] : null;

if ($studentId === null) {
    header('Location: index.php');
    exit;
}

// Получаем данные студента
$stmt = $pdo->prepare("SELECT s.*, g.name AS group_name 
                       FROM Students s 
                       JOIN Groups g ON s.group_id = g.id 
                       WHERE s.id = :id");
$stmt->execute([':id' => $studentId]);
$student = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$student) {
    die('Студент не найден.');
}

// Получаем список экзаменов студента в хронологическом порядке
$stmt = $pdo->prepare("SELECT gr.id, gr.grade, gr.exam_date, d.name AS discipline_name, d.control_type
                       FROM Grades gr
                       JOIN Disciplines d ON gr.discipline_id = d.id
                       WHERE gr.student_id = :student_id
                       ORDER BY gr.exam_date ASC, gr.id ASC");
$stmt->execute([':student_id' => $studentId]);
$grades = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Результаты экзаменов</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        table { border-collapse: collapse; width: 100%; margin-top: 15px; }
        th, td { border: 1px solid #ccc; padding: 8px; text-align: left; }
        th { background-color: #f4f4f4; }
        .actions a { margin-right: 10px; text-decoration: none; color: #007bff; }
        .actions a.delete { color: #dc3545; }
        .btn-add { display: inline-block; margin-top: 15px; padding: 8px 15px; background-color: #28a745; color: white; text-decoration: none; border-radius: 4px; }
        .back-link { display: inline-block; margin-top: 15px; color: #007bff; text-decoration: none; }
    </style>
</head>
<body>

<h1>Результаты экзаменов</h1>
<p><strong>Студент:</strong> <?= htmlspecialchars($student['last_name']) ?> <?= htmlspecialchars($student['first_name']) ?> <?= htmlspecialchars($student['middle_name'] ?? '') ?> (Группа <?= htmlspecialchars($student['group_name']) ?>)</p>

<table>
    <thead>
        <tr>
            <th>Дата экзамена</th>
            <th>Дисциплина</th>
            <th>Тип аттестации</th>
            <th>Оценка</th>
            <th>Действия</th>
        </tr>
    </thead>
    <tbody>
    <?php if (empty($grades)): ?>
        <tr>
            <td colspan="5">Экзамены не найдены.</td>
        </tr>
    <?php else: ?>
        <?php foreach ($grades as $grade): ?>
            <tr>
                <td><?= htmlspecialchars($grade['exam_date']) ?></td>
                <td><?= htmlspecialchars($grade['discipline_name']) ?></td>
                <td><?= htmlspecialchars($grade['control_type']) ?></td>
                <td><?= htmlspecialchars($grade['grade']) ?></td>
                <td class="actions">
                    <a href="exam_form.php?student_id=<?= $studentId ?>&id=<?= $grade['id'] ?>">Редактировать</a>
                    <a href="exam_delete.php?student_id=<?= $studentId ?>&id=<?= $grade['id'] ?>" class="delete" onclick="return confirm('Удалить запись?');">Удалить</a>
                </td>
            </tr>
        <?php endforeach; ?>
    <?php endif; ?>
    </tbody>
</table>

<a href="exam_form.php?student_id=<?= $studentId ?>" class="btn-add">Добавить экзамен</a>
<br>
<a href="index.php" class="back-link">← Назад к списку студентов</a>

</body>
</html>
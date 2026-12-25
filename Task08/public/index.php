<?php
require_once __DIR__ . '/db.php';

// Получаем список групп для выпадающего списка
$stmt = $pdo->query("SELECT id, name FROM Groups ORDER BY name");
$groups = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Фильтр по группе (если выбран)
$filterGroupId = isset($_GET['group_id']) && $_GET['group_id'] !== '' ? (int)$_GET['group_id'] : null;

// Базовый запрос на получение студентов с названием группы
$sql = "SELECT s.id, s.last_name, s.first_name, s.middle_name, s.birth_date, s.gender, 
               g.name AS group_name, g.id AS group_id
        FROM Students s
        JOIN Groups g ON s.group_id = g.id";

$params = [];
if ($filterGroupId !== null) {
    $sql .= " WHERE g.id = :group_id";
    $params[':group_id'] = $filterGroupId;
}

// Сортировка по номеру группы и фамилии
$sql .= " ORDER BY g.name ASC, s.last_name ASC, s.first_name ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$students = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Учет успеваемости студентов</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        table { border-collapse: collapse; width: 100%; margin-top: 15px; }
        th, td { border: 1px solid #ccc; padding: 8px; text-align: left; }
        th { background-color: #f4f4f4; }
        .actions a { margin-right: 10px; text-decoration: none; color: #007bff; }
        .actions a.delete { color: #dc3545; }
        .filter-form { margin-bottom: 15px; }
        .btn-add { display: inline-block; margin-top: 15px; padding: 8px 15px; background-color: #28a745; color: white; text-decoration: none; border-radius: 4px; }
    </style>
</head>
<body>

<h1>Список студентов</h1>

<form method="GET" class="filter-form">
    <label for="group_id">Фильтр по группе:</label>
    <select name="group_id" id="group_id" onchange="this.form.submit()">
        <option value="">Все группы</option>
        <?php foreach ($groups as $group): ?>
            <option value="<?= $group['id'] ?>" <?= $filterGroupId === (int)$group['id'] ? 'selected' : '' ?>>
                <?= htmlspecialchars($group['name']) ?>
            </option>
        <?php endforeach; ?>
    </select>
    <noscript><button type="submit">Показать</button></noscript>
</form>

<table>
    <thead>
        <tr>
            <th>Группа</th>
            <th>Фамилия</th>
            <th>Имя</th>
            <th>Отчество</th>
            <th>Дата рождения</th>
            <th>Пол</th>
            <th>Действия</th>
        </tr>
    </thead>
    <tbody>
    <?php if (empty($students)): ?>
        <tr>
            <td colspan="7">Студенты не найдены.</td>
        </tr>
    <?php else: ?>
        <?php foreach ($students as $student): ?>
            <tr>
                <td><?= htmlspecialchars($student['group_name']) ?></td>
                <td><?= htmlspecialchars($student['last_name']) ?></td>
                <td><?= htmlspecialchars($student['first_name']) ?></td>
                <td><?= htmlspecialchars($student['middle_name'] ?? '') ?></td>
                <td><?= htmlspecialchars($student['birth_date']) ?></td>
                <td><?= htmlspecialchars($student['gender']) ?></td>
                <td class="actions">
                    <a href="student_form.php?id=<?= $student['id'] ?>">Редактировать</a>
                    <a href="student_delete.php?id=<?= $student['id'] ?>" class="delete" onclick="return confirm('Удалить студента?');">Удалить</a>
                    <a href="exams.php?student_id=<?= $student['id'] ?>">Результаты экзаменов</a>
                </td>
            </tr>
        <?php endforeach; ?>
    <?php endif; ?>
    </tbody>
</table>

<a href="student_form.php" class="btn-add">Добавить студента</a>

</body>
</html>
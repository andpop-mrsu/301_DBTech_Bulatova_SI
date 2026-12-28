<?php
require_once __DIR__ . '/db.php';

// Получаем список групп для первого списка
$stmt = $pdo->query("SELECT id, name FROM Groups ORDER BY name");
$groups = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Значения из GET или POST
$gradeId = isset($_GET['id']) ? (int)$_GET['id'] : null;
$isEdit = false;
$grade = [
    'student_id' => '',
    'discipline_id' => '',
    'grade' => '',
    'exam_date' => date('Y-m-d')
];

// Если редактируем — загружаем запись
if ($gradeId !== null) {
    $stmt = $pdo->prepare("SELECT * FROM Grades WHERE id = :id");
    $stmt->execute([':id' => $gradeId]);
    $found = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($found) {
        $grade = $found;
        $isEdit = true;
    } else {
        die('Запись не найдена.');
    }
}

// Определяем выбранные значения (из POST, если отправляли форму сохранения, иначе из GET или данных записи)
$selectedStudentId = $_SERVER['REQUEST_METHOD'] === 'POST'
    ? (int)$_POST['student_id']
    : (isset($_GET['student_id']) ? (int)$_GET['student_id'] : (int)$grade['student_id']);

$selectedGroupId = $_SERVER['REQUEST_METHOD'] === 'POST'
    ? (int)$_POST['group_id']
    : (isset($_GET['group_id']) ? (int)$_GET['group_id'] : null);

$selectedExamDate = $_SERVER['REQUEST_METHOD'] === 'POST'
    ? $_POST['exam_date']
    : (isset($_GET['exam_date']) ? $_GET['exam_date'] : $grade['exam_date']);

// Если группа не выбрана, но известен студент — определим группу
if ($selectedGroupId === null && $selectedStudentId > 0) {
    $stmt = $pdo->prepare("SELECT group_id FROM Students WHERE id = :id");
    $stmt->execute([':id' => $selectedStudentId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($row) {
        $selectedGroupId = (int)$row['group_id'];
    }
}

// Получаем список студентов выбранной группы
$students = [];
if ($selectedGroupId !== null) {
    $stmt = $pdo->prepare("SELECT id, last_name, first_name, middle_name FROM Students WHERE group_id = :group_id ORDER BY last_name, first_name");
    $stmt->execute([':group_id' => $selectedGroupId]);
    $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Получаем дисциплины для выбранного студента и даты
$disciplines = [];
if ($selectedStudentId > 0 && $selectedExamDate !== '') {
    $stmt = $pdo->prepare("SELECT g.direction_id, g.admission_year 
                           FROM Students s
                           JOIN Groups g ON s.group_id = g.id
                           WHERE s.id = :id");
    $stmt->execute([':id' => $selectedStudentId]);
    $studentInfo = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($studentInfo) {
        $examYear = (int)date('Y', strtotime($selectedExamDate));
        $courseNumber = $examYear - (int)$studentInfo['admission_year'] + 1;
        if ($courseNumber < 1) $courseNumber = 1;

        $stmt = $pdo->prepare("SELECT d.id, d.name 
                               FROM Disciplines d
                               JOIN Curriculum c ON d.id = c.discipline_id
                               WHERE c.direction_id = :direction_id AND c.course_number = :course_number
                               ORDER BY d.name");
        $stmt->execute([
            ':direction_id' => $studentInfo['direction_id'],
            ':course_number' => $courseNumber
        ]);
        $disciplines = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

$error = '';

// Обработка сохранения (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save'])) {
    $student_id = (int)$_POST['student_id'];
    $discipline_id = (int)$_POST['discipline_id'];
    $gradeValue = (int)$_POST['grade'];
    $exam_date = $_POST['exam_date'];

    if ($student_id <= 0 || $discipline_id <= 0 || $gradeValue < 2 || $gradeValue > 5 || $exam_date === '') {
        $error = 'Пожалуйста, заполните все поля корректно (оценка от 2 до 5).';
    } else {
        if ($isEdit) {
            $sql = "UPDATE Grades 
                    SET student_id = :student_id, discipline_id = :discipline_id, 
                        grade = :grade, exam_date = :exam_date 
                    WHERE id = :id";
            $params = [
                ':student_id' => $student_id,
                ':discipline_id' => $discipline_id,
                ':grade' => $gradeValue,
                ':exam_date' => $exam_date,
                ':id' => $gradeId
            ];
        } else {
            $sql = "INSERT INTO Grades (student_id, discipline_id, grade, exam_date) 
                    VALUES (:student_id, :discipline_id, :grade, :exam_date)";
            $params = [
                ':student_id' => $student_id,
                ':discipline_id' => $discipline_id,
                ':grade' => $gradeValue,
                ':exam_date' => $exam_date
            ];
        }
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        header('Location: exams.php?student_id=' . $student_id);
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title><?= $isEdit ? 'Редактировать экзамен' : 'Добавить экзамен' ?></title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        form { max-width: 500px; }
        label { display: block; margin-top: 10px; font-weight: bold; }
        input[type="number"], input[type="date"], select { width: 100%; padding: 6px; margin-top: 4px; box-sizing: border-box; }
        button { margin-top: 15px; padding: 8px 15px; background-color: #007bff; color: white; border: none; border-radius: 4px; cursor: pointer; }
        .error { color: red; margin-bottom: 10px; }
        .back-link { display: inline-block; margin-top: 15px; color: #007bff; text-decoration: none; }
    </style>
</head>
<body>

<h1><?= $isEdit ? 'Редактировать экзамен' : 'Добавить экзамен' ?></h1>

<?php if ($error !== ''): ?>
    <p class="error"><?= htmlspecialchars($error) ?></p>
<?php endif; ?>

<form method="POST">
    <!-- Скрытый флаг для сохранения -->
    <input type="hidden" name="save" value="1">
    <?php if ($isEdit): ?>
        <input type="hidden" name="id" value="<?= $gradeId ?>">
    <?php endif; ?>

    <label for="group_id">Группа:</label>
    <select name="group_id" id="group_id" onchange="this.form.submit()">
        <option value="">-- Выберите группу --</option>
        <?php foreach ($groups as $g): ?>
            <option value="<?= $g['id'] ?>" <?= ($selectedGroupId === (int)$g['id']) ? 'selected' : '' ?>>
                <?= htmlspecialchars($g['name']) ?>
            </option>
        <?php endforeach; ?>
    </select>

    <label for="student_id">Студент:</label>
    <select name="student_id" id="student_id" onchange="this.form.submit()">
        <option value="">-- Выберите студента --</option>
        <?php foreach ($students as $s): ?>
            <option value="<?= $s['id'] ?>" <?= ($selectedStudentId === (int)$s['id']) ? 'selected' : '' ?>>
                <?= htmlspecialchars($s['last_name'] . ' ' . $s['first_name'] . ' ' . ($s['middle_name'] ?? '')) ?>
            </option>
        <?php endforeach; ?>
    </select>

    <label for="exam_date">Дата экзамена:</label>
    <input type="date" name="exam_date" id="exam_date" value="<?= htmlspecialchars($selectedExamDate) ?>" required onchange="this.form.submit()">

    <label for="discipline_id">Дисциплина:</label>
    <select name="discipline_id" id="discipline_id" required>
        <option value="">-- Выберите дисциплину --</option>
        <?php foreach ($disciplines as $d): ?>
            <option value="<?= $d['id'] ?>" <?= ($grade['discipline_id'] == $d['id']) ? 'selected' : '' ?>>
                <?= htmlspecialchars($d['name']) ?>
            </option>
        <?php endforeach; ?>
    </select>

    <label for="grade">Оценка (2-5):</label>
    <input type="number" name="grade" id="grade" min="2" max="5" value="<?= htmlspecialchars($grade['grade']) ?>" required>

    <button type="submit"><?= $isEdit ? 'Сохранить изменения' : 'Добавить' ?></button>
</form>

<a href="exams.php?student_id=<?= $selectedStudentId ?>" class="back-link">← Назад к экзаменам студента</a>

</body>
</html>
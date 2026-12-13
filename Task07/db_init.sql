-- Включаем поддержку внешних ключей в SQLite
PRAGMA foreign_keys = ON;

-- 1. Таблица направлений подготовки
CREATE TABLE Directions (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL UNIQUE
);

-- 2. Таблица дисциплин
CREATE TABLE Disciplines (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    total_hours INTEGER NOT NULL CHECK(total_hours > 0),
    control_type TEXT NOT NULL CHECK(control_type IN ('Зачет', 'Экзамен'))
);

-- 3. Таблица связи направлений и дисциплин (Учебный план)
CREATE TABLE Curriculum (
    direction_id INTEGER NOT NULL,
    discipline_id INTEGER NOT NULL,
    course_number INTEGER NOT NULL CHECK(course_number BETWEEN 1 AND 6), 
    PRIMARY KEY (direction_id, discipline_id, course_number),
    FOREIGN KEY (direction_id) REFERENCES Directions(id) ON DELETE CASCADE,
    FOREIGN KEY (discipline_id) REFERENCES Disciplines(id) ON DELETE CASCADE
);

-- 4. Таблица групп
CREATE TABLE Groups (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    direction_id INTEGER NOT NULL,
    name TEXT NOT NULL UNIQUE,
    admission_year INTEGER NOT NULL,
    FOREIGN KEY (direction_id) REFERENCES Directions(id)
);

-- 5. Таблица студентов
CREATE TABLE Students (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    group_id INTEGER NOT NULL,
    last_name TEXT NOT NULL,
    first_name TEXT NOT NULL,
    middle_name TEXT,
    birth_date DATE NOT NULL,
    gender TEXT CHECK(gender IN ('М', 'Ж')),
    FOREIGN KEY (group_id) REFERENCES Groups(id)
);

-- 6. Таблица оценок (сессия)
CREATE TABLE Grades (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    student_id INTEGER NOT NULL,
    discipline_id INTEGER NOT NULL,
    grade INTEGER CHECK(grade BETWEEN 2 AND 5), 
    exam_date DATE NOT NULL,
    FOREIGN KEY (student_id) REFERENCES Students(id) ON DELETE CASCADE,
    FOREIGN KEY (discipline_id) REFERENCES Disciplines(id) ON DELETE CASCADE
);

-- --- ЗАПОЛНЕНИЕ ТЕСТОВЫМИ ДАННЫМИ ---

-- Направления
INSERT INTO Directions (name) VALUES 
('Прикладная математика и информатика'),
('Информатика и вычислительная техника');

-- Дисциплины
INSERT INTO Disciplines (name, total_hours, control_type) VALUES 
('Базы данных', 144, 'Экзамен'),
('Математический анализ', 216, 'Экзамен'),
('Физика', 108, 'Зачет'),
('Программирование', 180, 'Экзамен');

-- Учебный план (для ПМИ - БД на 3 курсе, Матан на 1)
INSERT INTO Curriculum (direction_id, discipline_id, course_number) VALUES 
(1, 1, 3), -- ПМИ, БД, 3 курс
(1, 2, 1), -- ПМИ, Матан, 1 курс
(2, 3, 2), -- ИВТ, Физика, 2 курс
(2, 4, 1); -- ИВТ, Программирование, 1 курс

-- Группы (Группа 301 на 2020/2021 год)
INSERT INTO Groups (direction_id, name, admission_year) VALUES 
(1, '301', 2020),
(2, '401', 2021);

-- Студенты
INSERT INTO Students (group_id, last_name, first_name, middle_name, birth_date, gender) VALUES 
(1, 'Иванов', 'Иван', 'Иванович', '2002-05-15', 'М'),
(1, 'Петрова', 'Анна', 'Сергеевна', '2002-08-20', 'Ж'),
(1, 'Сидоров', 'Алексей', 'Петрович', '2001-11-03', 'М'),
(2, 'Смирнов', 'Дмитрий', 'Олегович', '2003-01-25', 'М');

-- Оценки (Экзамен по БД для группы 301)
INSERT INTO Grades (student_id, discipline_id, grade, exam_date) VALUES 
(1, 1, 5, '2023-01-15'),
(2, 1, 4, '2023-01-16'),
(3, 1, 3, '2023-01-17'),
(1, 2, 4, '2021-01-20'); 
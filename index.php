<?php
// 1. Отримання JSON-даних з локального файлу замість зовнішнього URL
$filePath = 'data.json';

if (!file_exists($filePath)) {
    die("Помилка: файл $filePath не знайдено.");
}

$jsonString = file_get_contents($filePath);

// 2. Перетворення JSON-коду в об'єкт PHP (без другого параметра true повертається об'єкт stdClass)
$data = json_decode($jsonString);

// Перевірка на помилки при декодуванні JSON
if (json_last_error() !== JSON_ERROR_NONE) {
    die("Помилка декодування JSON: " . json_last_error_msg());
}

// 3. Об'єднання всіх записів про людей в один масив
$allPeople = [];

if (isset($data->students) && is_array($data->students)) {
    foreach ($data->students as $student) {
        $student->role = 'Студент';
        $student->extra = $student->group; // Група для студента
        $allPeople[] = $student;
    }
}

if (isset($data->teachers) && is_array($data->teachers)) {
    foreach ($data->teachers as $teacher) {
        $teacher->role = 'Викладач';
        $teacher->extra = $teacher->department; // Кафедра для викладача
        $allPeople[] = $teacher;
    }
}
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Лабораторна робота №8 — REST API та JSON</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f4f6f9;
            margin: 40px;
            color: #333;
        }
        h1 {
            color: #2c3e50;
        }
        table {
            width: 100%;
            max-width: 900px;
            border-collapse: collapse;
            background-color: #fff;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
            margin-top: 20px;
        }
        th, td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        th {
            background-color: #3498db;
            color: #fff;
            text-transform: uppercase;
            font-size: 14px;
        }
        tr:hover {
            background-color: #f1f7fd;
        }
        .badge {
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: bold;
            color: #fff;
        }
        .badge-student {
            background-color: #2ecc71;
        }
        .badge-teacher {
            background-color: #e67e22;
        }
    </style>
</head>
<body>

    <h1>Список людей (дані з JSON)</h1>

    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Ім'я та Прізвище</th>
                <th>Роль</th>
                <th>Група / Кафедра</th>
                <th>Email</th>
                <th>Місто</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!empty($allPeople)): ?>
                <?php foreach ($allPeople as $person): ?>
                    <tr>
                        <td><?= htmlspecialchars($person->id) ?></td>
                        <td><strong><?= htmlspecialchars($person->name) ?></strong></td>
                        <td>
                            <span class="badge <?= $person->role === 'Студент' ? 'badge-student' : 'badge-teacher' ?>">
                                <?= htmlspecialchars($person->role) ?>
                            </span>
                        </td>
                        <td><?= htmlspecialchars($person->extra) ?></td>
                        <td><?= htmlspecialchars($person->email) ?></td>
                        <td><?= htmlspecialchars($person->city) ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="6">Дані відсутні.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>

</body>
</html>

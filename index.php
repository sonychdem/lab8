<?php
header("Content-Type: text/html; charset=utf-8");

$baseUrl = "http://lab.vntu.org/api-server/lab8.php";
$passwords = ["p@ssw0rd", "p@ssword"];

$rawJson = false;
$usedUrl = "";

foreach ($passwords as $pass) {
    $query = http_build_query([
        "user" => "student",
        "pass" => $pass
    ]);
    $url = $baseUrl . "?" . $query;

    $context = stream_context_create([
        "http" => [
            "method"  => "GET",
            "timeout" => 10
        ]
    ]);

    $response = @file_get_contents($url, false, $context);
    if ($response !== false && trim($response) !== "") {
        $decodedTest = json_decode($response, true);
        if (json_last_error() === JSON_ERROR_NONE && !empty($decodedTest)) {
            $rawJson = $response;
            $usedUrl = $url;
            break;
        }
    }
}

$people = [];
$errorMessage = "";

if ($rawJson === false) {
    $errorMessage = "Не вдалося отримати коректний JSON з API (" . htmlspecialchars($baseUrl) . "). Перевір з'єднання з інтернетом або доступність сервера.";
} else {
    $data = json_decode($rawJson, true);

    if (json_last_error() !== JSON_ERROR_NONE) {
        $errorMessage = "Помилка декодування JSON: " . json_last_error_msg();
    } else {
        // Рекурсивно збираємо всі записи про людей в один плоский масив
        $collectPeople = function ($node) use (&$collectPeople, &$people) {
            if (!is_array($node)) {
                return;
            }

            // Перевіряємо, чи схожий елемент на запис про людину (має хоча б одне типове поле)
            $personKeys = ["name", "first_name", "last_name", "surname", "email", "phone", "age", "role", "group", "city", "ім'я", "прізвище"];
            $lowerKeys = array_map(fn($k) => mb_strtolower((string)$k, "UTF-8"), array_keys($node));
            $hasPersonField = count(array_intersect($personKeys, $lowerKeys)) > 0;

            $isListOfAssoc = array_keys($node) !== range(0, count($node) - 1);

            if ($hasPersonField && $isListOfAssoc) {
                $people[] = $node;
                return;
            }

            foreach ($node as $value) {
                if (is_array($value)) {
                    $collectPeople($value);
                }
            }
        };

        $collectPeople($data);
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
            max-width: 960px;
            margin: 36px auto;
            padding: 0 16px;
            background-color: #f6f8fa;
            color: #1f2328;
        }
        h1 {
            margin-bottom: 8px;
        }
        .meta {
            color: #57606a;
            font-size: 14px;
            margin-bottom: 20px;
        }
        .error {
            padding: 14px 18px;
            background: #ffebe9;
            border: 1px solid #ff8182;
            color: #cf222e;
            border-radius: 6px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            background: #ffffff;
            box-shadow: 0 1px 4px rgba(0,0,0,0.06);
        }
        th, td {
            border: 1px solid #d0d7de;
            padding: 10px 12px;
            text-align: left;
            vertical-align: top;
        }
        th {
            background-color: #0969da;
            color: #ffffff;
        }
        tr:nth-child(even) td {
            background-color: #f6f8fa;
        }
        details {
            margin-top: 24px;
            background: #ffffff;
            border: 1px solid #d0d7de;
            border-radius: 6px;
            padding: 12px;
        }
        pre {
            white-space: pre-wrap;
            word-break: break-word;
            font-size: 12px;
            margin: 8px 0 0;
        }
    </style>
</head>
<body>
    <h1>Дані з REST API (Лабораторна робота №8)</h1>
    <?php if ($usedUrl !== ""): ?>
        <div class="meta">Джерело: <code><?= htmlspecialchars($usedUrl, ENT_QUOTES, "UTF-8") ?></code> | Знайдено записів: <strong><?= count($people) ?></strong></div>
    <?php endif; ?>

    <?php if ($errorMessage !== ""): ?>
        <div class="error"><?= htmlspecialchars($errorMessage, ENT_QUOTES, "UTF-8") ?></div>
    <?php elseif (!empty($people)): ?>
        <?php
        $headers = [];
        foreach ($people as $person) {
            foreach (array_keys($person) as $key) {
                if (!in_array($key, $headers, true)) {
                    $headers[] = $key;
                }
            }
        }
        ?>
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <?php foreach ($headers as $col): ?>
                        <th><?= htmlspecialchars((string)$col, ENT_QUOTES, "UTF-8") ?></th>
                    <?php endforeach; ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($people as $idx => $person): ?>
                    <tr>
                        <td><?= $idx + 1 ?></td>
                        <?php foreach ($headers as $col): ?>
                            <?php
                            $val = $person[$col] ?? "";
                            if (is_array($val)) {
                                $val = json_encode($val, JSON_UNESCAPED_UNICODE);
                            }
                            ?>
                            <td><?= htmlspecialchars((string)$val, ENT_QUOTES, "UTF-8") ?></td>
                        <?php endforeach; ?>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <div class="error">JSON отримано, але окремих записів про людей не виявлено. Розгорни «Сирий JSON» нижче, щоб подивитися структуру відповіді.</div>
    <?php endif; ?>

    <?php if ($rawJson !== false): ?>
        <details>
            <summary><strong>Показати отриманий JSON</strong></summary>
            <pre><?= htmlspecialchars(json_encode(json_decode($rawJson), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), ENT_QUOTES, "UTF-8") ?></pre>
        </details>
    <?php endif; ?>
</body>
</html>

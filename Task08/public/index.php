<?php
require_once 'db.php';

$masters = $pdo->query("SELECT * FROM masters ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);
$appointments = $pdo->query("
    SELECT a.*, m.full_name AS master_name, s.name AS service_name 
    FROM appointments a
    JOIN masters m ON a.master_id = m.id
    JOIN services s ON a.service_id = s.id
    ORDER BY a.appointment_date DESC, a.start_time ASC
")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Управление СТО — Главная</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 30px; background: #f4f6f9; }
        .nav { margin-bottom: 25px; background: #fff; padding: 15px; border-radius: 6px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); }
        .nav a { display: inline-block; margin-right: 15px; padding: 10px 15px; background: #0056b3; color: #fff; text-decoration: none; border-radius: 4px; }
        .nav a:hover { background: #003d82; }
        table { width: 100%; border-collapse: collapse; background: #fff; margin-bottom: 30px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); }
        th, td { border: 1px solid #ddd; padding: 10px; text-align: left; }
        th { background: #343a40; color: #fff; }
    </style>
</head>
<body>

    <h1>Информационная система СТО</h1>

    <div class="nav">
        <a href="add_master.php">+ Добавить мастера и услуги</a>
        <a href="add_schedule.php">+ Добавить график работы мастера</a>
        <a href="appointment.php">+ Предварительная запись клиента</a>
    </div>

    <h2>Список мастеров СТО</h2>
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>ФИО мастера</th>
                <th>Телефон</th>
                <th>Дата приема</th>
                <th>Процент ЗП</th>
                <th>Статус</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($masters as $m): ?>
                <tr>
                    <td><?= htmlspecialchars($m['id']) ?></td>
                    <td><?= htmlspecialchars($m['full_name']) ?></td>
                    <td><?= htmlspecialchars($m['phone']) ?></td>
                    <td><?= htmlspecialchars($m['hire_date']) ?></td>
                    <td><?= htmlspecialchars($m['salary_percent']) ?>%</td>
                    <td><?= $m['dismissal_date'] ? 'Уволен (' . htmlspecialchars($m['dismissal_date']) . ')' : 'Работает' ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <h2>Предварительные записи клиентов</h2>
    <table>
        <thead>
            <tr>
                <th>Дата</th>
                <th>Время</th>
                <th>Клиент</th>
                <th>Автомобиль</th>
                <th>Услуга</th>
                <th>Мастер</th>
                <th>Статус</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($appointments as $app): ?>
                <tr>
                    <td><?= htmlspecialchars($app['appointment_date']) ?></td>
                    <td><?= htmlspecialchars($app['start_time']) ?></td>
                    <td><?= htmlspecialchars($app['client_name']) ?> (<?= htmlspecialchars($app['client_phone']) ?>)</td>
                    <td><?= htmlspecialchars($app['car_model']) ?></td>
                    <td><?= htmlspecialchars($app['service_name']) ?></td>
                    <td><?= htmlspecialchars($app['master_name']) ?></td>
                    <td><?= htmlspecialchars($app['status']) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

</body>
</html>

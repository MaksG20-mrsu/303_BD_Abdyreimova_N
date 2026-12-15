<?php
$dbFile = __DIR__ . '/cto.db';
$sqlFile = __DIR__ . '/db_init.sql';

$pdo = new PDO('sqlite:' . $dbFile);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$tableCheck = $pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name='masters'")->fetch();
if (!$tableCheck && file_exists($sqlFile)) {
    $pdo->exec(file_get_contents($sqlFile));
}

$masters = $pdo->query("SELECT id, full_name, dismissal_date FROM masters ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);

$selectedMasterId = isset($_GET['master_id']) && $_GET['master_id'] !== '' ? (int)$_GET['master_id'] : null;

$query = "
    SELECT 
        m.id AS master_id,
        m.full_name,
        cw.work_date,
        s.name AS service_name,
        cw.actual_price
    FROM completed_works cw
    JOIN masters m ON cw.master_id = m.id
    JOIN services s ON cw.service_id = s.id
";

if ($selectedMasterId !== null) {
    $query .= " WHERE m.id = :master_id";
}
$query .= " ORDER BY m.full_name ASC, cw.work_date ASC";

$stmt = $pdo->prepare($query);
if ($selectedMasterId !== null) {
    $stmt->bindValue(':master_id', $selectedMasterId, PDO::PARAM_INT);
}
$stmt->execute();
$works = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Учет оказанных услуг СТО</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 30px; background-color: #f9f9f9; }
        h1 { color: #333; }
        form { margin-bottom: 20px; background: #fff; padding: 15px; border-radius: 5px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); }
        select, button { padding: 8px 12px; font-size: 14px; }
        table { width: 100%; border-collapse: collapse; background: #fff; box-shadow: 0 1px 3px rgba(0,0,0,0.1); }
        th, td { border: 1px solid #ddd; padding: 10px; text-align: left; }
        th { background-color: #0056b3; color: white; }
        tr:nth-child(even) { background-color: #f2f2f2; }
    </style>
</head>
<body>

    <h1>Учет оказанных услуг СТО</h1>

    <form method="GET" action="index.php">
        <label for="master_id"><strong>Выберите мастера:</strong></label>
        <select name="master_id" id="master_id">
            <option value="">-- Все мастера --</option>
            <?php foreach ($masters as $master): ?>
                <option value="<?= htmlspecialchars($master['id']) ?>" <?= ($selectedMasterId === (int)$master['id']) ? 'selected' : '' ?>>
                    №<?= htmlspecialchars($master['id']) ?> — <?= htmlspecialchars($master['full_name']) ?>
                    <?php if ($master['dismissal_date']): ?> (уволен)<?php endif; ?>
                </option>
            <?php endforeach; ?>
        </select>
        <button type="submit">Показать</button>
    </form>

    <?php if (empty($works)): ?>
        <p>Выполненные работы не найдены.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>Номер мастера</th>
                    <th>ФИО мастера</th>
                    <th>Дата работы</th>
                    <th>Услуга</th>
                    <th>Стоимость (руб.)</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($works as $work): ?>
                    <tr>
                        <td><?= htmlspecialchars($work['master_id']) ?></td>
                        <td><?= htmlspecialchars($work['full_name']) ?></td>
                        <td><?= htmlspecialchars($work['work_date']) ?></td>
                        <td><?= htmlspecialchars($work['service_name']) ?></td>
                        <td><?= number_format((float)$work['actual_price'], 2, '.', ' ') ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>

</body>
</html>

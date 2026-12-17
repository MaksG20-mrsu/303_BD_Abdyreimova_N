<?php
require_once 'db.php';

$message = '';
$masters = $pdo->query("SELECT id, full_name FROM masters WHERE dismissal_date IS NULL ORDER BY full_name ASC")->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $masterId = (int)($_POST['master_id'] ?? 0);
    $workDate = $_POST['work_date'] ?? '';
    $startTime = $_POST['start_time'] ?? '';
    $endTime = $_POST['end_time'] ?? '';

    if ($masterId && $workDate && $startTime && $endTime && $startTime < $endTime) {
        try {
            $stmt = $pdo->prepare("INSERT INTO master_schedules (master_id, work_date, start_time, end_time) VALUES (?, ?, ?, ?)");
            $stmt->execute([$masterId, $workDate, $startTime, $endTime]);
            header("Location: index.php");
            exit;
        } catch (PDOException $e) {
            $message = "Ошибка: График для этого мастера на выбранную дату уже существует!";
        }
    } else {
        $message = "Проверьте правильность заполнения даты и времени!";
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>График работы мастера</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 30px; background: #f4f6f9; }
        form { background: #fff; padding: 20px; max-width: 450px; border-radius: 6px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); }
        .group { margin-bottom: 15px; }
        label { display: block; margin-bottom: 5px; font-weight: bold; }
        select, input { width: 100%; padding: 8px; box-sizing: border-box; }
        button { padding: 10px 15px; background: #28a745; color: #fff; border: none; border-radius: 4px; cursor: pointer; }
        .back { display: inline-block; margin-bottom: 15px; color: #0056b3; text-decoration: none; }
    </style>
</head>
<body>

    <a href="index.php" class="back">&larr; Вернуться на главную</a>
    <h1>Добавить график работы мастера</h1>

    <?php if ($message): ?>
        <p style="color: red;"><?= htmlspecialchars($message) ?></p>
    <?php endif; ?>

    <form method="POST">
        <div class="group">
            <label>Выберите мастера:</label>
            <select name="master_id" required>
                <?php foreach ($masters as $m): ?>
                    <option value="<?= $m['id'] ?>"><?= htmlspecialchars($m['full_name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="group">
            <label>Дата работы:</label>
            <input type="date" name="work_date" value="<?= date('Y-m-d') ?>" required>
        </div>
        <div class="group">
            <label>Время начала смены:</label>
            <input type="time" name="start_time" value="09:00" required>
        </div>
        <div class="group">
            <label>Время окончания смены:</label>
            <input type="time" name="end_time" value="18:00" required>
        </div>
        <button type="submit">Сохранить график</button>
    </form>

</body>
</html>

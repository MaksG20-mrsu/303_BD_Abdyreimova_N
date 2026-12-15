<?php
require_once 'db.php';

$message = '';
$services = $pdo->query("SELECT * FROM services ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = trim($_POST['full_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $hireDate = $_POST['hire_date'] ?? date('Y-m-d');
    $salaryPercent = (float)($_POST['salary_percent'] ?? 0);
    $selectedServices = $_POST['services'] ?? [];

    if ($fullName && $phone && $salaryPercent > 0 && $salaryPercent <= 100) {
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare("INSERT INTO masters (full_name, phone, hire_date, salary_percent) VALUES (?, ?, ?, ?)");
            $stmt->execute([$fullName, $phone, $hireDate, $salaryPercent]);
            $masterId = $pdo->lastInsertId();

            if (!empty($selectedServices)) {
                $stmtSrv = $pdo->prepare("INSERT INTO master_services (master_id, service_id) VALUES (?, ?)");
                foreach ($selectedServices as $srvId) {
                    $stmtSrv->execute([$masterId, (int)$srvId]);
                }
            }
            $pdo->commit();
            header("Location: index.php");
            exit;
        } catch (Exception $e) {
            $pdo->rollBack();
            $message = "Ошибка при сохранении: " . $e->getMessage();
        }
    } else {
        $message = "Пожалуйста, заполните все поля корректно!";
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Добавить мастера</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 30px; background: #f4f6f9; }
        form { background: #fff; padding: 20px; max-width: 500px; border-radius: 6px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); }
        .group { margin-bottom: 15px; }
        label { display: block; margin-bottom: 5px; font-weight: bold; }
        input[type="text"], input[type="date"], input[type="number"] { width: 100%; padding: 8px; box-sizing: border-box; }
        .checkbox-list label { font-weight: normal; display: block; margin-bottom: 4px; }
        button { padding: 10px 15px; background: #28a745; color: #fff; border: none; border-radius: 4px; cursor: pointer; }
        .back { display: inline-block; margin-bottom: 15px; color: #0056b3; text-decoration: none; }
    </style>
</head>
<body>

    <a href="index.php" class="back">&larr; Вернуться на главную</a>
    <h1>Добавление нового мастера</h1>

    <?php if ($message): ?>
        <p style="color: red;"><?= htmlspecialchars($message) ?></p>
    <?php endif; ?>

    <form method="POST">
        <div class="group">
            <label>ФИО мастера:</label>
            <input type="text" name="full_name" required placeholder="Например: Сидоров Иван Иванович">
        </div>
        <div class="group">
            <label>Телефон:</label>
            <input type="text" name="phone" required placeholder="+79001234567">
        </div>
        <div class="group">
            <label>Дата приема на работу:</label>
            <input type="date" name="hire_date" value="<?= date('Y-m-d') ?>" required>
        </div>
        <div class="group">
            <label>Процент от выручки (%):</label>
            <input type="number" name="salary_percent" step="0.5" min="1" max="100" value="40" required>
        </div>
        <div class="group checkbox-list">
            <label>Выполняемые услуги:</label>
            <?php foreach ($services as $srv): ?>
                <label>
                    <input type="checkbox" name="services[]" value="<?= $srv['id'] ?>">
                    <?= htmlspecialchars($srv['name']) ?> (<?= $srv['price'] ?> руб.)
                </label>
            <?php endforeach; ?>
        </div>
        <button type="submit">Сохранить мастера</button>
    </form>

</body>
</html>

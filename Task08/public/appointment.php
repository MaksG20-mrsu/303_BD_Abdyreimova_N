<?php
require_once 'db.php';

$message = '';
$services = $pdo->query("SELECT * FROM services ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);

$selectedServiceId = isset($_REQUEST['service_id']) ? (int)$_REQUEST['service_id'] : 0;
$selectedMasterId = isset($_REQUEST['master_id']) ? (int)$_REQUEST['master_id'] : 0;
$selectedDate = $_REQUEST['appointment_date'] ?? date('Y-m-d');

$availableMasters = [];
if ($selectedServiceId > 0) {
    $stmt = $pdo->prepare("
        SELECT m.id, m.full_name 
        FROM masters m
        JOIN master_services ms ON m.id = ms.master_id
        WHERE ms.service_id = ? AND m.dismissal_date IS NULL
        ORDER BY m.full_name ASC
    ");
    $stmt->execute([$selectedServiceId]);
    $availableMasters = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

$availableSlots = [];
if ($selectedServiceId > 0 && $selectedMasterId > 0 && $selectedDate) {
    $stmtSched = $pdo->prepare("SELECT start_time, end_time FROM master_schedules WHERE master_id = ? AND work_date = ?");
    $stmtSched->execute([$selectedMasterId, $selectedDate]);
    $schedule = $stmtSched->fetch(PDO::FETCH_ASSOC);

    if ($schedule) {
        $stmtBooked = $pdo->prepare("SELECT start_time FROM appointments WHERE master_id = ? AND appointment_date = ? AND status != 'Отменено'");
        $stmtBooked->execute([$selectedMasterId, $selectedDate]);
        $bookedTimes = $stmtBooked->fetchAll(PDO::FETCH_COLUMN);

        $startHour = (int)explode(':', $schedule['start_time'])[0];
        $endHour = (int)explode(':', $schedule['end_time'])[0];

        for ($h = $startHour; $h < $endHour; $h++) {
            $slot = sprintf("%02d:00", $h);
            if (!in_array($slot, $bookedTimes)) {
                $availableSlots[] = $slot;
            }
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_appointment'])) {
    $clientName = trim($_POST['client_name'] ?? '');
    $clientPhone = trim($_POST['client_phone'] ?? '');
    $carModel = trim($_POST['car_model'] ?? '');
    $startTime = $_POST['start_time'] ?? '';

    if ($clientName && $clientPhone && $carModel && $selectedServiceId && $selectedMasterId && $selectedDate && $startTime) {
        $stmt = $pdo->prepare("
            INSERT INTO appointments (client_name, client_phone, car_model, master_id, service_id, appointment_date, start_time, status)
            VALUES (?, ?, ?, ?, ?, ?, ?, 'Запланировано')
        ");
        $stmt->execute([$clientName, $clientPhone, $carModel, $selectedMasterId, $selectedServiceId, $selectedDate, $startTime]);
        header("Location: index.php");
        exit;
    } else {
        $message = "Заполните все поля для записи!";
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Предварительная запись клиента</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 30px; background: #f4f6f9; }
        form { background: #fff; padding: 20px; max-width: 500px; border-radius: 6px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); }
        .group { margin-bottom: 15px; }
        label { display: block; margin-bottom: 5px; font-weight: bold; }
        select, input { width: 100%; padding: 8px; box-sizing: border-box; }
        button { padding: 10px 15px; background: #28a745; color: #fff; border: none; border-radius: 4px; cursor: pointer; }
        .back { display: inline-block; margin-bottom: 15px; color: #0056b3; text-decoration: none; }
    </style>
</head>
<body>

    <a href="index.php" class="back">&larr; Вернуться на главную</a>
    <h1>Предварительная запись к мастеру</h1>

    <?php if ($message): ?>
        <p style="color: red;"><?= htmlspecialchars($message) ?></p>
    <?php endif; ?>

    <form method="POST">
        <div class="group">
            <label>1. Выберите услугу:</label>
            <select name="service_id" onchange="this.form.submit()" required>
                <option value="">-- Выберите услугу --</option>
                <?php foreach ($services as $srv): ?>
                    <option value="<?= $srv['id'] ?>" <?= ($selectedServiceId === (int)$srv['id']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($srv['name']) ?> (<?= $srv['price'] ?> руб.)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <?php if ($selectedServiceId > 0): ?>
            <div class="group">
                <label>2. Выберите мастера (оказывающего данную услугу):</label>
                <select name="master_id" onchange="this.form.submit()" required>
                    <option value="">-- Выберите мастера --</option>
                    <?php foreach ($availableMasters as $m): ?>
                        <option value="<?= $m['id'] ?>" <?= ($selectedMasterId === (int)$m['id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($m['full_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        <?php endif; ?>

        <?php if ($selectedServiceId > 0 && $selectedMasterId > 0): ?>
            <div class="group">
                <label>3. Выберите дату визита:</label>
                <input type="date" name="appointment_date" value="<?= htmlspecialchars($selectedDate) ?>" onchange="this.form.submit()" required>
            </div>

            <div class="group">
                <label>4. Выберите доступное время:</label>
                <?php if (empty($availableSlots)): ?>
                    <p style="color: #d9534f;">На выбранную дату у мастера нет свободного времени (или не задан график работы).</p>
                <?php else: ?>
                    <select name="start_time" required>
                        <?php foreach ($availableSlots as $slot): ?>
                            <option value="<?= $slot ?>"><?= $slot ?></option>
                        <?php endforeach; ?>
                    </select>
                <?php endif; ?>
            </div>

            <?php if (!empty($availableSlots)): ?>
                <div class="group">
                    <label>Имя клиента:</label>
                    <input type="text" name="client_name" required placeholder="Например: Алексеев Сергей">
                </div>
                <div class="group">
                    <label>Телефон клиента:</label>
                    <input type="text" name="client_phone" required placeholder="+79009998877">
                </div>
                <div class="group">
                    <label>Марка и модель автомобиля:</label>
                    <input type="text" name="car_model" required placeholder="Например: Lada Vesta">
                </div>
                <button type="submit" name="save_appointment">Записать клиента</button>
            <?php endif; ?>
        <?php endif; ?>
    </form>

</body>
</html>

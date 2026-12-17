<?php
$dbFile = __DIR__ . '/cto.db';
$sqlFile = __DIR__ . '/db_init.sql';

try {
    $pdo = new PDO('sqlite:' . $dbFile);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $tableCheck = $pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name='masters'")->fetch();
    if (!$tableCheck && file_exists($sqlFile)) {
        $sql = file_get_contents($sqlFile);
        $pdo->exec($sql);
    }

    $stmtMasters = $pdo->query("SELECT id, full_name, dismissal_date FROM masters ORDER BY id ASC");
    $masters = $stmtMasters->fetchAll(PDO::FETCH_ASSOC);

    echo "=== Список мастеров СТО ===\n";
    $validIds = [];
    foreach ($masters as $m) {
        $validIds[] = (string)$m['id'];
        $status = $m['dismissal_date'] ? " (уволен: {$m['dismissal_date']})" : "";
        echo "[{$m['id']}] {$m['full_name']}{$status}\n";
    }

    echo "\nВведите номер мастера для фильтрации (или нажмите Enter для вывода всех): ";
    $input = trim(fgets(STDIN));

    if ($input !== '' && !in_array($input, $validIds, true)) {
        echo "Ошибка: Мастера с номером '$input' не существует в базе данных!\n";
        exit(1);
    }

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

    if ($input !== '') {
        $query .= " WHERE m.id = :master_id";
    }
    $query .= " ORDER BY m.full_name ASC, cw.work_date ASC";

    $stmt = $pdo->prepare($query);
    if ($input !== '') {
        $stmt->bindValue(':master_id', (int)$input, PDO::PARAM_INT);
    }
    $stmt->execute();
    $works = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo "\n";
    if (empty($works)) {
        echo "Выполненные работы по заданному критерию не найдены.\n";
        exit(0);
    }

    $wId = 8;
    $wName = 30;
    $wDate = 12;
    $wService = 42;
    $wPrice = 12;

    $line = "+" . str_repeat("-", $wId + 2)
          . "+" . str_repeat("-", $wName + 2)
          . "+" . str_repeat("-", $wDate + 2)
          . "+" . str_repeat("-", $wService + 2)
          . "+" . str_repeat("-", $wPrice + 2) . "+\n";

    echo $line;
    printf("| %-{$wId}s | %-{$wName}s | %-{$wDate}s | %-{$wService}s | %-{$wPrice}s |\n",
        "№ Маст.", "ФИО Мастера", "Дата работы", "Услуга", "Стоимость");
    echo $line;

    foreach ($works as $row) {
        printf("| %-{$wId}s | %-{$wName}s | %-{$wDate}s | %-{$wService}s | %{$wPrice}.2f |\n",
            $row['master_id'],
            mb_strimwidth($row['full_name'], 0, $wName, "..."),
            $row['work_date'],
            mb_strimwidth($row['service_name'], 0, $wService, "..."),
            $row['actual_price']
        );
    }
    echo $line;

} catch (PDOException $e) {
    echo "Ошибка базы данных: " . $e->getMessage() . "\n";
}

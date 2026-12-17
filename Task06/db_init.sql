PRAGMA foreign_keys = ON;

DROP TABLE IF EXISTS completed_works;
DROP TABLE IF EXISTS appointments;
DROP TABLE IF EXISTS master_schedules;
DROP TABLE IF EXISTS master_services;
DROP TABLE IF EXISTS services;
DROP TABLE IF EXISTS masters;

-- 1. Таблица мастеров СТО (кадровый учет + индивидуальный процент зарплаты)
CREATE TABLE masters (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    full_name TEXT NOT NULL,
    phone TEXT NOT NULL,
    hire_date TEXT NOT NULL DEFAULT (date('now')),
    dismissal_date TEXT DEFAULT NULL,
    salary_percent REAL NOT NULL CHECK(salary_percent > 0 AND salary_percent <= 100)
);

-- 2. Справочник предоставляемых услуг
CREATE TABLE services (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT UNIQUE NOT NULL,
    duration_minutes INTEGER NOT NULL CHECK(duration_minutes > 0),
    price REAL NOT NULL CHECK(price >= 0)
);

-- 3. Связь мастеров и услуг (многие-ко-многим)
CREATE TABLE master_services (
    master_id INTEGER NOT NULL,
    service_id INTEGER NOT NULL,
    PRIMARY KEY (master_id, service_id),
    FOREIGN KEY (master_id) REFERENCES masters(id) ON DELETE RESTRICT,
    FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE RESTRICT
);

-- 4. Индивидуальный график работы мастеров
CREATE TABLE master_schedules (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    master_id INTEGER NOT NULL,
    work_date TEXT NOT NULL,
    start_time TEXT NOT NULL,
    end_time TEXT NOT NULL,
    FOREIGN KEY (master_id) REFERENCES masters(id) ON DELETE RESTRICT,
    UNIQUE(master_id, work_date)
);

-- 5. Предварительная запись клиентов к мастеру
CREATE TABLE appointments (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    client_name TEXT NOT NULL,
    client_phone TEXT NOT NULL,
    car_model TEXT NOT NULL,
    master_id INTEGER NOT NULL,
    service_id INTEGER NOT NULL,
    appointment_date TEXT NOT NULL,
    start_time TEXT NOT NULL,
    status TEXT NOT NULL DEFAULT 'Запланировано' CHECK(status IN ('Запланировано', 'Выполнено', 'Отменено')),
    FOREIGN KEY (master_id) REFERENCES masters(id) ON DELETE RESTRICT,
    FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE RESTRICT
);

-- 6. Учет фактически выполненных работ мастерами
CREATE TABLE completed_works (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    appointment_id INTEGER DEFAULT NULL,
    master_id INTEGER NOT NULL,
    service_id INTEGER NOT NULL,
    work_date TEXT NOT NULL DEFAULT (date('now')),
    actual_price REAL NOT NULL CHECK(actual_price >= 0),
    FOREIGN KEY (appointment_id) REFERENCES appointments(id) ON DELETE SET NULL,
    FOREIGN KEY (master_id) REFERENCES masters(id) ON DELETE RESTRICT,
    FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE RESTRICT
);

-- Заполнение мастеров (включая уволенного мастера №4)
INSERT INTO masters (full_name, phone, hire_date, dismissal_date, salary_percent) VALUES
('Иванов Сергей Петрович', '+79001112233', '2023-05-10', NULL, 40.0),
('Смирнов Алексей Николаевич', '+79002223344', '2024-01-15', NULL, 35.0),
('Кузнецов Дмитрий Викторович', '+79003334455', '2024-06-01', NULL, 45.0),
('Петров Андрей Иванович', '+79004445566', '2022-03-12', '2025-11-20', 38.0);

-- Заполнение услуг СТО
INSERT INTO services (name, duration_minutes, price) VALUES
('Замена моторного масла и фильтра', 45, 1500.00),
('Компьютерная диагностика двигателя', 60, 2000.00),
('Замена тормозных колодок (передних)', 90, 2500.00),
('Шиномонтаж и балансировка (4 колеса)', 60, 3000.00),
('Развал-схождение', 50, 2200.00);

-- Привязка услуг к мастерам
INSERT INTO master_services (master_id, service_id) VALUES
(1, 1), (1, 2), (1, 3),
(2, 1), (2, 4), (2, 5),
(3, 2), (3, 3), (3, 5),
(4, 1), (4, 4);

-- График работы мастеров
INSERT INTO master_schedules (master_id, work_date, start_time, end_time) VALUES
(1, '2026-12-16', '09:00', '18:00'),
(1, '2026-12-17', '09:00', '18:00'),
(2, '2026-12-16', '10:00', '19:00'),
(3, '2026-12-17', '08:00', '17:00');

-- Предварительная запись клиентов
INSERT INTO appointments (client_name, client_phone, car_model, master_id, service_id, appointment_date, start_time, status) VALUES
('Соколов Игорь', '+79115556677', 'Toyota Camry', 1, 1, '2026-12-16', '10:00', 'Выполнено'),
('Морозова Елена', '+79116667788', 'Kia Rio', 2, 4, '2026-12-16', '11:00', 'Запланировано'),
('Волков Павел', '+79117778899', 'Hyundai Solaris', 3, 2, '2026-12-17', '09:30', 'Запланировано');

-- Выполненные работы
INSERT INTO completed_works (appointment_id, master_id, service_id, work_date, actual_price) VALUES
(1, 1, 1, '2026-12-16', 1500.00),
(NULL, 1, 2, '2026-12-15', 2000.00),
(NULL, 2, 5, '2026-12-15', 2200.00),
(NULL, 4, 4, '2025-10-10', 3000.00);

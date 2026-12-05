<?php
declare(strict_types=1);

/**
 * 取得資料庫連線。
 * 依 config/config.php 的 DB_DRIVER 決定使用 MySQL 或 SQLite。
 */
function db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    if (DB_DRIVER === 'sqlite') {
        $pdo = open_sqlite();
        return $pdo;
    }

    $dsn = sprintf('mysql:host=%s;dbname=%s;charset=%s', DB_HOST, DB_NAME, DB_CHARSET);

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    } catch (PDOException $e) {
        http_response_code(500);
        exit('MySQL 連線失敗，請檢查 config/config.php 的設定。');
    }

    return $pdo;
}

/**
 * 開啟 SQLite，第一次使用時自動建立資料表，
 * 舊版資料庫則自動補上新增的欄位與資料表。
 */
function open_sqlite(): PDO
{
    $path = SQLITE_PATH;
    $dir  = dirname($path);

    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }

    try {
        $pdo = new PDO('sqlite:' . $path, null, null, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);

        $pdo->exec('PRAGMA foreign_keys = ON');

        create_sqlite_tables($pdo);
        migrate_sqlite($pdo);
    } catch (PDOException $e) {
        http_response_code(500);
        exit('SQLite 連線失敗，請確認 data 資料夾可以寫入。');
    }

    return $pdo;
}

/**
 * SQLite 資料表結構（共 5 張表）。
 */
function create_sqlite_tables(PDO $pdo): void
{
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            email TEXT NOT NULL UNIQUE,
            password_hash TEXT NOT NULL,
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
        )'
    );

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS exercises (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL UNIQUE,
            category TEXT NOT NULL DEFAULT \'其他\',
            calories_per_min INTEGER NULL,
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
        )'
    );

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS workouts (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER NOT NULL,
            exercise_id INTEGER NULL,
            workout_date TEXT NOT NULL,
            exercise TEXT NOT NULL,
            duration_min INTEGER NOT NULL,
            calories INTEGER NULL,
            notes TEXT NULL,
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
            FOREIGN KEY (exercise_id) REFERENCES exercises (id) ON DELETE SET NULL
        )'
    );

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS goals (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER NOT NULL,
            title TEXT NOT NULL,
            metric TEXT NOT NULL DEFAULT \'count\',
            target_value INTEGER NOT NULL,
            start_date TEXT NOT NULL,
            end_date TEXT NOT NULL,
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
        )'
    );

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS body_metrics (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER NOT NULL,
            record_date TEXT NOT NULL,
            weight_kg REAL NULL,
            body_fat_pct REAL NULL,
            notes TEXT NULL,
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
        )'
    );

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS water_logs (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER NOT NULL,
            log_date TEXT NOT NULL,
            amount_ml INTEGER NOT NULL,
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
        )'
    );

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS sleep_logs (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER NOT NULL,
            log_date TEXT NOT NULL,
            hours REAL NOT NULL,
            notes TEXT NULL,
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
        )'
    );

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS achievements (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER NOT NULL,
            code TEXT NOT NULL,
            earned_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE (user_id, code),
            FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
        )'
    );

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS reminders (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER NOT NULL,
            title TEXT NOT NULL,
            remind_time TEXT NOT NULL,
            weekdays TEXT NOT NULL,
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
        )'
    );

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS login_logs (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER NOT NULL,
            ip TEXT NULL,
            user_agent TEXT NULL,
            logged_in_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
        )'
    );

    $pdo->exec(
        'CREATE INDEX IF NOT EXISTS idx_workouts_user_date
         ON workouts (user_id, workout_date)'
    );

    $pdo->exec(
        'CREATE INDEX IF NOT EXISTS idx_goals_user
         ON goals (user_id, start_date)'
    );

    $pdo->exec(
        'CREATE INDEX IF NOT EXISTS idx_body_metrics_user_date
         ON body_metrics (user_id, record_date)'
    );

    $pdo->exec(
        'CREATE INDEX IF NOT EXISTS idx_water_logs_user_date
         ON water_logs (user_id, log_date)'
    );

    $pdo->exec(
        'CREATE INDEX IF NOT EXISTS idx_sleep_logs_user_date
         ON sleep_logs (user_id, log_date)'
    );

    $pdo->exec(
        'CREATE INDEX IF NOT EXISTS idx_achievements_user
         ON achievements (user_id)'
    );

    $pdo->exec(
        'CREATE INDEX IF NOT EXISTS idx_reminders_user
         ON reminders (user_id)'
    );

    $pdo->exec(
        'CREATE INDEX IF NOT EXISTS idx_login_logs_user_time
         ON login_logs (user_id, logged_in_at)'
    );
}

/**
 * 舊版 SQLite 升級：補上 exercise_id 欄位、預設運動項目，
 * 並把舊紀錄的運動名稱對應到 exercises。
 */
function migrate_sqlite(PDO $pdo): void
{
    $hasExerciseId = false;

    foreach ($pdo->query('PRAGMA table_info(workouts)')->fetchAll() as $column) {
        if ($column['name'] === 'exercise_id') {
            $hasExerciseId = true;
            break;
        }
    }

    if (!$hasExerciseId) {
        $pdo->exec(
            'ALTER TABLE workouts
             ADD COLUMN exercise_id INTEGER NULL
             REFERENCES exercises (id) ON DELETE SET NULL'
        );
    }

    $pdo->exec(
        'CREATE INDEX IF NOT EXISTS idx_workouts_exercise
         ON workouts (exercise_id)'
    );

    seed_exercises($pdo);

    $pdo->exec(
        'UPDATE workouts
         SET exercise_id = (SELECT id FROM exercises WHERE exercises.name = workouts.exercise)
         WHERE exercise_id IS NULL'
    );
}

/**
 * 建立預設運動項目（只在資料表為空時寫入）。
 */
function seed_exercises(PDO $pdo): void
{
    if ((int) $pdo->query('SELECT COUNT(*) FROM exercises')->fetchColumn() > 0) {
        return;
    }

    $items = [
        ['跑步', '有氧', 10],
        ['健走', '有氧', 5],
        ['騎腳踏車', '有氧', 8],
        ['游泳', '有氧', 9],
        ['重量訓練', '肌力', 6],
        ['瑜珈', '柔軟度', 3],
        ['伸展', '柔軟度', 2],
    ];

    $stmt = $pdo->prepare(
        'INSERT INTO exercises (name, category, calories_per_min) VALUES (?, ?, ?)'
    );

    foreach ($items as $item) {
        $stmt->execute($item);
    }
}

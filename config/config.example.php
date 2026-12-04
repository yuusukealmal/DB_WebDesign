<?php
declare(strict_types=1);

/* =========================================================
 *  運動紀錄系統 — 資料庫設定範例
 *
 *  使用方式：
 *    1. 複製本檔為 config/config.php
 *    2. 依環境修改 DB_DRIVER 與連線資訊
 *
 *  DB_DRIVER 可選擇：
 *    'mysql'  → 使用 MySQL（可用 phpMyAdmin 管理，本機或遠端皆可）
 *    'sqlite' → 使用本機 SQLite 檔案（不需要 MySQL）
 * ========================================================= */

define('DB_DRIVER', 'mysql');

/* ---------- MySQL 設定（DB_DRIVER = 'mysql' 時使用） ---------- */
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'fitness_tracker');
define('DB_USER', 'root');
define('DB_PASS', ''); // 本機 XAMPP 預設為空密碼；正式環境請填入密碼
define('DB_CHARSET', 'utf8mb4');

/* ---------- SQLite 設定（DB_DRIVER = 'sqlite' 時使用） ---------- */
// 第一次使用會自動建立資料表，不需要匯入 SQL。
define('SQLITE_PATH', __DIR__ . '/../data/fitness.sqlite');

define('APP_NAME', '運動紀錄系統');
define('APP_TZ', 'Asia/Taipei');

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

date_default_timezone_set(APP_TZ);

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

/* ---------- 切換資料庫模式時自動登出 ----------
 * MySQL 與 SQLite 的帳號是分開的，若沿用舊 session 的 user_id，
 * 可能會登入到另一個資料庫中相同 id 的帳號，因此在切換時強制登出。
 */
if (!isset($_SESSION['db_driver'])) {
    $_SESSION['db_driver'] = DB_DRIVER;
} elseif ($_SESSION['db_driver'] !== DB_DRIVER) {
    unset($_SESSION['user_id']);
    $_SESSION['db_driver'] = DB_DRIVER;
    flash('error', '資料庫模式已切換，請重新登入。');
}

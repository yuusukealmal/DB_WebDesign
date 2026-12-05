# 運動紀錄系統（簡化版）

使用 **PHP + PDO** 製作的基本運動紀錄系統，適合 XAMPP 環境。
資料庫可自行選擇 **MySQL（用 phpMyAdmin 管理）** 或 **本機 SQLite**。

## 功能

- 使用者註冊、登入、登出
- 新增 / 編輯 / 刪除運動紀錄（運動名稱可從預設清單選）
- 查看自己的所有紀錄
- 簡單數據追蹤：總次數、總時間、總熱量、近 7 天統計、各運動統計
- 設定運動目標，自動計算期間內的達成進度
- 記錄體重與體脂率，查看歷史變化
- 記錄每日喝水與睡眠
- 設定每週運動提醒，首頁顯示當日提醒
- 自動獲得運動成就徽章
- 保留最近登入紀錄

## 安裝

1. 將專案放在網站根目錄底下，或使用目錄連結：
   `C:\xampp\htdocs\web` → 專案資料夾
2. 若從 Git 取得專案，先將 `config/config.example.php` 複製為 `config/config.php`
3. 開啟 `http://localhost/web/`

接著依下面「資料庫模式」選擇一種：

- 選 **MySQL**：啟動 XAMPP 的 **Apache** 與 **MySQL**，用 phpMyAdmin 匯入 `database.sql`
- 選 **SQLite**：不用啟動 MySQL、不用匯入 SQL，第一次開啟網頁會自動建立

## 資料庫模式（可自行選擇）

打開 `config/config.php`，修改第一行的 `DB_DRIVER`：

### 1. MySQL（phpMyAdmin）

```php
define('DB_DRIVER', 'mysql');
```

再設定 MySQL 連線資訊：

```php
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'fitness_tracker');
define('DB_USER', 'root');
define('DB_PASS', '');
```

使用前請先用 phpMyAdmin 匯入 `database.sql`。

> phpMyAdmin 本身只是 MySQL 的管理工具，所以這個模式就是連線 MySQL。
> 若資料庫在遠端主機，將 `DB_HOST`、`DB_USER`、`DB_PASS` 改成主機商提供的資訊即可。

### 2. 本機 SQLite（不需要 MySQL）

```php
define('DB_DRIVER', 'sqlite');
```

- 不需要啟動 MySQL，也不需要匯入 SQL
- 第一次連線會自動建立 `data/fitness.sqlite` 與資料表
- 適合單機展示或沒有 MySQL 的環境

> 兩種模式的資料是分開的，帳號與紀錄不會互通。
> 切換模式後系統會自動登出，請改用該模式的帳號登入（或重新註冊）。

## 深色模式

頁首右上角有一顆 🌙 / ☀️ 按鈕，可切換淺色與深色主題：

- 選擇會存在瀏覽器 `localStorage`，下次開啟自動套用
- 第一次造訪若系統為深色模式，會自動使用深色主題
- 登入頁、註冊頁也都能切換
- 主題色都集中在 `assets/css/style.css` 上方的 CSS 變數，方便調整

## 示範帳號（僅 MySQL 模式）

先用 phpMyAdmin 匯入 `database.sql` 才會有這組帳號：

```
帳號：demo@example.com
密碼：demo1234
```

## 檔案結構

```
web/
├── index.php           首頁（總計 + 最近紀錄）
├── add.php             新增 / 編輯紀錄
├── records.php         我的紀錄
├── stats.php           數據追蹤
├── goals.php           目標設定與進度
├── body.php            身體數據（體重 / 體脂）
├── health.php          健康日誌（喝水 / 睡眠 / 提醒）
├── delete.php          刪除紀錄、目標、身體數據、喝水、睡眠、提醒
├── login.php           登入
├── register.php        註冊
├── logout.php          登出
├── database.sql        資料庫結構與示範資料（MySQL 用）
├── config/
│   ├── config.php          資料庫模式與連線設定（本機，不進版控）
│   └── config.example.php  設定範例（進版控）
├── data/               SQLite 資料庫檔案（自動建立，不進版控）
├── includes/
│   ├── db.php          PDO 連線
│   ├── functions.php   共用函式
│   ├── header.php      頁首
│   └── footer.php      頁尾
└── assets/css/style.css  樣式
```

## 資料表（共 10 張）

| # | 資料表 | 用途 |
|---|---|---|
| 1 | `users` | 使用者帳號 |
| 2 | `exercises` | 運動項目清單（名稱、分類、每分鐘熱量） |
| 3 | `workouts` | 運動紀錄（日期、運動、時間、熱量、備註） |
| 4 | `goals` | 運動目標（類型、目標值、期間） |
| 5 | `body_metrics` | 身體數據（體重、體脂率、日期） |
| 6 | `water_logs` | 每日喝水紀錄（毫升） |
| 7 | `sleep_logs` | 每日睡眠紀錄（時數、備註） |
| 8 | `achievements` | 使用者獲得的成就徽章 |
| 9 | `reminders` | 每週運動提醒（時間、星期） |
| 10 | `login_logs` | 登入紀錄（時間、IP、瀏覽器） |

> SQLite 模式第一次連線會自動建立這 10 張表；舊版資料庫也會自動補欄位、新增缺少的表與預設運動項目，不會清掉原有資料。

## 版本控制

- `config/config.php` 與 `data/*.sqlite` 已列入 `.gitignore`，不會提交本機帳密與資料
- 第一次從 Git 取得專案時，請複製 `config/config.example.php` 為 `config/config.php`
- `database.sql` 會進版控，供 MySQL 建立資料表使用

## 安全性

- 使用 PDO 預處理語句
- 輸出使用 `htmlspecialchars()` 跳脫
- 表單有 CSRF Token
- 密碼使用 `password_hash()` 加密
- 紀錄操作皆比對 `user_id`

> 正式上線前請修改資料庫密碼，並關閉錯誤訊息顯示。

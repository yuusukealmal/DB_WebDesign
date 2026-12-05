<?php
declare(strict_types=1);

/* ---------- 基本輸出 ---------- */

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function redirect(string $path): void
{
    header('Location: ' . $path);
    exit;
}

/* ---------- 表單安全 ---------- */

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
        http_response_code(403);
        exit('表單驗證失敗，請返回上一頁重新送出。');
    }
}

/* ---------- 提示訊息 ---------- */

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function flashes(): array
{
    $items = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $items;
}

/* ---------- 使用者 ---------- */

function current_user(): ?array
{
    static $user = null;
    static $loaded = false;

    if ($loaded) {
        return $user;
    }
    $loaded = true;

    if (empty($_SESSION['user_id'])) {
        return null;
    }

    $stmt = db()->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([(int) $_SESSION['user_id']]);
    $found = $stmt->fetch();

    if (!$found) {
        unset($_SESSION['user_id']);
        return null;
    }

    $user = $found;
    return $user;
}

function require_login(): array
{
    $user = current_user();

    if (!$user) {
        flash('error', '請先登入。');
        redirect('login.php');
    }

    return $user;
}

/* ---------- 運動項目 / 目標 ---------- */

function exercise_options(): array
{
    return db()->query('SELECT id, name, category FROM exercises ORDER BY category, name')->fetchAll();
}

function exercise_id_by_name(string $name): ?int
{
    $stmt = db()->prepare('SELECT id FROM exercises WHERE name = ? LIMIT 1');
    $stmt->execute([$name]);
    $id = $stmt->fetchColumn();

    return $id === false ? null : (int) $id;
}

function goal_metric_label(string $metric): string
{
    $labels = [
        'count'    => '次數',
        'minutes'  => '分鐘',
        'calories' => '大卡',
    ];

    return $labels[$metric] ?? '次數';
}

function format_decimal($value): string
{
    $formatted = number_format((float) $value, 2, '.', '');

    return rtrim(rtrim($formatted, '0'), '.');
}

/* ---------- 成就 ---------- */

function achievement_definitions(): array
{
    return [
        'first_workout'   => ['name' => '第一步',   'description' => '完成第 1 筆運動紀錄'],
        'five_workouts'   => ['name' => '持續運動', 'description' => '累積 5 筆運動紀錄'],
        'ten_workouts'    => ['name' => '運動習慣', 'description' => '累積 10 筆運動紀錄'],
        'thirty_workouts' => ['name' => '堅持不懈', 'description' => '累積 30 筆運動紀錄'],
        'calories_1000'   => ['name' => '燃燒吧',   'description' => '累積消耗 1000 大卡'],
        'goal_setter'     => ['name' => '有目標',   'description' => '設定第一個運動目標'],
        'body_tracker'    => ['name' => '身體覺察', 'description' => '記錄第一筆身體數據'],
    ];
}

/**
 * 依目前資料判斷應得的成就，並補寫入 achievements。
 * 回傳已達成的成就代碼。
 */
function sync_achievements(int $userId): array
{
    $stmt = db()->prepare(
        'SELECT COUNT(*) AS total,
                COALESCE(SUM(calories), 0) AS calories
         FROM workouts
         WHERE user_id = ?'
    );
    $stmt->execute([$userId]);
    $workouts = $stmt->fetch();

    $stmt = db()->prepare('SELECT COUNT(*) FROM goals WHERE user_id = ?');
    $stmt->execute([$userId]);
    $goalCount = (int) $stmt->fetchColumn();

    $stmt = db()->prepare('SELECT COUNT(*) FROM body_metrics WHERE user_id = ?');
    $stmt->execute([$userId]);
    $metricCount = (int) $stmt->fetchColumn();

    $earned = [];

    if ((int) $workouts['total'] >= 1) {
        $earned[] = 'first_workout';
    }
    if ((int) $workouts['total'] >= 5) {
        $earned[] = 'five_workouts';
    }
    if ((int) $workouts['total'] >= 10) {
        $earned[] = 'ten_workouts';
    }
    if ((int) $workouts['total'] >= 30) {
        $earned[] = 'thirty_workouts';
    }
    if ((int) $workouts['calories'] >= 1000) {
        $earned[] = 'calories_1000';
    }
    if ($goalCount >= 1) {
        $earned[] = 'goal_setter';
    }
    if ($metricCount >= 1) {
        $earned[] = 'body_tracker';
    }

    $stmt = db()->prepare('SELECT code FROM achievements WHERE user_id = ?');
    $stmt->execute([$userId]);
    $existing = array_column($stmt->fetchAll(), 'code');

    $insert = db()->prepare('INSERT INTO achievements (user_id, code) VALUES (?, ?)');

    foreach (array_diff($earned, $existing) as $code) {
        try {
            $insert->execute([$userId, $code]);
        } catch (PDOException $e) {
            // 同時開啟多個頁面時可能重複寫入，忽略即可
        }
    }

    return $earned;
}

/* ---------- 提醒 ---------- */

function weekday_labels(): array
{
    return [1 => '一', 2 => '二', 3 => '三', 4 => '四', 5 => '五', 6 => '六', 7 => '日'];
}

function format_weekdays(string $weekdays): string
{
    $labels = weekday_labels();
    $names  = [];

    foreach (explode(',', $weekdays) as $day) {
        $day = (int) $day;
        if (isset($labels[$day])) {
            $names[] = $labels[$day];
        }
    }

    return $names ? implode('、', $names) : '未設定';
}

function goal_progress(int $userId, array $goal): array
{
    if ($goal['metric'] === 'minutes') {
        $expr = 'COALESCE(SUM(duration_min), 0)';
    } elseif ($goal['metric'] === 'calories') {
        $expr = 'COALESCE(SUM(calories), 0)';
    } else {
        $expr = 'COUNT(*)';
    }

    $stmt = db()->prepare(
        "SELECT {$expr} FROM workouts
         WHERE user_id = ? AND workout_date BETWEEN ? AND ?"
    );
    $stmt->execute([$userId, $goal['start_date'], $goal['end_date']]);
    $value  = (int) $stmt->fetchColumn();
    $target = max(1, (int) $goal['target_value']);

    return [
        'value'   => $value,
        'target'  => $target,
        'percent' => min(100, (int) round($value / $target * 100)),
    ];
}

/* ---------- 日期 ---------- */

function valid_date(?string $value): bool
{
    if (!is_string($value) || $value === '') {
        return false;
    }

    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);

    return $date !== false && $date->format('Y-m-d') === $value;
}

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

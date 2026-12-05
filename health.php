<?php
declare(strict_types=1);

require_once __DIR__ . '/config/config.php';

$user   = require_login();
$userId = (int) $user['id'];

$errors = [];

$waterForm = [
    'log_date'  => date('Y-m-d'),
    'amount_ml' => '250',
];

$sleepForm = [
    'log_date' => date('Y-m-d'),
    'hours'    => '',
    'notes'    => '',
];

$reminderForm = [
    'title'       => '',
    'remind_time' => '19:00',
    'weekdays'    => [],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'water') {
        foreach (array_keys($waterForm) as $key) {
            $waterForm[$key] = trim((string) ($_POST[$key] ?? ''));
        }

        if (!valid_date($waterForm['log_date'])) {
            $errors[] = '請輸入有效的日期。';
        }

        if (!ctype_digit($waterForm['amount_ml'])
            || (int) $waterForm['amount_ml'] < 1
            || (int) $waterForm['amount_ml'] > 5000) {
            $errors[] = '喝水量需為 1 到 5000 毫升。';
        }

        if (!$errors) {
            $stmt = db()->prepare(
                'INSERT INTO water_logs (user_id, log_date, amount_ml) VALUES (?, ?, ?)'
            );
            $stmt->execute([$userId, $waterForm['log_date'], (int) $waterForm['amount_ml']]);

            flash('success', '喝水紀錄已新增。');
            redirect('health.php');
        }
    } elseif ($action === 'sleep') {
        foreach (array_keys($sleepForm) as $key) {
            $sleepForm[$key] = trim((string) ($_POST[$key] ?? ''));
        }

        if (!valid_date($sleepForm['log_date'])) {
            $errors[] = '請輸入有效的日期。';
        }

        if (!preg_match('/^\d{1,2}(\.\d)?$/', $sleepForm['hours'])
            || (float) $sleepForm['hours'] < 0.5
            || (float) $sleepForm['hours'] > 24) {
            $errors[] = '睡眠時數需為 0.5 到 24 小時（可填一位小數）。';
        }

        if (mb_strlen($sleepForm['notes'], 'UTF-8') > 100) {
            $errors[] = '備註不可超過 100 個字元。';
        }

        if (!$errors) {
            $stmt = db()->prepare(
                'INSERT INTO sleep_logs (user_id, log_date, hours, notes) VALUES (?, ?, ?, ?)'
            );
            $stmt->execute([
                $userId,
                $sleepForm['log_date'],
                (float) $sleepForm['hours'],
                $sleepForm['notes'] === '' ? null : $sleepForm['notes'],
            ]);

            flash('success', '睡眠紀錄已新增。');
            redirect('health.php');
        }
    } elseif ($action === 'reminder') {
        $reminderForm['title']       = trim((string) ($_POST['title'] ?? ''));
        $reminderForm['remind_time'] = trim((string) ($_POST['remind_time'] ?? ''));

        $weekdays = array_map('intval', (array) ($_POST['weekdays'] ?? []));
        $weekdays = array_values(array_unique(array_filter($weekdays, static function (int $day): bool {
            return $day >= 1 && $day <= 7;
        })));
        sort($weekdays);
        $reminderForm['weekdays'] = $weekdays;

        $titleLength = mb_strlen($reminderForm['title'], 'UTF-8');
        if ($titleLength < 1 || $titleLength > 60) {
            $errors[] = '提醒名稱需為 1 到 60 個字元。';
        }

        if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $reminderForm['remind_time'])) {
            $errors[] = '請輸入有效的提醒時間（HH:MM）。';
        }

        if (!$weekdays) {
            $errors[] = '請至少選擇一天。';
        }

        if (!$errors) {
            $stmt = db()->prepare(
                'INSERT INTO reminders (user_id, title, remind_time, weekdays)
                 VALUES (?, ?, ?, ?)'
            );
            $stmt->execute([
                $userId,
                $reminderForm['title'],
                $reminderForm['remind_time'],
                implode(',', $weekdays),
            ]);

            flash('success', '提醒已新增。');
            redirect('health.php');
        }
    }
}

/* 今日喝水 */
$stmt = db()->prepare(
    'SELECT COALESCE(SUM(amount_ml), 0) FROM water_logs
     WHERE user_id = ? AND log_date = ?'
);
$stmt->execute([$userId, date('Y-m-d')]);
$todayWater = (int) $stmt->fetchColumn();

/* 喝水紀錄 */
$stmt = db()->prepare(
    'SELECT * FROM water_logs WHERE user_id = ?
     ORDER BY log_date DESC, id DESC LIMIT 10'
);
$stmt->execute([$userId]);
$waterLogs = $stmt->fetchAll();

/* 睡眠紀錄 */
$stmt = db()->prepare(
    'SELECT * FROM sleep_logs WHERE user_id = ?
     ORDER BY log_date DESC, id DESC LIMIT 10'
);
$stmt->execute([$userId]);
$sleepLogs = $stmt->fetchAll();

/* 提醒 */
$stmt = db()->prepare(
    'SELECT * FROM reminders WHERE user_id = ?
     ORDER BY remind_time, id'
);
$stmt->execute([$userId]);
$reminders = $stmt->fetchAll();

$waterGoal  = 2000;
$waterPercent = min(100, (int) round($todayWater / $waterGoal * 100));

$title  = '健康日誌';
$active = 'health';

require __DIR__ . '/includes/header.php';
?>

<h1>健康日誌</h1>
<p class="muted">記錄喝水與睡眠，並設定每天的運動提醒。</p>

<?php if ($errors): ?>
    <ul class="error-list">
        <?php foreach ($errors as $error): ?>
            <li><?= e($error) ?></li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>

<div class="panel">
    <div class="panel-head">
        <h2>今日喝水</h2>
        <span class="muted"><?= $todayWater ?> / <?= $waterGoal ?> ml</span>
    </div>

    <div class="bar-track">
        <div class="bar" style="width: <?= $waterPercent ?>%"></div>
    </div>

    <form method="post" action="health.php" class="inline-fields">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="water">

        <div class="field" style="margin:0">
            <label for="water_date">日期</label>
            <input type="date" id="water_date" name="log_date" value="<?= e($waterForm['log_date']) ?>" required>
        </div>

        <div class="field" style="margin:0">
            <label for="amount_ml">喝水量（毫升）</label>
            <input type="number" id="amount_ml" name="amount_ml" value="<?= e($waterForm['amount_ml']) ?>"
                   min="1" max="5000" step="50" required>
        </div>

        <button class="btn btn-primary" type="submit">新增</button>
    </form>

    <?php if ($waterLogs): ?>
        <div class="table-wrap" style="margin-top:12px">
            <table>
                <thead>
                    <tr>
                        <th>日期</th>
                        <th>水量</th>
                        <th>操作</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($waterLogs as $row): ?>
                        <tr>
                            <td><?= e(date('Y/m/d', strtotime((string) $row['log_date']))) ?></td>
                            <td><?= (int) $row['amount_ml'] ?> ml</td>
                            <td class="actions-cell">
                                <form method="post" action="delete.php" class="inline-form">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="type" value="water">
                                    <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                                    <button type="submit" class="btn-link"
                                            onclick="return confirm('確定要刪除這筆喝水紀錄嗎？');">刪除</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<div class="panel">
    <div class="panel-head">
        <h2>睡眠紀錄</h2>
    </div>

    <form method="post" action="health.php" class="inline-fields">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="sleep">

        <div class="field" style="margin:0">
            <label for="sleep_date">日期</label>
            <input type="date" id="sleep_date" name="log_date" value="<?= e($sleepForm['log_date']) ?>" required>
        </div>

        <div class="field" style="margin:0">
            <label for="hours">睡眠時數</label>
            <input type="number" id="hours" name="hours" value="<?= e($sleepForm['hours']) ?>"
                   min="0.5" max="24" step="0.5" required>
        </div>

        <div class="field" style="margin:0;min-width:200px">
            <label for="sleep_notes">備註（選填）</label>
            <input type="text" id="sleep_notes" name="notes" value="<?= e($sleepForm['notes']) ?>" maxlength="100">
        </div>

        <button class="btn btn-primary" type="submit">新增</button>
    </form>

    <?php if ($sleepLogs): ?>
        <div class="table-wrap" style="margin-top:12px">
            <table>
                <thead>
                    <tr>
                        <th>日期</th>
                        <th>睡眠時數</th>
                        <th>備註</th>
                        <th>操作</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($sleepLogs as $row): ?>
                        <tr>
                            <td><?= e(date('Y/m/d', strtotime((string) $row['log_date']))) ?></td>
                            <td><?= e(format_decimal($row['hours'])) ?> 小時</td>
                            <td><?= $row['notes'] !== null ? e($row['notes']) : '-' ?></td>
                            <td class="actions-cell">
                                <form method="post" action="delete.php" class="inline-form">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="type" value="sleep">
                                    <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                                    <button type="submit" class="btn-link"
                                            onclick="return confirm('確定要刪除這筆睡眠紀錄嗎？');">刪除</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <p class="empty">還沒有睡眠紀錄。</p>
    <?php endif; ?>
</div>

<div class="panel">
    <div class="panel-head">
        <h2>運動提醒</h2>
    </div>

    <form method="post" action="health.php">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="reminder">

        <div class="field">
            <label for="reminder_title">提醒名稱</label>
            <input type="text" id="reminder_title" name="title" value="<?= e($reminderForm['title']) ?>"
                   maxlength="60" placeholder="例如：晚間運動" required>
        </div>

        <div class="field">
            <label for="remind_time">提醒時間</label>
            <input type="time" id="remind_time" name="remind_time" value="<?= e($reminderForm['remind_time']) ?>" required>
        </div>

        <div class="field">
            <label>重複星期</label>
            <div class="checkbox-row">
                <?php foreach (weekday_labels() as $value => $label): ?>
                    <label>
                        <input type="checkbox" name="weekdays[]" value="<?= $value ?>"
                            <?= in_array($value, $reminderForm['weekdays'], true) ? 'checked' : '' ?>>
                        週<?= e($label) ?>
                    </label>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="form-actions">
            <button class="btn btn-primary" type="submit">新增提醒</button>
        </div>
    </form>

    <?php if ($reminders): ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>提醒</th>
                        <th>時間</th>
                        <th>星期</th>
                        <th>操作</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($reminders as $row): ?>
                        <tr>
                            <td><?= e($row['title']) ?></td>
                            <td><?= e($row['remind_time']) ?></td>
                            <td><?= e(format_weekdays((string) $row['weekdays'])) ?></td>
                            <td class="actions-cell">
                                <form method="post" action="delete.php" class="inline-form">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="type" value="reminder">
                                    <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                                    <button type="submit" class="btn-link"
                                            onclick="return confirm('確定要刪除這個提醒嗎？');">刪除</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <p class="empty">還沒有設定提醒。</p>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>

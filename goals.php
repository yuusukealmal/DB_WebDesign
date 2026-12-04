<?php
declare(strict_types=1);

require_once __DIR__ . '/config/config.php';

$user   = require_login();
$userId = (int) $user['id'];

$form = [
    'title'        => '',
    'metric'       => 'count',
    'target_value' => '',
    'start_date'   => date('Y-m-01'),
    'end_date'     => date('Y-m-t'),
];

$errors = [];
$metrics = ['count', 'minutes', 'calories'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    foreach (array_keys($form) as $key) {
        $form[$key] = trim((string) ($_POST[$key] ?? ''));
    }

    $titleLength = mb_strlen($form['title'], 'UTF-8');
    if ($titleLength < 1 || $titleLength > 80) {
        $errors[] = '目標名稱需為 1 到 80 個字元。';
    }

    if (!in_array($form['metric'], $metrics, true)) {
        $errors[] = '請選擇有效的目標類型。';
    }

    if (!ctype_digit($form['target_value'])
        || (int) $form['target_value'] < 1
        || (int) $form['target_value'] > 1000000) {
        $errors[] = '目標值需為 1 到 1000000 的整數。';
    }

    if (!valid_date($form['start_date']) || !valid_date($form['end_date'])) {
        $errors[] = '請輸入有效的開始與結束日期。';
    } elseif ($form['start_date'] > $form['end_date']) {
        $errors[] = '開始日期不可晚於結束日期。';
    }

    if (!$errors) {
        $stmt = db()->prepare(
            'INSERT INTO goals (user_id, title, metric, target_value, start_date, end_date)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $userId,
            $form['title'],
            $form['metric'],
            (int) $form['target_value'],
            $form['start_date'],
            $form['end_date'],
        ]);

        flash('success', '目標已新增。');
        redirect('goals.php');
    }
}

$stmt = db()->prepare(
    'SELECT * FROM goals
     WHERE user_id = ?
     ORDER BY start_date DESC, id DESC'
);
$stmt->execute([$userId]);
$goals = $stmt->fetchAll();

$title  = '目標';
$active = 'goals';

require __DIR__ . '/includes/header.php';
?>

<h1>目標</h1>
<p class="muted">設定一段期間的運動目標，系統會自動計算目前進度。</p>

<?php if ($errors): ?>
    <ul class="error-list">
        <?php foreach ($errors as $error): ?>
            <li><?= e($error) ?></li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>

<div class="form-box">
    <form method="post" action="goals.php">
        <?= csrf_field() ?>

        <div class="field">
            <label for="title">目標名稱</label>
            <input type="text" id="title" name="title" value="<?= e($form['title']) ?>"
                   maxlength="80" placeholder="例如：本月運動 12 次" required>
        </div>

        <div class="field">
            <label for="metric">目標類型</label>
            <select id="metric" name="metric">
                <option value="count" <?= $form['metric'] === 'count' ? 'selected' : '' ?>>運動次數</option>
                <option value="minutes" <?= $form['metric'] === 'minutes' ? 'selected' : '' ?>>運動分鐘數</option>
                <option value="calories" <?= $form['metric'] === 'calories' ? 'selected' : '' ?>>消耗熱量</option>
            </select>
        </div>

        <div class="field">
            <label for="target_value">目標值</label>
            <input type="number" id="target_value" name="target_value" value="<?= e($form['target_value']) ?>"
                   min="1" max="1000000" required>
            <span class="hint">依目標類型填入次數、分鐘或大卡。</span>
        </div>

        <div class="field">
            <label for="start_date">開始日期</label>
            <input type="date" id="start_date" name="start_date" value="<?= e($form['start_date']) ?>" required>
        </div>

        <div class="field">
            <label for="end_date">結束日期</label>
            <input type="date" id="end_date" name="end_date" value="<?= e($form['end_date']) ?>" required>
        </div>

        <div class="form-actions">
            <button class="btn btn-primary" type="submit">新增目標</button>
        </div>
    </form>
</div>

<div class="panel">
    <div class="panel-head">
        <h2>我的目標</h2>
    </div>

    <?php if ($goals): ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>目標</th>
                        <th>期間</th>
                        <th>進度</th>
                        <th>操作</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($goals as $goal): ?>
                        <?php $progress = goal_progress($userId, $goal); ?>
                        <tr>
                            <td>
                                <?= e($goal['title']) ?><br>
                                <span class="hint">目標 <?= (int) $goal['target_value'] ?> <?= e(goal_metric_label($goal['metric'])) ?></span>
                            </td>
                            <td>
                                <?= e(date('Y/m/d', strtotime((string) $goal['start_date']))) ?>
                                ~
                                <?= e(date('Y/m/d', strtotime((string) $goal['end_date']))) ?>
                            </td>
                            <td>
                                <div class="bar-track">
                                    <div class="bar" style="width: <?= $progress['percent'] ?>%"></div>
                                </div>
                                <span class="hint">
                                    <?= $progress['value'] ?> / <?= $progress['target'] ?>
                                    <?= e(goal_metric_label($goal['metric'])) ?>
                                    （<?= $progress['percent'] ?>%）
                                </span>
                            </td>
                            <td class="actions-cell">
                                <form method="post" action="delete.php" class="inline-form">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="type" value="goal">
                                    <input type="hidden" name="id" value="<?= (int) $goal['id'] ?>">
                                    <button type="submit" class="btn-link"
                                            onclick="return confirm('確定要刪除這個目標嗎？');">刪除</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <p class="empty">還沒有設定目標。</p>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>

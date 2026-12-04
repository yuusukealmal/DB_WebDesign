<?php
declare(strict_types=1);

require_once __DIR__ . '/config/config.php';

$user   = require_login();
$userId = (int) $user['id'];

$form = [
    'record_date'  => date('Y-m-d'),
    'weight_kg'    => '',
    'body_fat_pct' => '',
    'notes'        => '',
];

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    foreach (array_keys($form) as $key) {
        $form[$key] = trim((string) ($_POST[$key] ?? ''));
    }

    if (!valid_date($form['record_date'])) {
        $errors[] = '請輸入有效的日期。';
    }

    $weight = null;
    if ($form['weight_kg'] !== '') {
        if (!preg_match('/^\d{1,3}(\.\d{1,2})?$/', $form['weight_kg'])
            || (float) $form['weight_kg'] < 1
            || (float) $form['weight_kg'] > 500) {
            $errors[] = '體重需為 1 到 500 的數字（最多兩位小數）。';
        } else {
            $weight = (float) $form['weight_kg'];
        }
    }

    $bodyFat = null;
    if ($form['body_fat_pct'] !== '') {
        if (!preg_match('/^\d{1,2}(\.\d{1,2})?$/', $form['body_fat_pct'])
            || (float) $form['body_fat_pct'] <= 0
            || (float) $form['body_fat_pct'] > 75) {
            $errors[] = '體脂率需為 0 到 75 的數字（最多兩位小數）。';
        } else {
            $bodyFat = (float) $form['body_fat_pct'];
        }
    }

    if ($weight === null && $bodyFat === null) {
        $errors[] = '請至少填寫體重或體脂率其中一項。';
    }

    if (mb_strlen($form['notes'], 'UTF-8') > 200) {
        $errors[] = '備註不可超過 200 個字元。';
    }

    if (!$errors) {
        $stmt = db()->prepare(
            'INSERT INTO body_metrics (user_id, record_date, weight_kg, body_fat_pct, notes)
             VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $userId,
            $form['record_date'],
            $weight,
            $bodyFat,
            $form['notes'] === '' ? null : $form['notes'],
        ]);

        flash('success', '身體數據已新增。');
        redirect('body.php');
    }
}

$stmt = db()->prepare(
    'SELECT * FROM body_metrics
     WHERE user_id = ?
     ORDER BY record_date DESC, id DESC'
);
$stmt->execute([$userId]);
$metrics = $stmt->fetchAll();

$title  = '身體數據';
$active = 'body';

require __DIR__ . '/includes/header.php';
?>

<h1>身體數據</h1>
<p class="muted">記錄體重與體脂率，觀察長期變化。</p>

<?php if ($errors): ?>
    <ul class="error-list">
        <?php foreach ($errors as $error): ?>
            <li><?= e($error) ?></li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>

<div class="form-box">
    <form method="post" action="body.php">
        <?= csrf_field() ?>

        <div class="field">
            <label for="record_date">日期</label>
            <input type="date" id="record_date" name="record_date" value="<?= e($form['record_date']) ?>" required>
        </div>

        <div class="field">
            <label for="weight_kg">體重（公斤，選填）</label>
            <input type="number" id="weight_kg" name="weight_kg" value="<?= e($form['weight_kg']) ?>"
                   min="1" max="500" step="0.01" placeholder="例如：65.5">
        </div>

        <div class="field">
            <label for="body_fat_pct">體脂率（%，選填）</label>
            <input type="number" id="body_fat_pct" name="body_fat_pct" value="<?= e($form['body_fat_pct']) ?>"
                   min="0.1" max="75" step="0.01" placeholder="例如：18.5">
        </div>

        <div class="field">
            <label for="notes">備註（選填）</label>
            <input type="text" id="notes" name="notes" value="<?= e($form['notes']) ?>" maxlength="200">
        </div>

        <div class="form-actions">
            <button class="btn btn-primary" type="submit">新增紀錄</button>
        </div>
    </form>
</div>

<div class="panel">
    <div class="panel-head">
        <h2>歷史紀錄</h2>
    </div>

    <?php if ($metrics): ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>日期</th>
                        <th>體重</th>
                        <th>體脂率</th>
                        <th>備註</th>
                        <th>操作</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($metrics as $row): ?>
                        <tr>
                            <td><?= e(date('Y/m/d', strtotime((string) $row['record_date']))) ?></td>
                            <td><?= $row['weight_kg'] !== null ? e(format_decimal($row['weight_kg'])) . ' kg' : '-' ?></td>
                            <td><?= $row['body_fat_pct'] !== null ? e(format_decimal($row['body_fat_pct'])) . ' %' : '-' ?></td>
                            <td><?= $row['notes'] !== null ? e($row['notes']) : '-' ?></td>
                            <td class="actions-cell">
                                <form method="post" action="delete.php" class="inline-form">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="type" value="metric">
                                    <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                                    <button type="submit" class="btn-link"
                                            onclick="return confirm('確定要刪除這筆身體數據嗎？');">刪除</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <p class="empty">還沒有身體數據。</p>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>

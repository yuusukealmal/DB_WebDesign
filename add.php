<?php
declare(strict_types=1);

require_once __DIR__ . '/config/config.php';

$user   = require_login();
$userId = (int) $user['id'];
$id     = (int) ($_GET['id'] ?? 0);
$record = null;

if ($id > 0) {
    $stmt = db()->prepare('SELECT * FROM workouts WHERE id = ? AND user_id = ? LIMIT 1');
    $stmt->execute([$id, $userId]);
    $record = $stmt->fetch();

    if (!$record) {
        flash('error', '找不到這筆紀錄。');
        redirect('records.php');
    }
}

$form = [
    'workout_date' => $record['workout_date'] ?? date('Y-m-d'),
    'exercise'     => $record['exercise'] ?? '',
    'duration_min' => $record ? (string) $record['duration_min'] : '',
    'calories'     => $record && $record['calories'] !== null ? (string) $record['calories'] : '',
    'notes'        => $record['notes'] ?? '',
];

$errors = [];

$exerciseOptions = exercise_options();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    foreach (array_keys($form) as $key) {
        $form[$key] = trim((string) ($_POST[$key] ?? ''));
    }

    if (!valid_date($form['workout_date'])) {
        $errors[] = '請輸入有效的日期。';
    }

    $exerciseLength = mb_strlen($form['exercise'], 'UTF-8');
    if ($exerciseLength < 1 || $exerciseLength > 80) {
        $errors[] = '運動名稱需為 1 到 80 個字元。';
    }

    if (!ctype_digit($form['duration_min']) || (int) $form['duration_min'] < 1 || (int) $form['duration_min'] > 1440) {
        $errors[] = '運動時間需為 1 到 1440 分鐘。';
    }

    if ($form['calories'] !== '' && (!ctype_digit($form['calories']) || (int) $form['calories'] > 20000)) {
        $errors[] = '熱量需為 0 到 20000 的整數。';
    }

    if (mb_strlen($form['notes'], 'UTF-8') > 500) {
        $errors[] = '備註不可超過 500 個字元。';
    }

    if (!$errors) {
        $calories   = $form['calories'] === '' ? null : (int) $form['calories'];
        $notes      = $form['notes'] === '' ? null : $form['notes'];
        $exerciseId = exercise_id_by_name($form['exercise']);

        if ($record === null) {
            $stmt = db()->prepare(
                'INSERT INTO workouts (user_id, exercise_id, workout_date, exercise, duration_min, calories, notes)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $userId,
                $exerciseId,
                $form['workout_date'],
                $form['exercise'],
                (int) $form['duration_min'],
                $calories,
                $notes,
            ]);
            flash('success', '紀錄已新增。');
        } else {
            $stmt = db()->prepare(
                'UPDATE workouts
                 SET exercise_id = ?, workout_date = ?, exercise = ?, duration_min = ?, calories = ?, notes = ?
                 WHERE id = ? AND user_id = ?'
            );
            $stmt->execute([
                $exerciseId,
                $form['workout_date'],
                $form['exercise'],
                (int) $form['duration_min'],
                $calories,
                $notes,
                $id,
                $userId,
            ]);
            flash('success', '紀錄已更新。');
        }

        redirect('records.php');
    }
}

$title  = $record ? '編輯紀錄' : '新增紀錄';
$active = 'records';

require __DIR__ . '/includes/header.php';
?>

<h1><?= $record ? '編輯紀錄' : '新增紀錄' ?></h1>
<p class="muted">填寫今天的運動內容。</p>

<?php if ($errors): ?>
    <ul class="error-list">
        <?php foreach ($errors as $error): ?>
            <li><?= e($error) ?></li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>

<div class="form-box">
    <form method="post" action="add.php<?= $record ? '?id=' . (int) $record['id'] : '' ?>">
        <?= csrf_field() ?>

        <div class="field">
            <label for="workout_date">日期</label>
            <input type="date" id="workout_date" name="workout_date" value="<?= e($form['workout_date']) ?>" required>
        </div>

        <div class="field">
            <label for="exercise">運動名稱</label>
            <input type="text" id="exercise" name="exercise" value="<?= e($form['exercise']) ?>"
                   list="exercise-options" maxlength="80" placeholder="例如：跑步、深蹲、游泳" required>
            <datalist id="exercise-options">
                <?php foreach ($exerciseOptions as $option): ?>
                    <option value="<?= e($option['name']) ?>"><?= e($option['category']) ?></option>
                <?php endforeach; ?>
            </datalist>
            <span class="hint">可從清單選擇，也可以自行輸入。</span>
        </div>

        <div class="field">
            <label for="duration_min">時間（分鐘）</label>
            <input type="number" id="duration_min" name="duration_min" value="<?= e($form['duration_min']) ?>"
                   min="1" max="1440" required>
        </div>

        <div class="field">
            <label for="calories">消耗熱量（大卡，選填）</label>
            <input type="number" id="calories" name="calories" value="<?= e($form['calories']) ?>"
                   min="0" max="20000">
        </div>

        <div class="field">
            <label for="notes">備註（選填）</label>
            <textarea id="notes" name="notes" maxlength="500"><?= e($form['notes']) ?></textarea>
        </div>

        <div class="form-actions">
            <button class="btn btn-primary" type="submit">儲存</button>
            <a class="btn" href="records.php">取消</a>
        </div>
    </form>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>

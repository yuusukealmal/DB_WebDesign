<?php
declare(strict_types=1);

require_once __DIR__ . '/config/config.php';

$user   = require_login();
$userId = (int) $user['id'];

$stmt = db()->prepare(
    'SELECT COUNT(*) AS total,
            COALESCE(SUM(duration_min), 0) AS minutes,
            COALESCE(SUM(calories), 0) AS calories
     FROM workouts
     WHERE user_id = ?'
);
$stmt->execute([$userId]);
$totals = $stmt->fetch();

$stmt = db()->prepare(
    'SELECT * FROM workouts
     WHERE user_id = ?
     ORDER BY workout_date DESC, id DESC
     LIMIT 5'
);
$stmt->execute([$userId]);
$recent = $stmt->fetchAll();

$title  = '首頁';
$active = 'home';

require __DIR__ . '/includes/header.php';
?>

<h1>你好，<?= e($user['name']) ?></h1>
<p class="muted">記錄今天的運動，慢慢累積成果。</p>

<div class="actions">
    <a class="btn btn-primary" href="add.php">新增運動紀錄</a>
</div>

<div class="grid-3">
    <div class="box">
        <span>總訓練次數</span>
        <strong><?= (int) $totals['total'] ?> 次</strong>
    </div>
    <div class="box">
        <span>總訓練時間</span>
        <strong><?= (int) $totals['minutes'] ?> 分鐘</strong>
    </div>
    <div class="box">
        <span>總消耗熱量</span>
        <strong><?= (int) $totals['calories'] ?> 大卡</strong>
    </div>
</div>

<div class="panel">
    <div class="panel-head">
        <h2>最近的紀錄</h2>
        <a href="records.php">查看全部</a>
    </div>

    <?php if ($recent): ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>日期</th>
                        <th>運動</th>
                        <th>時間</th>
                        <th>熱量</th>
                        <th>操作</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recent as $row): ?>
                        <tr>
                            <td><?= e(date('Y/m/d', strtotime((string) $row['workout_date']))) ?></td>
                            <td><?= e($row['exercise']) ?></td>
                            <td><?= (int) $row['duration_min'] ?> 分鐘</td>
                            <td><?= $row['calories'] !== null ? (int) $row['calories'] . ' 大卡' : '-' ?></td>
                            <td class="actions-cell">
                                <a href="add.php?id=<?= (int) $row['id'] ?>">編輯</a>
                                <form method="post" action="delete.php" class="inline-form">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                                    <button type="submit" class="btn-link"
                                            onclick="return confirm('確定要刪除這筆紀錄嗎？');">刪除</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <p class="empty">還沒有運動紀錄，先新增一筆吧。</p>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>

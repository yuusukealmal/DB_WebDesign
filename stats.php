<?php
declare(strict_types=1);

require_once __DIR__ . '/config/config.php';

$user   = require_login();
$userId = (int) $user['id'];

/* 總計 */
$stmt = db()->prepare(
    'SELECT COUNT(*) AS total,
            COALESCE(SUM(duration_min), 0) AS minutes,
            COALESCE(SUM(calories), 0) AS calories
     FROM workouts
     WHERE user_id = ?'
);
$stmt->execute([$userId]);
$totals = $stmt->fetch();

/* 近 7 天 */
$start = date('Y-m-d', strtotime('-6 days'));

$stmt = db()->prepare(
    'SELECT workout_date,
            COUNT(*) AS count,
            SUM(duration_min) AS minutes,
            COALESCE(SUM(calories), 0) AS calories
     FROM workouts
     WHERE user_id = ? AND workout_date BETWEEN ? AND ?
     GROUP BY workout_date'
);
$stmt->execute([$userId, $start, date('Y-m-d')]);

$byDate = [];
foreach ($stmt->fetchAll() as $row) {
    $byDate[$row['workout_date']] = $row;
}

$days = [];
for ($i = 6; $i >= 0; $i--) {
    $date = new DateTimeImmutable("-{$i} days");
    $key  = $date->format('Y-m-d');
    $days[$key] = [
        'label'    => $date->format('n/j'),
        'count'    => isset($byDate[$key]) ? (int) $byDate[$key]['count'] : 0,
        'minutes'  => isset($byDate[$key]) ? (int) $byDate[$key]['minutes'] : 0,
        'calories' => isset($byDate[$key]) ? (int) $byDate[$key]['calories'] : 0,
    ];
}

$maxMinutes = max(1, max(array_column($days, 'minutes')));

/* 各運動統計 */
$stmt = db()->prepare(
    'SELECT exercise,
            COUNT(*) AS count,
            SUM(duration_min) AS minutes,
            COALESCE(SUM(calories), 0) AS calories
     FROM workouts
     WHERE user_id = ?
     GROUP BY exercise
     ORDER BY count DESC, minutes DESC'
);
$stmt->execute([$userId]);
$byExercise = $stmt->fetchAll();

$title  = '數據追蹤';
$active = 'stats';

require __DIR__ . '/includes/header.php';
?>

<h1>數據追蹤</h1>
<p class="muted">看看自己的運動累積情況。</p>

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
        <h2>近 7 天</h2>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>日期</th>
                    <th>次數</th>
                    <th>時間</th>
                    <th>熱量</th>
                    <th>訓練量</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($days as $day): ?>
                    <tr>
                        <td><?= e($day['label']) ?></td>
                        <td><?= $day['count'] ?> 次</td>
                        <td><?= $day['minutes'] ?> 分鐘</td>
                        <td><?= $day['calories'] ?> 大卡</td>
                        <td>
                            <div class="bar-track">
                                <div class="bar" style="width: <?= $day['minutes'] > 0 ? (int) round($day['minutes'] / $maxMinutes * 100) : 0 ?>%"></div>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="panel">
    <div class="panel-head">
        <h2>各運動統計</h2>
    </div>

    <?php if ($byExercise): ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>運動</th>
                        <th>次數</th>
                        <th>總時間</th>
                        <th>總熱量</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($byExercise as $row): ?>
                        <tr>
                            <td><?= e($row['exercise']) ?></td>
                            <td><?= (int) $row['count'] ?> 次</td>
                            <td><?= (int) $row['minutes'] ?> 分鐘</td>
                            <td><?= (int) $row['calories'] ?> 大卡</td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <p class="empty">還沒有資料可以統計。</p>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>

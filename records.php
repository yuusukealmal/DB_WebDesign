<?php
declare(strict_types=1);

require_once __DIR__ . '/config/config.php';

$user   = require_login();
$userId = (int) $user['id'];

$stmt = db()->prepare(
    'SELECT * FROM workouts
     WHERE user_id = ?
     ORDER BY workout_date DESC, id DESC'
);
$stmt->execute([$userId]);
$workouts = $stmt->fetchAll();

$title  = '我的紀錄';
$active = 'records';

require __DIR__ . '/includes/header.php';
?>

<div class="panel-head">
    <div>
        <h1>我的紀錄</h1>
        <p class="muted">共 <?= count($workouts) ?> 筆紀錄</p>
    </div>
    <a class="btn btn-primary" href="add.php">新增紀錄</a>
</div>

<div class="panel">
    <?php if ($workouts): ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>日期</th>
                        <th>運動</th>
                        <th>時間</th>
                        <th>熱量</th>
                        <th>備註</th>
                        <th>操作</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($workouts as $row): ?>
                        <tr>
                            <td><?= e(date('Y/m/d', strtotime((string) $row['workout_date']))) ?></td>
                            <td><?= e($row['exercise']) ?></td>
                            <td><?= (int) $row['duration_min'] ?> 分鐘</td>
                            <td><?= $row['calories'] !== null ? (int) $row['calories'] . ' 大卡' : '-' ?></td>
                            <td><?= $row['notes'] !== null ? e($row['notes']) : '-' ?></td>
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
        <p class="empty">還沒有運動紀錄。</p>
        <p style="text-align:center"><a class="btn btn-primary" href="add.php">新增第一筆紀錄</a></p>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>

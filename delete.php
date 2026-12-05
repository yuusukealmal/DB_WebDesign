<?php
declare(strict_types=1);

require_once __DIR__ . '/config/config.php';

$user = require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('records.php');
}

verify_csrf();

$id   = (int) ($_POST['id'] ?? 0);
$type = (string) ($_POST['type'] ?? 'workout');

if ($id > 0) {
    if ($type === 'goal') {
        $stmt = db()->prepare('DELETE FROM goals WHERE id = ? AND user_id = ?');
        $stmt->execute([$id, (int) $user['id']]);
        flash('success', '目標已刪除。');
        redirect('goals.php');
    }

    if ($type === 'metric') {
        $stmt = db()->prepare('DELETE FROM body_metrics WHERE id = ? AND user_id = ?');
        $stmt->execute([$id, (int) $user['id']]);
        flash('success', '身體數據已刪除。');
        redirect('body.php');
    }

    if ($type === 'water') {
        $stmt = db()->prepare('DELETE FROM water_logs WHERE id = ? AND user_id = ?');
        $stmt->execute([$id, (int) $user['id']]);
        flash('success', '喝水紀錄已刪除。');
        redirect('health.php');
    }

    if ($type === 'sleep') {
        $stmt = db()->prepare('DELETE FROM sleep_logs WHERE id = ? AND user_id = ?');
        $stmt->execute([$id, (int) $user['id']]);
        flash('success', '睡眠紀錄已刪除。');
        redirect('health.php');
    }

    if ($type === 'reminder') {
        $stmt = db()->prepare('DELETE FROM reminders WHERE id = ? AND user_id = ?');
        $stmt->execute([$id, (int) $user['id']]);
        flash('success', '提醒已刪除。');
        redirect('health.php');
    }

    $stmt = db()->prepare('DELETE FROM workouts WHERE id = ? AND user_id = ?');
    $stmt->execute([$id, (int) $user['id']]);
    flash('success', '紀錄已刪除。');
}

redirect('records.php');

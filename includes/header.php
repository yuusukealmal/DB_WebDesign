<?php
$user    = current_user();
$title   = $title ?? '運動紀錄';
$active  = $active ?? '';
$flashes = flashes();
?>
<!DOCTYPE html>
<html lang="zh-Hant">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> - 運動紀錄系統</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <script>
        // 在畫面繪製前先套用主題，避免重新整理時閃一下白底
        (function () {
            var saved = null;
            try { saved = localStorage.getItem('theme'); } catch (e) {}
            var dark = saved ? saved === 'dark' : window.matchMedia('(prefers-color-scheme: dark)').matches;
            if (dark) {
                document.documentElement.setAttribute('data-theme', 'dark');
            }
        })();
    </script>
</head>
<body>
<header class="site-header">
    <div class="container header-inner">
        <a class="logo" href="index.php">運動紀錄系統</a>

        <div class="header-right">
            <?php if ($user): ?>
                <nav class="nav">
                    <a class="<?= $active === 'home' ? 'active' : '' ?>" href="index.php">首頁</a>
                    <a class="<?= $active === 'records' ? 'active' : '' ?>" href="records.php">我的紀錄</a>
                    <a class="<?= $active === 'stats' ? 'active' : '' ?>" href="stats.php">數據追蹤</a>
                    <a class="<?= $active === 'goals' ? 'active' : '' ?>" href="goals.php">目標</a>
                    <a class="<?= $active === 'body' ? 'active' : '' ?>" href="body.php">身體數據</a>
                    <a class="<?= $active === 'health' ? 'active' : '' ?>" href="health.php">健康日誌</a>
                    <span class="nav-user"><?= e($user['name']) ?></span>
                    <form method="post" action="logout.php" class="inline-form">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn-link">登出</button>
                    </form>
                </nav>
            <?php endif; ?>

            <button type="button" class="theme-toggle" id="theme-toggle"
                    aria-label="切換深色模式" title="切換深色模式">🌙</button>
        </div>
    </div>
</header>

<main class="container">
    <?php foreach ($flashes as $item): ?>
        <div class="flash flash-<?= e($item['type']) ?>"><?= e($item['message']) ?></div>
    <?php endforeach; ?>

<?php
declare(strict_types=1);

require_once __DIR__ . '/config/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('index.php');
}

verify_csrf();

$_SESSION = [];
session_destroy();

session_start();
session_regenerate_id(true);

flash('success', '已登出。');
redirect('login.php');

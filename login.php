<?php
declare(strict_types=1);

require_once __DIR__ . '/config/config.php';

if (current_user()) {
    redirect('index.php');
}

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $email    = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if ($email === '' || $password === '') {
        $error = '請輸入電子郵件與密碼。';
    } else {
        $stmt = db()->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $account = $stmt->fetch();

        if ($account && password_verify($password, (string) $account['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int) $account['id'];

            $stmt = db()->prepare(
                'INSERT INTO login_logs (user_id, ip, user_agent, logged_in_at)
                 VALUES (?, ?, ?, ?)'
            );
            $stmt->execute([
                (int) $account['id'],
                $_SERVER['REMOTE_ADDR'] ?? '',
                mb_substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255, 'UTF-8'),
                date('Y-m-d H:i:s'),
            ]);

            flash('success', '登入成功。');
            redirect('index.php');
        }

        $error = '電子郵件或密碼不正確。';
    }
}

$title = '登入';

require __DIR__ . '/includes/header.php';
?>

<div class="auth-box">
    <h1>登入</h1>
    <p class="muted">登入後開始記錄你的運動。</p>

    <?php if ($error !== ''): ?>
        <div class="flash flash-error"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="post" action="login.php">
        <?= csrf_field() ?>

        <div class="field">
            <label for="email">電子郵件</label>
            <input type="email" id="email" name="email" value="<?= e($email) ?>" required autofocus>
        </div>

        <div class="field">
            <label for="password">密碼</label>
            <input type="password" id="password" name="password" required>
        </div>

        <button class="btn btn-primary btn-block" type="submit">登入</button>
    </form>

    <p class="auth-switch">還沒有帳號？<a href="register.php">註冊</a></p>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>

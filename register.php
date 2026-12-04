<?php
declare(strict_types=1);

require_once __DIR__ . '/config/config.php';

if (current_user()) {
    redirect('index.php');
}

$errors = [];
$name   = '';
$email  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $name            = trim((string) ($_POST['name'] ?? ''));
    $email           = trim((string) ($_POST['email'] ?? ''));
    $password        = (string) ($_POST['password'] ?? '');
    $passwordConfirm = (string) ($_POST['password_confirm'] ?? '');

    if (mb_strlen($name, 'UTF-8') < 2) {
        $errors[] = '姓名至少需要 2 個字元。';
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = '請輸入有效的電子郵件。';
    }

    if (strlen($password) < 6) {
        $errors[] = '密碼至少需要 6 個字元。';
    }

    if ($password !== $passwordConfirm) {
        $errors[] = '兩次輸入的密碼不一致。';
    }

    if (!$errors) {
        $stmt = db()->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);

        if ($stmt->fetch()) {
            $errors[] = '這個電子郵件已經註冊過了。';
        }
    }

    if (!$errors) {
        $stmt = db()->prepare('INSERT INTO users (name, email, password_hash) VALUES (?, ?, ?)');
        $stmt->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT)]);

        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) db()->lastInsertId();
        flash('success', '註冊成功，開始記錄運動吧。');
        redirect('index.php');
    }
}

$title = '註冊';

require __DIR__ . '/includes/header.php';
?>

<div class="auth-box">
    <h1>註冊</h1>
    <p class="muted">建立帳號，開始記錄你的運動。</p>

    <?php if ($errors): ?>
        <ul class="error-list">
            <?php foreach ($errors as $error): ?>
                <li><?= e($error) ?></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <form method="post" action="register.php">
        <?= csrf_field() ?>

        <div class="field">
            <label for="name">姓名</label>
            <input type="text" id="name" name="name" value="<?= e($name) ?>" maxlength="60" required>
        </div>

        <div class="field">
            <label for="email">電子郵件</label>
            <input type="email" id="email" name="email" value="<?= e($email) ?>" required>
        </div>

        <div class="field">
            <label for="password">密碼</label>
            <input type="password" id="password" name="password" required>
            <span class="hint">至少 6 個字元。</span>
        </div>

        <div class="field">
            <label for="password_confirm">確認密碼</label>
            <input type="password" id="password_confirm" name="password_confirm" required>
        </div>

        <button class="btn btn-primary btn-block" type="submit">註冊</button>
    </form>

    <p class="auth-switch">已經有帳號？<a href="login.php">登入</a></p>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>

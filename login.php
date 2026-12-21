<?php
require __DIR__ . '/includes/bootstrap.php';
if (current_user()) redirect('index.php');

$error = '';
$email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $email = strtolower(trim($_POST['email'] ?? ''));
    $pass  = $_POST['password'] ?? '';
    $lock  = $_SESSION['lock_until'] ?? 0;
    if ($lock > time()) {
        $error = 'Too many attempts. Try again in ' . ($lock - time()) . ' seconds.';
    } else {
        $st = db()->prepare('SELECT id, password_hash FROM users WHERE email = ?');
        $st->execute([$email]);
        $row = $st->fetch();
        if ($row && password_verify($pass, $row['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['uid'] = (int)$row['id'];
            unset($_SESSION['fails'], $_SESSION['lock_until']);
            $to = $_SESSION['after_login'] ?? 'index.php';
            unset($_SESSION['after_login']);
            redirect($to);
        }
        $_SESSION['fails'] = ($_SESSION['fails'] ?? 0) + 1;
        if ($_SESSION['fails'] >= 5) {
            $_SESSION['lock_until'] = time() + 30;
            $_SESSION['fails'] = 0;
        }
        $error = 'Incorrect email or password.';
    }
}
$title = 'Sign in';
$bg = 'auth';
include __DIR__ . '/includes/header.php';
?>
<div class="auth-card">
  <h1>Welcome back</h1>
  <p class="muted">Sign in to book your next movie.</p>
  <?php if ($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>
  <form method="post" action="login.php">
    <?= csrf_field() ?>
    <label>Email<input type="email" name="email" value="<?= e($email) ?>" required></label>
    <label>Password<input type="password" name="password" required></label>
    <button class="btn big full" type="submit">Sign in</button>
  </form>
  <p class="center muted">New here? <a href="register.php">Create an account</a></p>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>

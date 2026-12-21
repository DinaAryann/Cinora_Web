<?php
require __DIR__ . '/includes/bootstrap.php';
if (current_user()) redirect('index.php');

$cities = ['Sulaymaniyah', 'Erbil', 'Duhok', 'Kirkuk', 'Halabja'];
$errors = [];
$in = ['name' => '', 'email' => '', 'city' => 'Sulaymaniyah'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $in['name']  = trim($_POST['name'] ?? '');
    $in['email'] = strtolower(trim($_POST['email'] ?? ''));
    $in['city']  = in_array($_POST['city'] ?? '', $cities, true) ? $_POST['city'] : 'Sulaymaniyah';
    $pass  = $_POST['password'] ?? '';
    $pass2 = $_POST['confirm'] ?? '';

    if (mb_strlen($in['name']) < 2) $errors[] = 'Enter your full name.';
    if (!filter_var($in['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Enter a valid email address.';
    if ($p = valid_password($pass)) $errors[] = $p;
    if ($pass !== $pass2) $errors[] = 'The two passwords do not match.';
    if (empty($_POST['agree'])) $errors[] = 'Please accept the Terms and Privacy Policy.';

    if (!$errors) {
        $chk = db()->prepare('SELECT 1 FROM users WHERE email = ?');
        $chk->execute([$in['email']]);
        if ($chk->fetch()) {
            $errors[] = 'An account with this email already exists.';
        } else {
            $ins = db()->prepare('INSERT INTO users (name, email, password_hash, city) VALUES (?,?,?,?)');
            $ins->execute([$in['name'], $in['email'], password_hash($pass, PASSWORD_DEFAULT), $in['city']]);
            session_regenerate_id(true);
            $_SESSION['uid'] = (int)db()->lastInsertId();
            flash('Welcome to Cinora, ' . $in['name'] . '!');
            redirect('index.php');
        }
    }
}
$title = 'Sign up';
$bg = 'auth';
include __DIR__ . '/includes/header.php';
?>
<div class="auth-card">
  <h1>Create account</h1>
  <p class="muted">Join Cinora and start booking.</p>
  <?php foreach ($errors as $er): ?><div class="alert error"><?= e($er) ?></div><?php endforeach; ?>
  <form method="post" action="register.php">
    <?= csrf_field() ?>
    <label>Full name<input type="text" name="name" value="<?= e($in['name']) ?>" required></label>
    <label>Email<input type="email" name="email" value="<?= e($in['email']) ?>" required></label>
    <label>City
      <select name="city"><?php foreach ($cities as $c): ?><option <?= $in['city'] === $c ? 'selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?></select>
    </label>
    <label>Password<input type="password" name="password" required></label>
    <small class="muted">At least 8 characters with a letter and a number.</small>
    <label>Confirm password<input type="password" name="confirm" required></label>
    <label class="check"><input type="checkbox" name="agree" value="1"> I agree to the Terms &amp; Privacy Policy</label>
    <button class="btn big full" type="submit">Sign up</button>
  </form>
  <p class="center muted">Already have an account? <a href="login.php">Sign in</a></p>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>

<?php
require_once __DIR__ . '/../config/bootstrap.php';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $stmt = $pdo->prepare("SELECT u.user_id,u.full_name,u.email,u.password_hash,u.account_status,r.role_name FROM users u JOIN roles r ON r.role_id=u.role_id WHERE u.email=? LIMIT 1");
    $stmt->execute([strtolower(trim($_POST['email'] ?? ''))]);
    $u = $stmt->fetch();
    if ($u && $u['account_status']==='active' && password_verify($_POST['password'] ?? '', $u['password_hash'])) {
        session_regenerate_id(true);
        unset($u['password_hash']);
        $_SESSION['user'] = $u;
        redirect('/LifeConnect/index.php');
    }
    $error = 'Invalid credentials or inactive account.';
}
page_start('Sign in');
if ($error) echo '<div class="alert error">'.e($error).'</div>';
?>
<form method="post" class="form-card">
<input type="hidden" name="csrf" value="<?=e(csrf_token())?>">
<?php input('email','Email','email'); input('password','Password','password'); ?>
<button class="btn" type="submit">Sign in</button>
<p>New donor or hospital? <a href="register.php">Register here</a>.</p>
</form>
<?php page_end(); ?>

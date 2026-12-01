<?php
require_once __DIR__ . '/../config/bootstrap.php';
if (current_user()) redirect('/LifeConnect/index.php');
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name = trim($_POST['full_name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $roleName = $_POST['role'] ?? 'donor';
    if (!in_array($roleName, ['donor','hospital'], true)) $roleName = 'donor';
    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 8) {
        $error = 'Enter a name, valid email and password of at least 8 characters.';
    } else {
        try {
            $pdo->beginTransaction();
            $r = $pdo->prepare('SELECT role_id FROM roles WHERE role_name=?');
            $r->execute([$roleName]); $roleId = $r->fetchColumn();
            $s = $pdo->prepare('INSERT INTO users (role_id, full_name, email, phone, password_hash) VALUES (?, ?, ?, ?, ?)');
            $s->execute([$roleId, $name, $email, $phone, password_hash($password, PASSWORD_DEFAULT)]);
            $uid = (int)$pdo->lastInsertId();
            if ($roleName === 'donor') {
                $groupId = (int)($_POST['blood_group_id'] ?? 0);
                $s = $pdo->prepare('INSERT INTO donors (user_id,blood_group_id,city,state) VALUES (?,?,?,?)');
                $s->execute([$uid, $groupId, trim($_POST['city'] ?? ''), trim($_POST['state'] ?? '')]);
            } else {
                $s = $pdo->prepare("INSERT INTO hospitals (user_id,hospital_name,address,city,state) VALUES (?,?,?,?,?)");
                $s->execute([$uid, trim($_POST['hospital_name'] ?? $name), trim($_POST['address'] ?? ''), trim($_POST['city'] ?? ''), trim($_POST['state'] ?? '')]);
            }
            $pdo->commit();
            flash('Account created. You can now sign in.');
            redirect('/LifeConnect/auth/login.php');
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $error = 'Registration failed. The email may already be registered, or required details are missing.';
        }
    }
}
$groups = $pdo->query('SELECT blood_group_id,group_code FROM blood_groups ORDER BY blood_group_id')->fetchAll();
page_start('Create an account');
require __DIR__ . '/../includes/nav.php';
if ($error) echo '<div class="alert error">'.e($error).'</div>';
?>
<form method="post" class="form-card">
<input type="hidden" name="csrf" value="<?=e(csrf_token())?>">
<label>Account type<select name="role" id="role" onchange="toggleRoleFields()"><option value="donor">Donor</option><option value="hospital">Hospital</option></select></label>
<?php input('full_name','Full name'); input('email','Email','email'); input('phone','Phone'); input('password','Password (minimum 8 characters)','password'); ?>
<div id="donor-fields">
<label>Blood group<select name="blood_group_id"><?php foreach($groups as $g): ?><option value="<?=$g['blood_group_id']?>"><?=e($g['group_code'])?></option><?php endforeach; ?></select></label>
</div>
<div id="hospital-fields" hidden>
<?php input('hospital_name','Hospital name'); input('address','Hospital address'); ?>
</div>
<?php input('city','City'); input('state','State'); ?>
<button class="btn" type="submit">Register</button>
</form>
<script>
function toggleRoleFields(){const h=document.getElementById('role').value==='hospital';document.getElementById('hospital-fields').hidden=!h;document.getElementById('donor-fields').hidden=h;}
</script>
<?php page_end(); ?>

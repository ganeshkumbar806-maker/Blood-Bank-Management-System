<?php
require_once __DIR__ . '/config/bootstrap.php';
$count = (int)$pdo->query("SELECT COUNT(*) FROM users u JOIN roles r ON r.role_id=u.role_id WHERE r.role_name='admin'")->fetchColumn();
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $count === 0) {
    verify_csrf();
    $name=trim($_POST['name'] ?? ''); $email=strtolower(trim($_POST['email'] ?? '')); $pw=$_POST['password'] ?? '';
    if ($name && filter_var($email,FILTER_VALIDATE_EMAIL) && strlen($pw)>=12) {
        $roleId=(int)$pdo->query("SELECT role_id FROM roles WHERE role_name='admin'")->fetchColumn();
        $s=$pdo->prepare("INSERT INTO users(role_id,full_name,email,password_hash) VALUES(?,?,?,?)");
        $s->execute([$roleId,$name,$email,password_hash($pw,PASSWORD_DEFAULT)]);
        $message='Administrator created. Delete setup_admin.php now for security.';
        $count=1;
    } else $message='Provide a name, valid email and password of at least 12 characters.';
}
page_start('Create first administrator');
if ($count) echo '<div class="alert success">An administrator account already exists. Delete this setup file after setup.</div>';
else {
 if ($message) echo '<div class="alert error">'.e($message).'</div>';
 echo '<form method="post" class="form-card"><input type="hidden" name="csrf" value="'.e(csrf_token()).'">';
 input('name','Administrator name'); input('email','Administrator email','email'); input('password','Strong password (12+ characters)','password');
 echo '<button class="btn">Create administrator</button></form>';
}
page_end();
?>

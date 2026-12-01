<?php
require_once __DIR__ . '/../config/bootstrap.php'; require_role('donor');
$s=$pdo->prepare('SELECT d.*,u.full_name,u.email,u.phone,bg.group_code FROM donors d JOIN users u ON u.user_id=d.user_id JOIN blood_groups bg ON bg.blood_group_id=d.blood_group_id WHERE d.user_id=?');
$s->execute([current_user()['user_id']]); $d=$s->fetch();
if($_SERVER['REQUEST_METHOD']==='POST'){verify_csrf(); $phone=trim($_POST['phone']??'');$address=trim($_POST['address']??'');$city=trim($_POST['city']??'');$state=trim($_POST['state']??'');
 $pdo->beginTransaction();$pdo->prepare('UPDATE users SET phone=? WHERE user_id=?')->execute([$phone,current_user()['user_id']]);$pdo->prepare('UPDATE donors SET address=?,city=?,state=? WHERE donor_id=?')->execute([$address,$city,$state,$d['donor_id']]);$pdo->commit();flash('Profile updated.');redirect('/LifeConnect/donor/profile.php');}
page_start('My donor profile');require __DIR__ . '/../includes/nav.php';
echo '<form method="post" class="form-card"><input type="hidden" name="csrf" value="'.e(csrf_token()).'"><p><b>Name:</b> '.e($d['full_name']).'</p><p><b>Email:</b> '.e($d['email']).'</p><p><b>Blood group:</b> '.e($d['group_code']).'</p>';
input('phone','Phone','text','', $d['phone']??'');input('address','Address','text','', $d['address']??'');input('city','City','text','', $d['city']??'');input('state','State','text','', $d['state']??'');
echo '<button class="btn">Save profile</button></form>';page_end();

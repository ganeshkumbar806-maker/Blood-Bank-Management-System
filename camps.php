<?php
require_once __DIR__ . '/../config/bootstrap.php';require_role('donor');
$s=$pdo->prepare('SELECT donor_id FROM donors WHERE user_id=?');$s->execute([current_user()['user_id']]);$donorId=(int)$s->fetchColumn();
if($_SERVER['REQUEST_METHOD']==='POST'){verify_csrf();$camp=(int)$_POST['camp_id'];try{$s=$pdo->prepare("INSERT INTO camp_registrations(camp_id,donor_id) VALUES(?,?)");$s->execute([$camp,$donorId]);flash('Registered for camp.');}catch(Throwable $e){flash('Could not register. You may already be registered.','error');}redirect('/LifeConnect/donor/camps.php');}
page_start('Donation camps');require __DIR__ . '/../includes/nav.php';
$rows=$pdo->query("SELECT * FROM donation_camps WHERE camp_status IN ('planned','open') AND end_at >= NOW() ORDER BY start_at")->fetchAll();
echo '<div class="grid two">';
foreach($rows as $r){echo '<article class="card"><h2>'.e($r['camp_name']).'</h2><p>'.e($r['venue']).' · '.e($r['city']).'</p><p>'.e($r['start_at']).' – '.e($r['end_at']).'</p><form method="post"><input type="hidden" name="csrf" value="'.e(csrf_token()).'"><input type="hidden" name="camp_id" value="'.(int)$r['camp_id'].'"><button class="btn">Register</button></form></article>';}
echo '</div>';page_end();

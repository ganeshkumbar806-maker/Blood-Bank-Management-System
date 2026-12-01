<?php
require_once __DIR__ . '/../config/bootstrap.php'; require_role('admin');
if ($_SERVER['REQUEST_METHOD']==='POST') { verify_csrf(); $id=(int)$_POST['hospital_id']; $st=$_POST['verification_status']; if(in_array($st,['pending','verified','rejected'],true)){ $s=$pdo->prepare('UPDATE hospitals SET verification_status=? WHERE hospital_id=?'); $s->execute([$st,$id]); log_action($pdo,'Changed hospital verification','hospitals',$id); flash('Hospital status updated.'); } redirect('/LifeConnect/admin/hospitals.php');}
page_start('Hospital management'); require __DIR__ . '/../includes/nav.php';
$rows=$pdo->query('SELECT h.*,u.email,u.phone FROM hospitals h JOIN users u ON u.user_id=h.user_id ORDER BY h.hospital_name')->fetchAll();
echo '<div class="card table-wrap"><table><tr><th>Hospital</th><th>City</th><th>Email</th><th>Verification</th><th>Update</th></tr>';
foreach($rows as $r){echo '<tr><td>'.e($r['hospital_name']).'</td><td>'.e($r['city']).'</td><td>'.e($r['email']).'</td><td>'.e($r['verification_status']).'</td><td><form method="post" class="inline"><input type="hidden" name="csrf" value="'.e(csrf_token()).'"><input type="hidden" name="hospital_id" value="'.(int)$r['hospital_id'].'"><select name="verification_status"><option>pending</option><option>verified</option><option>rejected</option></select><button class="btn small">Save</button></form></td></tr>';}
echo '</table></div>'; page_end();

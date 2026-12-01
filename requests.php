<?php
require_once __DIR__ . '/../config/bootstrap.php'; require_role('admin');
if ($_SERVER['REQUEST_METHOD']==='POST') {
 verify_csrf(); $id=(int)($_POST['request_id']??0); $status=$_POST['request_status']??'under_review'; $notes=trim($_POST['review_notes']??'');
 if(in_array($status,['under_review','approved','rejected','cancelled'],true)){
  $s=$pdo->prepare('UPDATE blood_requests SET request_status=?,reviewed_by=?,reviewed_at=NOW(),review_notes=? WHERE request_id=?');
  $s->execute([$status,(int)current_user()['user_id'],$notes,$id]); log_action($pdo,'Reviewed blood request','blood_requests',$id); flash('Request updated.');
 }
 redirect('/LifeConnect/admin/requests.php');
}
page_start('Hospital blood requests'); require __DIR__ . '/../includes/nav.php';
$rows=$pdo->query("SELECT br.*,h.hospital_name FROM blood_requests br JOIN hospitals h ON h.hospital_id=br.hospital_id ORDER BY FIELD(br.priority,'emergency','urgent','routine'),br.request_datetime DESC")->fetchAll();
echo '<div class="card table-wrap"><table><tr><th>Request</th><th>Hospital</th><th>Required by</th><th>Priority</th><th>Status</th><th>Review</th></tr>';
foreach($rows as $r){
 echo '<tr><td>#'.(int)$r['request_id'].'</td><td>'.e($r['hospital_name']).'</td><td>'.e($r['required_by']).'</td><td>'.e($r['priority']).'</td><td>'.e($r['request_status']).'</td><td><form method="post" class="stack compact"><input type="hidden" name="csrf" value="'.e(csrf_token()).'"><input type="hidden" name="request_id" value="'.(int)$r['request_id'].'"><select name="request_status"><option>under_review</option><option>approved</option><option>rejected</option><option>cancelled</option></select><input name="review_notes" placeholder="Review note"><button class="btn small">Update</button></form></td></tr>';
}
echo '</table></div>'; page_end();

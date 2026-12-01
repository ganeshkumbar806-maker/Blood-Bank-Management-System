<?php
require_once __DIR__ . '/../config/bootstrap.php';require_role('hospital');
$s=$pdo->prepare('SELECT hospital_id,verification_status FROM hospitals WHERE user_id=?');$s->execute([current_user()['user_id']]);$hospital=$s->fetch();
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();
 if($hospital['verification_status']!=='verified'){flash('Your hospital account must be verified before submitting requests.','error');redirect('/LifeConnect/hospital/create_request.php');}
 $required=$_POST['required_by']??'';$priority=$_POST['priority']??'routine';$group=(int)($_POST['blood_group_id']??0);$component=(int)($_POST['component_id']??0);$qty=(int)($_POST['quantity_units']??0);
 if($required && $group && $component && $qty>0 && in_array($priority,['routine','urgent','emergency'],true)){
  try{$pdo->beginTransaction();
   $s=$pdo->prepare("INSERT INTO blood_requests(hospital_id,requested_by,required_by,patient_reference,priority,clinical_notes) VALUES(?,?,?,?,?,?)");
   $s->execute([$hospital['hospital_id'],current_user()['user_id'],$required,trim($_POST['patient_reference']??''),$priority,trim($_POST['clinical_notes']??'')]);
   $rid=(int)$pdo->lastInsertId();$s=$pdo->prepare('INSERT INTO request_items(request_id,blood_group_id,component_id,quantity_units,notes) VALUES(?,?,?,?,?)');
   $s->execute([$rid,$group,$component,$qty,trim($_POST['item_notes']??'')]);$pdo->commit();flash('Blood request submitted for review.');redirect('/LifeConnect/hospital/history.php');
  }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();flash('Request could not be saved. Check the entered details.','error');}
 }else flash('Complete all required fields.','error');
}
$groups=$pdo->query('SELECT * FROM blood_groups ORDER BY blood_group_id')->fetchAll();$components=$pdo->query('SELECT * FROM blood_components ORDER BY component_id')->fetchAll();
page_start('Create blood request');require __DIR__ . '/../includes/nav.php';
if($hospital['verification_status']!=='verified')echo '<div class="alert warning">Your hospital account is awaiting verification. You cannot submit a request yet.</div>';
echo '<form method="post" class="form-card"><input type="hidden" name="csrf" value="'.e(csrf_token()).'">';
input('required_by','Required by','datetime-local');input('patient_reference','Patient reference (avoid patient-identifying data)');
echo '<label>Priority<select name="priority"><option>routine</option><option>urgent</option><option>emergency</option></select></label>';
echo '<label>Blood group<select name="blood_group_id">';foreach($groups as $g)echo '<option value="'.(int)$g['blood_group_id'].'">'.e($g['group_code']).'</option>';echo '</select></label>';
echo '<label>Component<select name="component_id">';foreach($components as $c)echo '<option value="'.(int)$c['component_id'].'">'.e($c['component_name']).'</option>';echo '</select></label>';
input('quantity_units','Number of units','number');echo '<label>Clinical notes<textarea name="clinical_notes"></textarea></label><button class="btn" '.($hospital['verification_status']!=='verified'?'disabled':'').'>Submit request</button></form>';page_end();

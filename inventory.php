<?php
require_once __DIR__ . '/../config/bootstrap.php'; require_role('admin');
if ($_SERVER['REQUEST_METHOD']==='POST') {
 verify_csrf();
 $code=trim($_POST['unit_code']??''); $donation=(int)($_POST['donation_id']??0); $group=(int)($_POST['blood_group_id']??0); $component=(int)($_POST['component_id']??0);
 $collected=$_POST['collected_at']??''; $expiry=$_POST['expires_on']??''; $volume=(int)($_POST['volume_ml']??0);
 if($code && $donation && $group && $component && $collected && $expiry && $volume>0){
  try{$s=$pdo->prepare("INSERT INTO blood_units(unit_code,donation_id,blood_group_id,component_id,collected_at,expires_on,volume_ml,unit_status,storage_location) VALUES(?,?,?,?,?,?,?,?,?)");
   $s->execute([$code,$donation,$group,$component,$collected,$expiry,$volume,$_POST['unit_status']??'quarantined',trim($_POST['storage_location']??'')]);
   log_action($pdo,'Created blood unit','blood_units',(int)$pdo->lastInsertId()); flash('Blood unit added.');
  }catch(Throwable $e){flash('Could not add unit. Check donation, group, component, unique unit code and dates.','error');}
 } else flash('Complete all required fields.','error');
 redirect('/LifeConnect/admin/inventory.php');
}
page_start('Blood inventory'); require __DIR__ . '/../includes/nav.php';
$donations=$pdo->query('SELECT donation_id,donation_datetime FROM donations ORDER BY donation_datetime DESC')->fetchAll();
$groups=$pdo->query('SELECT * FROM blood_groups ORDER BY blood_group_id')->fetchAll();
$components=$pdo->query('SELECT * FROM blood_components ORDER BY component_id')->fetchAll();
echo '<form method="post" class="form-card"><h2>Add an individual blood unit</h2><input type="hidden" name="csrf" value="'.e(csrf_token()).'">';
input('unit_code','Unique unit / bag code');
echo '<label>Donation<select name="donation_id" required><option value="">Select donation</option>';
foreach($donations as $d) echo '<option value="'.(int)$d['donation_id'].'">#'.(int)$d['donation_id'].' · '.e($d['donation_datetime']).'</option>';
echo '</select></label><label>Blood group<select name="blood_group_id">';
foreach($groups as $g) echo '<option value="'.(int)$g['blood_group_id'].'">'.e($g['group_code']).'</option>';
echo '</select></label><label>Component<select name="component_id">';
foreach($components as $c) echo '<option value="'.(int)$c['component_id'].'">'.e($c['component_name']).'</option>';
echo '</select></label>';
input('collected_at','Collected at','datetime-local'); input('expires_on','Expiry date','date'); input('volume_ml','Volume (ml)','number');
echo '<label>Initial status<select name="unit_status"><option value="quarantined">Quarantined</option><option value="available">Available (authorized release only)</option></select></label>';
input('storage_location','Storage location','text',''); echo '<button class="btn">Add unit</button></form>';
$rows=$pdo->query('SELECT bu.*,bg.group_code,bc.component_name FROM blood_units bu JOIN blood_groups bg ON bg.blood_group_id=bu.blood_group_id JOIN blood_components bc ON bc.component_id=bu.component_id ORDER BY bu.created_at DESC')->fetchAll();
echo '<div class="card table-wrap"><h2>Unit inventory</h2><table><tr><th>Unit code</th><th>Group</th><th>Component</th><th>Expiry</th><th>Status</th></tr>';
foreach($rows as $r) echo '<tr><td>'.e($r['unit_code']).'</td><td>'.e($r['group_code']).'</td><td>'.e($r['component_name']).'</td><td>'.e($r['expires_on']).'</td><td>'.e($r['unit_status']).'</td></tr>';
echo '</table></div>'; page_end();

<?php
require_once __DIR__ . '/../config/bootstrap.php'; require_role('admin');
if ($_SERVER['REQUEST_METHOD']==='POST') {
 verify_csrf();
 $donor=(int)($_POST['donor_id']??0); $volume=(int)($_POST['volume_ml']??0); $date=$_POST['donation_datetime']??''; $status=$_POST['donation_status']??'pending';
 if($donor && $volume>0 && in_array($status,['pending','accepted','deferred','rejected'],true)){
  $s=$pdo->prepare('INSERT INTO donations(donor_id,collected_by,donation_datetime,volume_ml,donation_status,notes) VALUES(?,?,?,?,?,?)');
  $s->execute([$donor,(int)current_user()['user_id'],$date,$volume,$status,trim($_POST['notes']??'')]);
  log_action($pdo,'Created donation','donations',(int)$pdo->lastInsertId()); flash('Donation record saved.');
 } else flash('Check the donation details.','error');
 redirect('/LifeConnect/admin/donations.php');
}
page_start('Donation management'); require __DIR__ . '/../includes/nav.php';
$donors=$pdo->query("SELECT d.donor_id,u.full_name,bg.group_code FROM donors d JOIN users u ON u.user_id=d.user_id JOIN blood_groups bg ON bg.blood_group_id=d.blood_group_id ORDER BY u.full_name")->fetchAll();
echo '<form method="post" class="form-card"><h2>Record a donation</h2><input type="hidden" name="csrf" value="'.e(csrf_token()).'"><label>Donor<select name="donor_id" required><option value="">Select donor</option>';
foreach($donors as $d) echo '<option value="'.(int)$d['donor_id'].'">'.e($d['full_name'].' ('.$d['group_code'].')').'</option>';
echo '</select></label>';
input('donation_datetime','Donation date and time','datetime-local'); input('volume_ml','Collected volume (ml)','number');
echo '<label>Record status<select name="donation_status"><option>pending</option><option>accepted</option><option>deferred</option><option>rejected</option></select></label>';
echo '<label>Notes<textarea name="notes"></textarea></label><button class="btn">Save donation</button></form>';
$rows=$pdo->query("SELECT dn.*,u.full_name FROM donations dn JOIN donors d ON d.donor_id=dn.donor_id JOIN users u ON u.user_id=d.user_id ORDER BY dn.donation_datetime DESC LIMIT 30")->fetchAll();
echo '<div class="card table-wrap"><h2>Recent donations</h2><table><tr><th>Donor</th><th>Date</th><th>Volume</th><th>Status</th></tr>';
foreach($rows as $r) echo '<tr><td>'.e($r['full_name']).'</td><td>'.e($r['donation_datetime']).'</td><td>'.(int)$r['volume_ml'].' ml</td><td>'.e($r['donation_status']).'</td></tr>';
echo '</table></div>'; page_end();

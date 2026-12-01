<?php
require_once __DIR__ . '/../config/bootstrap.php';require_role('hospital');
$s=$pdo->prepare('SELECT hospital_id FROM hospitals WHERE user_id=?');$s->execute([current_user()['user_id']]);$hid=(int)$s->fetchColumn();
$s=$pdo->prepare('SELECT br.*,ri.quantity_units,bg.group_code,bc.component_name FROM blood_requests br LEFT JOIN request_items ri ON ri.request_id=br.request_id LEFT JOIN blood_groups bg ON bg.blood_group_id=ri.blood_group_id LEFT JOIN blood_components bc ON bc.component_id=ri.component_id WHERE br.hospital_id=? ORDER BY br.request_datetime DESC');$s->execute([$hid]);$rows=$s->fetchAll();
page_start('Request history');require __DIR__ . '/../includes/nav.php';
echo '<div class="card table-wrap"><table><tr><th>ID</th><th>Required by</th><th>Priority</th><th>Blood</th><th>Component</th><th>Units</th><th>Status</th></tr>';
foreach($rows as $r)echo '<tr><td>#'.(int)$r['request_id'].'</td><td>'.e($r['required_by']).'</td><td>'.e($r['priority']).'</td><td>'.e($r['group_code']).'</td><td>'.e($r['component_name']).'</td><td>'.(int)$r['quantity_units'].'</td><td>'.e($r['request_status']).'</td></tr>';
echo '</table></div>';page_end();

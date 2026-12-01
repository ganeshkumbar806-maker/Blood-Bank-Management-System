<?php
require_once __DIR__ . '/../config/bootstrap.php';require_role('hospital');
$s=$pdo->prepare('SELECT hospital_id,hospital_name,verification_status FROM hospitals WHERE user_id=?');$s->execute([current_user()['user_id']]);$h=$s->fetch();
$s=$pdo->prepare('SELECT COUNT(*) FROM blood_requests WHERE hospital_id=?');$s->execute([$h['hospital_id']]);$count=(int)$s->fetchColumn();
page_start('Hospital dashboard');require __DIR__ . '/../includes/nav.php';
echo '<div class="grid two"><article class="stat"><span>Your requests</span><strong>'.$count.'</strong></article><article class="card"><h2>'.e($h['hospital_name']).'</h2><p>Verification status: <b>'.e($h['verification_status']).'</b></p><p>Hospital requests are subject to review by blood-bank administrators.</p></article></div>';page_end();

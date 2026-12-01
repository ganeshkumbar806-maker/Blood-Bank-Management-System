<?php
$role = current_user()['role_name'] ?? '';
$links = [
 'admin' => [['Dashboard','/LifeConnect/admin/dashboard.php'],['Donors','/LifeConnect/admin/donors.php'],['Hospitals','/LifeConnect/admin/hospitals.php'],['Donations','/LifeConnect/admin/donations.php'],['Inventory','/LifeConnect/admin/inventory.php'],['Requests','/LifeConnect/admin/requests.php']],
 'donor' => [['Dashboard','/LifeConnect/donor/dashboard.php'],['Profile','/LifeConnect/donor/profile.php'],['Donation history','/LifeConnect/donor/history.php'],['Camps','/LifeConnect/donor/camps.php']],
 'hospital' => [['Dashboard','/LifeConnect/hospital/dashboard.php'],['New request','/LifeConnect/hospital/create_request.php'],['Request history','/LifeConnect/hospital/history.php']]
];
if (isset($links[$role])) {
 echo '<div class="subnav">';
 foreach ($links[$role] as [$label,$url]) echo '<a href="'.e($url).'">'.e($label).'</a>';
 echo '</div>';
}
?>

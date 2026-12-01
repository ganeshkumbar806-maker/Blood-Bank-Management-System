<?php
require_once __DIR__ . '/config/bootstrap.php';
if (current_user()) {
    $role = current_user()['role_name'];
    redirect(match($role) {
        'admin' => '/LifeConnect/admin/dashboard.php',
        'donor' => '/LifeConnect/donor/dashboard.php',
        'hospital' => '/LifeConnect/hospital/dashboard.php',
        default => '/LifeConnect/auth/login.php'
    });
}
page_start('Blood Bank Management');
?>
<section class="hero">
  <div><span class="eyebrow">DONATE · CONNECT · SAVE LIVES</span>
  <h2>Every drop matters.</h2>
  <p>LifeConnect helps donors, hospitals and blood-bank administrators coordinate donation records, inventory and requests.</p>
  <a class="btn" href="/LifeConnect/auth/register.php">Create an account</a>
  <a class="btn secondary" href="/LifeConnect/auth/login.php">Sign in</a></div>
  <div class="hero-icon">♥</div>
</section>
<div class="grid three">
 <article class="card"><h3>Donors</h3><p>Maintain your profile, explore donation camps and view your donation history.</p></article>
 <article class="card"><h3>Hospitals</h3><p>Submit component requests and track their review and fulfillment status.</p></article>
 <article class="card"><h3>Administrators</h3><p>Record donations, review requests and manage unit-level inventory.</p></article>
</div>
<p class="note">This is an educational prototype, not a clinical transfusion decision system. Blood compatibility, donor eligibility, testing and release must be determined by qualified blood-bank professionals.</p>
<?php page_end(); ?>

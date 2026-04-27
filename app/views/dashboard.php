<?php
use function App\Core\app_url;
use function App\Core\e;
?>

<h2 class="mb-4">Overview Dashboard</h2>
<div class="row g-3 mb-4">
    <div class="col-md-4 col-lg-2"><div class="stat-card"><span>Total Guests</span><h3><?= e((string) ($stats['guests'] ?? 0)) ?></h3></div></div>
    <div class="col-md-4 col-lg-2"><div class="stat-card"><span>Invitations Sent</span><h3><?= e((string) ($stats['sent'] ?? 0)) ?></h3></div></div>
    <div class="col-md-4 col-lg-2"><div class="stat-card"><span>Accepted</span><h3><?= e((string) ($stats['accepted'] ?? 0)) ?></h3></div></div>
    <div class="col-md-4 col-lg-2"><div class="stat-card"><span>Declined</span><h3><?= e((string) ($stats['declined'] ?? 0)) ?></h3></div></div>
    <div class="col-md-4 col-lg-2"><div class="stat-card"><span>Pending</span><h3><?= e((string) ($stats['pending'] ?? 0)) ?></h3></div></div>
</div>

<div class="d-flex flex-wrap gap-2">
    <a class="btn btn-primary" href="<?= e(app_url('?r=wedding')) ?>">Create / Edit Wedding</a>
    <a class="btn btn-outline-primary" href="<?= e(app_url('?r=guests')) ?>">Manage Guests</a>
    <a class="btn btn-outline-primary" href="<?= e(app_url('?r=invitations')) ?>">Send Invitations</a>
</div>

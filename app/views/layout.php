<?php

use function App\Core\app_url;
use function App\Core\current_user;
use function App\Core\e;

$user = current_user();
$isLandingHome = !$user && $route === 'home';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> - Elegant Invite</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= e(app_url('assets/css/app.css')) ?>" rel="stylesheet">
    <link href="<?= e(app_url('assets/css/navigation.css')) ?>" rel="stylesheet">
    <link href="<?= e(app_url('assets/css/invitation.css')) ?>" rel="stylesheet">
</head>
<body class="classic-body<?= $isLandingHome ? ' landing-home' : '' ?>">
<nav class="navbar navbar-expand-lg navbar-dark classic-navbar sticky-top shadow-sm">
    <div class="container">
        <a class="navbar-brand fw-bold text-uppercase d-flex align-items-center gap-2" href="<?= e(app_url('?r=home')) ?>">
            <span class="badge bg-light text-dark">EI</span>
            <span>Classic Invite</span>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMenu">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navMenu">
            <?php if ($user): ?>
            <ul class="navbar-nav me-auto gap-lg-2">
                <li class="nav-item"><a class="nav-link" href="<?= e(app_url('?r=about')) ?>">About</a></li>
                <li class="nav-item"><a class="nav-link" href="<?= e(app_url('?r=pricing')) ?>">Pricing</a></li>
                <li class="nav-item"><a class="nav-link" href="<?= e(app_url('?r=contact')) ?>">Contact</a></li>
            </ul>
            <?php else: ?>
            <div class="me-auto"></div>
            <?php endif; ?>
            <div class="d-flex gap-2 align-items-center">
                <?php if ($user): ?>
                    <a class="btn btn-outline-light btn-sm rounded-pill px-3" href="<?= e(app_url('?r=dashboard')) ?>">Dashboard</a>
                    <?php if (($user['role'] ?? '') === 'admin'): ?>
                        <a class="btn btn-outline-warning btn-sm rounded-pill px-3" href="<?= e(app_url('?r=admin')) ?>">Admin</a>
                    <?php endif; ?>
                    <a class="btn btn-light btn-sm rounded-pill px-3" href="<?= e(app_url('?r=logout')) ?>">Logout</a>
                <?php else: ?>
                    <a class="btn btn-outline-light btn-sm rounded-pill px-3" href="<?= e(app_url('?r=login')) ?>">Sign In</a>
                    <a class="btn btn-primary btn-sm rounded-pill px-3" href="<?= e(app_url('?r=register')) ?>">Get Started</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>

<?php if ($user): ?>
<section class="subnav-wrap border-bottom bg-white">
    <div class="container">
        <div class="subnav d-flex flex-wrap gap-2 py-2 justify-content-center justify-content-lg-start">
            <a class="subnav-link<?= $route === 'dashboard' ? ' active' : '' ?>" href="<?= e(app_url('?r=dashboard')) ?>">Overview</a>
            <a class="subnav-link<?= $route === 'wedding' ? ' active' : '' ?>" href="<?= e(app_url('?r=wedding')) ?>">Wedding Details</a>
            <a class="subnav-link<?= $route === 'guests' ? ' active' : '' ?>" href="<?= e(app_url('?r=guests')) ?>">Guests</a>
            <a class="subnav-link<?= $route === 'invitations' ? ' active' : '' ?>" href="<?= e(app_url('?r=invitations')) ?>">Send Invitations</a>
            <?php if (($user['role'] ?? '') === 'admin'): ?>
                <a class="subnav-link<?= $route === 'admin' ? ' active' : '' ?>" href="<?= e(app_url('?r=admin')) ?>">Admin Panel</a>
            <?php endif; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<main class="<?= $isLandingHome ? 'container-fluid px-0 py-0' : 'container py-4 py-md-5' ?>">
    <?php if (!$isLandingHome): ?>
    <div class="row justify-content-center">
        <div class="col-12 col-xl-11">
    <?php endif; ?>
    <?php if (!$isLandingHome): ?>
        <?php if (!empty($flashSuccess)): ?>
            <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
                <?= e($flashSuccess) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>
        <?php if (!empty($flashError)): ?>
            <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
                <?= e($flashError) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>
    <?php endif; ?>

    <?php require __DIR__ . '/' . $view . '.php'; ?>
    <?php if ($isLandingHome): ?>
        <?php if (!empty($flashSuccess) || !empty($flashError)): ?>
            <div class="container py-3">
                <?php if (!empty($flashSuccess)): ?>
                    <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
                        <?= e($flashSuccess) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>
                <?php if (!empty($flashError)): ?>
                    <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
                        <?= e($flashError) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>
    <?php if (!$isLandingHome): ?>
        </div>
    </div>
    <?php endif; ?>
</main>

<footer class="py-4 border-top bg-white<?= $isLandingHome ? ' landing-footer' : '' ?>">
    <div class="container d-flex flex-column align-items-center text-center gap-2">
        <?php if ($isLandingHome): ?>
            <span class="text-muted small">Elegant Invite: Smart planning, easy guest communication, and reliable RSVP tracking.</span>
            <span class="text-muted small">Contact: +1 (555) 010-2026 <br/> support@elegantinvite.com <br/> 45 Garden Avenue, Nairobi</span>
        <?php else: ?>
            <span class="text-muted small">Professional Wedding Invitation Management</span>
        <?php endif; ?>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

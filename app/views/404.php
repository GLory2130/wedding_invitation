<?php
use function App\Core\app_url;
use function App\Core\e;
?>

<div class="text-center py-5">
    <h1>404</h1>
    <p class="text-muted">The page you requested was not found.</p>
    <a class="btn btn-primary" href="<?= e(app_url('?r=home')) ?>">Back Home</a>
</div>

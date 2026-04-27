<?php
use function App\Core\app_url;
use function App\Core\e;
?>

<section class="hero p-5 mb-4 rounded-4 text-white">
    <div class="col-lg-8">
        <h1 class="display-5 fw-bold">Professional wedding invitation management</h1>
        <p class="lead mb-4">Plan your event workflow with clear tools for guest records, invitation delivery, and RSVP tracking.</p>
        <a href="<?= e(app_url('?r=register')) ?>" class="btn btn-light btn-lg">Start Free</a>
    </div>
</section>

<section class="row g-4">
    <div class="col-md-4">
        <div class="card shadow-sm h-100">
            <div class="card-body">
                <h5 class="card-title">Wedding Setup</h5>
                <p class="card-text">Capture complete event details including venue, maps link, dress code and story.</p>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card shadow-sm h-100">
            <div class="card-body">
                <h5 class="card-title">Guest Management</h5>
                <p class="card-text">Organize guests by category and prepare personalized invitation links for each guest.</p>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card shadow-sm h-100">
            <div class="card-body">
                <h5 class="card-title">RSVP Analytics</h5>
                <p class="card-text">Track accepted, declined and pending invitations in real time with clear metrics.</p>
            </div>
        </div>
    </div>
</section>

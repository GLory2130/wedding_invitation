<?php
use function App\Core\app_url;
use function App\Core\e;
?>

<section class="hero p-5 mb-4 rounded-4 text-white landing-surface">
    <div class="col-lg-8">
        <h1 class="display-5 fw-bold">All-in-one wedding invitation management</h1>
        <p class="lead mb-4">Elegant Invite helps couples plan details, organize guests, send invitations, and track RSVPs from one clear dashboard.</p>
        <a href="<?= e(app_url('?r=register')) ?>" class="btn btn-light btn-lg">Start Free</a>
    </div>
</section>

<section class="landing-info-panel landing-surface">
    <article class="info-item">
        <h5>About the system</h5>
        <p class="mb-0">Create your wedding profile, add venue and schedule details, and send personalized invitation links to each guest from one place.</p>
    </article>
    <article class="info-item">
        <h5>Why choose us</h5>
        <p class="mb-0">Save planning time with organized guest lists, easier follow-up, and real-time RSVP visibility for better event decisions.</p>
    </article>
    <article class="info-item">
        <h5>Environment requirements</h5>
        <p class="mb-0">Use any modern browser with internet access on phone or desktop, and manage invitations securely from your account dashboard.</p>
    </article>
</section>

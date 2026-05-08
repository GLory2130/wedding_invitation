<?php
use function App\Core\app_url;
use function App\Core\e;
?>

<section class="hero text-white landing-surface py-5 py-md-6">
    <div class="container py-4 py-md-5">
        <div class="row justify-content-center text-center">
            <div class="col-12 col-lg-9 col-xl-8">
                <span class="badge text-bg-light text-uppercase fw-semibold mb-3 px-3 py-2">Wedding Planning Platform</span>
                <h1 class="display-4 fw-bold lh-sm mb-3">All-in-one wedding invitation management</h1>
                <p class="lead mb-4 mx-auto">Elegant Invite helps couples plan details, organize guests, send invitations, and track RSVPs from one clear dashboard.</p>
                <div class="d-flex justify-content-center">
                    <a href="<?= e(app_url('?r=register')) ?>" class="btn btn-light btn-lg px-4 rounded-pill shadow-sm">Start Free</a>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="landing-info-wrap py-4 py-md-5">
    <div class="container">
        <div class="landing-info-panel landing-surface rounded-4 overflow-hidden shadow-lg">
            <article class="info-item text-center p-4 p-md-5">
                <h5 class="fw-bold mb-3">About the system</h5>
                <p class="mb-0 text-secondary">Create your wedding profile, add venue and schedule details, and send personalized invitation links to each guest from one place.</p>
            </article>
            <article class="info-item text-center p-4 p-md-5 bg-light-subtle">
                <h5 class="fw-bold mb-3">Why choose us</h5>
                <p class="mb-0 text-secondary">Save planning time with organized guest lists, easier follow-up, and real-time RSVP visibility for better event decisions.</p>
            </article>
            <article class="info-item text-center p-4 p-md-5">
                <h5 class="fw-bold mb-3">Reliable system</h5>
                <p class="mb-0 text-secondary">Use any modern browser with internet access on phone or desktop, and manage invitations securely from your account dashboard.</p>
            </article>
        </div>
    </div>
</section>

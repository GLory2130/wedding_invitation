<?php
use function App\Core\app_url;
use function App\Core\e;

$themeColor = $invite['theme_color'] ?: '#d63384';
$fontFamily = $invite['font_family'] ?: 'serif';
$fontChoice = $fontFamily === 'sans-serif' ? 'Arial, Helvetica, sans-serif' : 'Georgia, serif';
$cardTemplate = $invite['card_template'] ?? 'classic';

$templateBackground = '#ffffff';
$templateBorder = '6px solid ' . $themeColor;
if ($cardTemplate === 'floral') {
    $templateBackground = 'linear-gradient(145deg, #fff8fc 0%, #fff 45%, #fff1f7 100%)';
    $templateBorder = '8px double ' . $themeColor;
} elseif ($cardTemplate === 'modern') {
    $templateBackground = 'linear-gradient(145deg, #f8fbff 0%, #fff 100%)';
    $templateBorder = '2px solid ' . $themeColor;
}
?>
<div class="invite-card p-4 p-md-5 rounded-4 shadow" style="--invite-accent: <?= e($themeColor) ?>; --invite-font: <?= e($fontChoice) ?>; background: <?= e($templateBackground) ?>; border: <?= e($templateBorder) ?>;">
    <p class="text-uppercase text-muted small mb-1">Dear <?= e($invite['full_name']) ?>,</p>
    <p class="small mb-2"><span class="badge text-bg-light border">Template: <?= e(ucfirst($cardTemplate)) ?></span></p>
    <h1 class="mb-2"><?= e($invite['title']) ?></h1>
    <p class="lead mb-4">You are warmly invited to celebrate the wedding of <strong><?= e($invite['bride_name']) ?></strong> and <strong><?= e($invite['groom_name']) ?></strong>.</p>
    <div class="row g-3 mb-3">
        <div class="col-md-4"><div class="invite-meta-box"><strong>Date</strong><br><?= e($invite['wedding_date']) ?></div></div>
        <div class="col-md-4"><div class="invite-meta-box"><strong>Time</strong><br><?= e($invite['wedding_time']) ?></div></div>
        <div class="col-md-4"><div class="invite-meta-box"><strong>Venue</strong><br><?= e($invite['venue_name']) ?></div></div>
    </div>
    <p><?= e($invite['venue_address']) ?></p>
    <?php if (!empty($invite['google_maps_url'])): ?>
        <p><a href="<?= e($invite['google_maps_url']) ?>" target="_blank">View Location on Google Maps</a></p>
    <?php endif; ?>
    <?php if (!empty($invite['wedding_story'])): ?>
        <p class="mt-3"><strong>Our Story:</strong> <?= e($invite['wedding_story']) ?></p>
    <?php endif; ?>

    <hr>
    <h4>RSVP</h4>
    <form method="post" action="<?= e(app_url('?r=rsvp.submit')) ?>" class="row g-3">
        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
        <input type="hidden" name="token" value="<?= e($invite['token']) ?>">
        <div class="col-md-4">
            <select class="form-select" name="status">
                <option value="accepted">Accept Invitation</option>
                <option value="declined">Decline Invitation</option>
            </select>
        </div>
        <div class="col-md-3">
            <input type="number" class="form-control" name="attendees" min="1" value="1" placeholder="Attendees">
        </div>
        <div class="col-md-5">
            <input class="form-control" name="message" placeholder="Congratulatory message (optional)">
        </div>
        <div class="col-12"><button class="btn btn-primary">Submit RSVP</button></div>
    </form>
</div>

<?php
use function App\Core\app_url;
use function App\Core\e;

$w = $wedding ?? [];
$templateOptions = $templates ?? [];
$selectedTemplate = $w['card_template'] ?? 'classic';
?>
<h2 class="mb-3">Wedding Event Management</h2>
<div class="card shadow-sm">
    <div class="card-body">
        <form method="post" action="<?= e(app_url('?r=wedding.save')) ?>" class="row g-3">
            <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
            <div class="col-md-6"><label class="form-label">Bride Full Name</label><input class="form-control" name="bride_name" value="<?= e($w['bride_name'] ?? '') ?>" required></div>
            <div class="col-md-6"><label class="form-label">Groom Full Name</label><input class="form-control" name="groom_name" value="<?= e($w['groom_name'] ?? '') ?>" required></div>
            <div class="col-md-8"><label class="form-label">Wedding Title</label><input class="form-control" name="title" value="<?= e($w['title'] ?? '') ?>" required></div>
            <div class="col-md-2"><label class="form-label">Date</label><input type="date" class="form-control" name="wedding_date" value="<?= e($w['wedding_date'] ?? '') ?>" required></div>
            <div class="col-md-2"><label class="form-label">Time</label><input type="time" class="form-control" name="wedding_time" value="<?= e($w['wedding_time'] ?? '') ?>" required></div>
            <div class="col-md-6"><label class="form-label">Venue Name</label><input class="form-control" name="venue_name" value="<?= e($w['venue_name'] ?? '') ?>"></div>
            <div class="col-md-6"><label class="form-label">Venue Address</label><input class="form-control" name="venue_address" value="<?= e($w['venue_address'] ?? '') ?>"></div>
            <div class="col-12"><label class="form-label">Google Maps URL</label><input class="form-control" name="google_maps_url" value="<?= e($w['google_maps_url'] ?? '') ?>"></div>
            <div class="col-md-6"><label class="form-label">Wedding Story</label><textarea class="form-control" name="wedding_story"><?= e($w['wedding_story'] ?? '') ?></textarea></div>
            <div class="col-md-6"><label class="form-label">Dress Code</label><textarea class="form-control" name="dress_code"><?= e($w['dress_code'] ?? '') ?></textarea></div>
            <div class="col-md-6"><label class="form-label">Contact Information</label><input class="form-control" name="contact_info" value="<?= e($w['contact_info'] ?? '') ?>"></div>
            <div class="col-md-3"><label class="form-label">Theme Color</label><input type="color" class="form-control form-control-color" name="theme_color" value="<?= e($w['theme_color'] ?? '#d63384') ?>"></div>
            <div class="col-md-3"><label class="form-label">Font Family</label><select class="form-select" name="font_family"><option <?= (($w['font_family'] ?? '') === 'serif') ? 'selected' : '' ?> value="serif">Serif</option><option <?= (($w['font_family'] ?? '') === 'sans-serif') ? 'selected' : '' ?> value="sans-serif">Sans Serif</option></select></div>
            <div class="col-12">
                <label class="form-label">Invitation Card Template</label>
                <select class="form-select" name="card_template">
                    <?php foreach ($templateOptions as $templateKey => $template): ?>
                        <option value="<?= e($templateKey) ?>" <?= $selectedTemplate === $templateKey ? 'selected' : '' ?>>
                            <?= e($template['label'] ?? $templateKey) ?> - <?= e($template['description'] ?? '') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <small class="text-muted">Pick a card style that matches your wedding design and colors.</small>
            </div>
            <div class="col-12"><button class="btn btn-primary">Save Wedding Details</button></div>
        </form>
    </div>
</div>

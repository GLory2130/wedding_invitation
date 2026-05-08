<?php
use function App\Core\app_url;
use function App\Core\e;
?>

<h2 class="mb-3">Invitation Delivery</h2>
<?php if (empty($wedding)): ?>
    <div class="alert alert-warning">Please create your wedding details first.</div>
<?php else: ?>
<div class="card shadow-sm mb-4">
    <div class="card-body">
        <form method="post" action="<?= e(app_url('?r=invite.send')) ?>" class="row g-3">
            <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
            <input type="hidden" name="wedding_id" value="<?= e((string) $wedding['id']) ?>">
            <div class="col-md-4">
                <label class="form-label">Guest</label>
                <select name="guest_id" class="form-select" required>
                    <?php foreach ($guests as $guest): ?>
                        <option value="<?= e((string) $guest['id']) ?>"><?= e($guest['full_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Channel</label>
                <select class="form-select" name="channel">
                    <option value="email">Email</option>
                    <option value="sms">SMS</option>
                </select>
            </div>
            <div class="col-md-5">
                <label class="form-label">Recipient (email or phone)</label>
                <input name="recipient" class="form-control" placeholder="recipient destination" required>
            </div>
            <div class="col-12">
                <button class="btn btn-primary">Queue Invitation</button>
            </div>
        </form>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-body table-responsive">
        <table class="table table-striped align-middle">
            <thead><tr><th>Guest</th><th>Channel</th><th>Status</th><th>Link</th></tr></thead>
            <tbody>
            <?php foreach ($invites as $invite): ?>
                <tr>
                    <td><?= e($invite['full_name']) ?></td>
                    <td><?= e(strtoupper($invite['channel'])) ?></td>
                    <td><span class="badge text-bg-info"><?= e($invite['status']) ?></span></td>
                    <td><a href="<?= e(app_url('?r=invite.pdf&t=' . urlencode($invite['token']))) ?>" target="_blank">Open PDF Invitation</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

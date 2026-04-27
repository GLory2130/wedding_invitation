<?php
use function App\Core\app_url;
use function App\Core\e;
?>

<h2 class="mb-3">Guest Management</h2>
<?php if (!$wedding_id): ?>
    <div class="alert alert-warning">Create your wedding first before adding guests.</div>
<?php else: ?>
<div class="card shadow-sm mb-4">
    <div class="card-body">
        <form method="post" action="<?= e(app_url('?r=guest.add')) ?>" class="row g-3">
            <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
            <div class="col-md-4"><input class="form-control" name="full_name" placeholder="Guest full name" required></div>
            <div class="col-md-3"><input class="form-control" name="phone" placeholder="Phone number"></div>
            <div class="col-md-3"><input type="email" class="form-control" name="email" placeholder="Email address"></div>
            <div class="col-md-2">
                <select class="form-select" name="category">
                    <option>Family</option><option>Friends</option><option>Colleagues</option><option>VIP</option>
                </select>
            </div>
            <div class="col-12"><button class="btn btn-primary">Add Guest</button></div>
        </form>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-body table-responsive">
        <table class="table table-striped align-middle">
            <thead><tr><th>Name</th><th>Phone</th><th>Email</th><th>Category</th></tr></thead>
            <tbody>
            <?php foreach ($guests as $guest): ?>
                <tr>
                    <td><?= e($guest['full_name']) ?></td>
                    <td><?= e($guest['phone']) ?></td>
                    <td><?= e($guest['email']) ?></td>
                    <td><span class="badge text-bg-secondary"><?= e($guest['category']) ?></span></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

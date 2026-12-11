<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$me = require_role('admin');
$icons = ['fa-users' => 'Users', 'fa-screwdriver-wrench' => 'Tools', 'fa-chalkboard-user' => 'Teacher', 'fa-graduation-cap' => 'Graduation', 'fa-futbol' => 'Sports',
    'fa-masks-theater' => 'Theatre', 'fa-microchip' => 'Technology', 'fa-music' => 'Music', 'fa-palette' => 'Art', 'fa-briefcase' => 'Business',
    'fa-heart-pulse' => 'Health', 'fa-utensils' => 'Food', 'fa-calendar-days' => 'Calendar', 'fa-star' => 'Star'];

if (is_post()) {
    verify_csrf();
    $action = post_str('action');
    $cid = (int)($_POST['category_id'] ?? 0);
    $name = post_str('name');
    $desc = post_str('description');
    $icon = post_str('icon');
    if (!isset($icons[$icon])) {
        $icon = 'fa-calendar-days';
    }
    if ($action === 'delete') {
        $used = (int)q('SELECT COUNT(*) FROM events WHERE category_id = ?', [$cid])->fetchColumn();
        if ($used > 0) {
            flash('error', "This category is used by $used event(s) and cannot be deleted.");
        } else {
            q('DELETE FROM categories WHERE id = ?', [$cid]);
            flash('success', 'Category deleted.');
        }
    } elseif ($action === 'save') {
        if ($name === '' || mb_strlen($name) > 80) {
            flash('error', 'Category name is required (max 80 characters).');
        } elseif (q('SELECT id FROM categories WHERE name = ? AND id <> ?', [$name, $cid])->fetch()) {
            flash('error', 'A category with this name already exists.');
        } elseif ($cid) {
            q('UPDATE categories SET name = ?, description = ?, icon = ? WHERE id = ?', [$name, mb_substr($desc, 0, 250), $icon, $cid]);
            flash('success', 'Category updated.');
        } else {
            q('INSERT INTO categories (name, description, icon) VALUES (?, ?, ?)', [$name, mb_substr($desc, 0, 250), $icon]);
            flash('success', 'Category created.');
        }
    }
    redirect('admin/categories.php');
}

$cats = q('SELECT c.*, (SELECT COUNT(*) FROM events e WHERE e.category_id = c.id) AS total FROM categories c ORDER BY c.name')->fetchAll();
$pageTitle = 'Event Categories';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head"><h2>Event categories</h2>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#catModal" data-id="0" data-name="" data-desc="" data-icon="fa-calendar-days"><i class="fa-solid fa-plus me-1"></i> Add category</button></div>
<div class="card"><div class="table-responsive">
    <table class="table table-modern">
        <thead><tr><th>Category</th><th>Description</th><th>Events</th><th class="text-end">Actions</th></tr></thead>
        <tbody>
        <?php foreach ($cats as $c): ?>
            <tr>
                <td><span class="stat-icon d-inline-grid me-2" style="width:36px;height:36px;font-size:.95rem;vertical-align:middle"><i class="fa-solid <?= e($c['icon']) ?>"></i></span><b><?= e($c['name']) ?></b></td>
                <td class="small text-muted"><?= e($c['description'] ?: '-') ?></td>
                <td><span class="badge text-bg-light"><?= (int)$c['total'] ?></span></td>
                <td class="text-end text-nowrap">
                    <button class="btn btn-sm btn-outline-secondary act-btn" title="Edit" data-bs-toggle="modal" data-bs-target="#catModal" data-id="<?= (int)$c['id'] ?>" data-name="<?= e($c['name']) ?>" data-desc="<?= e($c['description']) ?>" data-icon="<?= e($c['icon']) ?>"><i class="fa-solid fa-pen"></i></button>
                    <form method="post" class="d-inline js-confirm" data-title="Delete this category?" data-confirm="Yes, delete" data-color="#dc2626">
                        <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="category_id" value="<?= (int)$c['id'] ?>">
                        <button class="btn btn-sm btn-outline-danger act-btn" title="Delete"><i class="fa-solid fa-trash"></i></button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div></div>

<div class="modal fade" id="catModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
        <form method="post">
            <?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="category_id" id="catId">
            <div class="modal-header"><h5 class="modal-title" id="catTitle">Category</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-3"><label class="form-label required" for="catName">Name</label><input class="form-control" name="name" id="catName" maxlength="80" required></div>
                <div class="mb-3"><label class="form-label" for="catDesc">Description</label><textarea class="form-control" name="description" id="catDesc" rows="2" maxlength="250"></textarea></div>
                <div><label class="form-label" for="catIcon">Icon</label>
                    <select class="form-select" name="icon" id="catIcon"><?php foreach ($icons as $k => $l): ?><option value="<?= e($k) ?>"><?= e($l) ?></option><?php endforeach; ?></select></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Close</button><button class="btn btn-primary" type="submit">Save</button></div>
        </form>
    </div></div>
</div>
<?php
ob_start(); ?>
<script>
document.getElementById('catModal').addEventListener('show.bs.modal', function (ev) {
    var b = ev.relatedTarget;
    document.getElementById('catId').value = b.dataset.id;
    document.getElementById('catName').value = b.dataset.name;
    document.getElementById('catDesc').value = b.dataset.desc;
    document.getElementById('catIcon').value = b.dataset.icon;
    document.getElementById('catTitle').textContent = b.dataset.id === '0' ? 'Add category' : 'Edit category';
});
</script>
<?php $extraScripts = ob_get_clean(); require __DIR__ . '/../includes/footer.php'; ?>

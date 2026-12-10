<?php
/**
 * Admin: manage categories - add, rename/edit, delete.
 * Database operations: SELECT, INSERT, UPDATE, DELETE.
 * Every change is a POST form with a CSRF token, then a redirect (PRG).
 */

declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/form-error.php';

require_admin();

$errors = [];
$newName = '';
$newDescription = '';

if (is_post()) {
    if (!csrf_form_is_valid()) {
        flash('error', 'Your session expired. Please try again.');
        redirect('admin/categories.php');
    }

    $action = post_string('action', 10);
    $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT) ?: null;
    $name = post_string('name', 80);
    $description = post_string('description', 500) ?: null;

    if ($action === 'create' || $action === 'update') {
        if (mb_strlen($name) < 2) {
            $errors['name'] = 'Enter a name of at least 2 characters.';
        } elseif (Category::nameTaken($name, $action === 'update' ? $id : null)) {
            $errors['name'] = 'A category with that name already exists.';
        }
    }

    if ($action === 'create') {
        if ($errors === []) {
            Category::create($name, $description);
            flash('success', 'Added the "' . $name . '" category.');
            redirect('admin/categories.php');
        }
        $newName = $name;               // keep what they typed
        $newDescription = $description ?? '';
    } elseif ($action === 'update' && $id !== null && Category::find($id) !== null) {
        if ($errors === []) {
            Category::update($id, $name, $description);
            flash('success', 'Saved "' . $name . '".');
        } else {
            flash('error', $errors['name']);
        }
        redirect('admin/categories.php');
    } elseif ($action === 'delete' && $id !== null && ($category = Category::find($id)) !== null) {
        // The foreign key would also block this; checking first gives a clear message.
        $inUse = Category::activityCount($id);
        if ($inUse > 0) {
            flash('error', '"' . $category['name'] . '" still has ' . $inUse
                . ' ' . ($inUse === 1 ? 'activity' : 'activities') . '. Move or delete them first.');
        } else {
            Category::delete($id);
            flash('success', 'Deleted the "' . $category['name'] . '" category.');
        }
        redirect('admin/categories.php');
    }
}

$categories = Category::allWithCounts();

$pageTitle   = 'Manage categories';
$activeNav   = 'admin';
$adminNav    = 'categories';
$pageScripts = ['js/admin.js'];
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/admin-nav.php';
?>

<h1>Categories</h1>

<div class="admin-columns">
    <section class="panel" aria-labelledby="add-category-heading">
        <h2 id="add-category-heading">Add a category</h2>
        <form method="post" action="<?= e(url('admin/categories.php')) ?>" class="stack" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="create">
            <div class="field">
                <label for="new-name">Name</label>
                <input id="new-name" name="name" type="text" required maxlength="80"
                       value="<?= e($newName) ?>" <?= field_attrs($errors, 'name') ?>>
                <?= field_error($errors, 'name') ?>
            </div>
            <div class="field">
                <label for="new-description">Description <span class="hint">(optional)</span></label>
                <textarea id="new-description" name="description" rows="3" maxlength="500"><?= e($newDescription) ?></textarea>
            </div>
            <button class="btn" type="submit">Add category</button>
        </form>
    </section>

    <section aria-labelledby="list-heading">
        <h2 id="list-heading" class="visually-hidden">Existing categories</h2>
        <ul class="category-admin-list">
            <?php foreach ($categories as $category): ?>
                <?php $cid = (int) $category['id']; ?>
                <li class="panel">
                    <form method="post" action="<?= e(url('admin/categories.php')) ?>" class="stack">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="update">
                        <input type="hidden" name="id" value="<?= $cid ?>">
                        <div class="field">
                            <label for="name-<?= $cid ?>">Name</label>
                            <input id="name-<?= $cid ?>" name="name" type="text" required maxlength="80"
                                   value="<?= e($category['name']) ?>">
                        </div>
                        <div class="field">
                            <label for="description-<?= $cid ?>">Description</label>
                            <textarea id="description-<?= $cid ?>" name="description" rows="2"
                                      maxlength="500"><?= e($category['description']) ?></textarea>
                        </div>
                        <div class="form-actions">
                            <button class="btn btn--small" type="submit">Save<span class="visually-hidden"> <?= e($category['name']) ?></span></button>
                            <span class="hint"><?= (int) $category['activity_count'] ?> published
                                <?= (int) $category['activity_count'] === 1 ? 'activity' : 'activities' ?></span>
                        </div>
                    </form>
                    <form method="post" action="<?= e(url('admin/categories.php')) ?>" class="delete-form"
                          data-confirm="Delete the &quot;<?= e($category['name']) ?>&quot; category?">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= $cid ?>">
                        <button class="btn btn--small btn--danger" type="submit">Delete<span class="visually-hidden"> <?= e($category['name']) ?></span></button>
                    </form>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>

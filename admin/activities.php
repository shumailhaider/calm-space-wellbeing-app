<?php
/**
 * Admin: list of all activities (published and hidden).
 * Publishing/hiding and deleting happen with fetch() through
 * api/admin/activities.php (see assets/js/admin.js) - no page reload.
 */

declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';

require_admin();

$activities = Activity::allForAdmin();

$pageTitle   = 'Manage activities';
$activeNav   = 'admin';
$adminNav    = 'activities';
$pageScripts = ['js/api.js', 'js/admin.js'];
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/admin-nav.php';
?>

<div class="page-head">
    <h1>Activities</h1>
    <a class="btn" href="<?= e(url('admin/activity-form.php')) ?>">Add activity</a>
</div>

<div id="admin-status" class="alert" role="status" aria-live="polite" tabindex="-1" hidden></div>

<?php if ($activities === []): ?>
    <p class="panel empty-state">No activities yet. Add the first one.</p>
<?php else: ?>
    <div class="table-wrap panel">
        <table class="data-table" id="activities-table">
            <caption class="visually-hidden">All activities, newest changes first</caption>
            <thead>
                <tr>
                    <th scope="col">Title</th>
                    <th scope="col">Category</th>
                    <th scope="col">Length</th>
                    <th scope="col">In plans</th>
                    <th scope="col">Visible to users</th>
                    <th scope="col"><span class="visually-hidden">Actions</span></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($activities as $activity): ?>
                    <tr data-id="<?= (int) $activity['id'] ?>"
                        data-title="<?= e($activity['title']) ?>"
                        data-plan-count="<?= (int) $activity['plan_count'] ?>">
                        <th scope="row"><?= e($activity['title']) ?></th>
                        <td><?= e($activity['category_name']) ?></td>
                        <td><?= (int) $activity['duration_minutes'] ?> min</td>
                        <td><?= (int) $activity['plan_count'] ?></td>
                        <td>
                            <!-- A real checkbox, so it works with keyboard and screen readers. -->
                            <label class="switch">
                                <input type="checkbox" class="publish-toggle"
                                       <?= $activity['is_published'] ? 'checked' : '' ?>>
                                <span class="switch-label"><?= $activity['is_published'] ? 'Published' : 'Hidden' ?></span>
                                <span class="visually-hidden">: <?= e($activity['title']) ?></span>
                            </label>
                        </td>
                        <td class="row-actions">
                            <a class="btn btn--small btn--ghost"
                               href="<?= e(url('admin/activity-form.php?id=' . (int) $activity['id'])) ?>">
                                Edit<span class="visually-hidden"> <?= e($activity['title']) ?></span>
                            </a>
                            <button type="button" class="btn btn--small btn--danger delete-activity">
                                Delete<span class="visually-hidden"> <?= e($activity['title']) ?></span>
                            </button>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>

<?php
/**
 * Admin dashboard: site totals and the most-planned activities.
 * Database operation: SELECT with COUNT / SUM / GROUP BY aggregates.
 * Includes breathing-session totals from the breathing tool.
 */

declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';

require_admin();

$activityCounts = Activity::counts();
$entryTotals    = DiaryEntry::statusTotals();
$userCount      = User::countByRole('user');
$categoryCount  = count(Category::allWithCounts());
$mostPlanned    = Activity::mostPlanned(5);
$breathing      = BreathingSession::totals();

$stats = [
    ['Published activities', (int) $activityCounts['published'],
        ((int) $activityCounts['total'] - (int) $activityCounts['published']) . ' hidden'],
    ['Categories', $categoryCount, 'used to group activities'],
    ['Registered users', $userCount, 'excluding admins'],
    ['Plan items', array_sum($entryTotals), $entryTotals['done'] . ' completed'],
    ['Breathing sessions', $breathing['sessions'], $breathing['minutes'] . ' minutes in total'],
];

$pageTitle = 'Admin dashboard';
$activeNav = 'admin';
$adminNav  = 'dashboard';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/admin-nav.php';
?>

<h1>Dashboard</h1>

<ul class="stat-grid">
    <?php foreach ($stats as [$label, $value, $note]): ?>
        <li class="stat panel">
            <span class="stat-value"><?= (int) $value ?></span>
            <span class="stat-label"><?= e($label) ?></span>
            <span class="stat-note"><?= e($note) ?></span>
        </li>
    <?php endforeach; ?>
</ul>

<div class="admin-columns">
    <section class="panel" aria-labelledby="popular-heading">
        <h2 id="popular-heading">Most planned activities</h2>
        <?php if ($mostPlanned === []): ?>
            <p class="empty-state">No one has added activities to a plan yet.</p>
        <?php else: ?>
            <table class="data-table">
                <thead>
                    <tr><th scope="col">Activity</th><th scope="col">In plans</th><th scope="col">Completed</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($mostPlanned as $row): ?>
                        <tr>
                            <td><a href="<?= e(url('admin/activity-form.php?id=' . (int) $row['id'])) ?>"><?= e($row['title']) ?></a></td>
                            <td><?= (int) $row['plan_count'] ?></td>
                            <td><?= (int) $row['done_count'] ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>

    <section class="panel" aria-labelledby="quick-heading">
        <h2 id="quick-heading">Quick actions</h2>
        <div class="stack">
            <a class="btn" href="<?= e(url('admin/activity-form.php')) ?>">Add a new activity</a>
            <a class="btn btn--ghost" href="<?= e(url('admin/activities.php')) ?>">Manage activities</a>
            <a class="btn btn--ghost" href="<?= e(url('admin/categories.php')) ?>">Manage categories</a>
            <a class="btn btn--ghost" href="<?= e(url('admin/breathing.php')) ?>">Manage breathing patterns</a>
        </div>
    </section>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>

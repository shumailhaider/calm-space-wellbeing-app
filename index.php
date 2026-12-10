<?php
/**
 * Home page: introduction, category overview and latest activities.
 * Database operation: SELECT (categories with counts, latest activities).
 */

declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';

$categories = Category::allWithCounts();
$latest     = Activity::latest(3);

$pageTitle = APP_NAME;
$activeNav = 'home';
require __DIR__ . '/includes/header.php';
?>

<section class="hero">
    <h1>Small steps for a calmer mind</h1>
    <p class="lead">
        Short, practical activities for mental wellbeing. Find something that suits
        how you feel today, and build it into a plan that works for you.
    </p>
    <p><a class="btn" href="<?= e(url('activities.php')) ?>">Browse all activities</a></p>
</section>

<section aria-labelledby="categories-heading">
    <h2 id="categories-heading">Explore by category</h2>
    <ul class="category-grid">
        <?php foreach ($categories as $category): ?>
            <li style="--hue: <?= category_hue((int) $category['id']) ?>">
                <a class="category-tile" href="<?= e(url('activities.php?category=' . (int) $category['id'])) ?>">
                    <span class="category-name"><?= e($category['name']) ?></span>
                    <span class="category-count">
                        <?= (int) $category['activity_count'] ?>
                        <?= (int) $category['activity_count'] === 1 ? 'activity' : 'activities' ?>
                    </span>
                </a>
            </li>
        <?php endforeach; ?>
    </ul>
</section>

<section aria-labelledby="latest-heading">
    <h2 id="latest-heading">Recently added</h2>
    <?php if ($latest === []): ?>
        <p class="panel empty-state">No activities yet. Check back soon.</p>
    <?php else: ?>
        <div class="card-grid">
            <?php foreach ($latest as $activity): ?>
                <?php require __DIR__ . '/includes/activity-card.php'; ?>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>

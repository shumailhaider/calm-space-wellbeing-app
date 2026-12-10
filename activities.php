<?php
/**
 * Activities list with category filter and search.
 * Database operation: SELECT, filtered by user input (?category=, ?q=)
 * which is validated here and bound as parameters in the model.
 */

declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';

$categoryId = query_int('category');
$term       = query_string('q', 100);

// An unknown category id is treated as "all categories" rather than an error.
$selectedCategory = $categoryId !== null ? Category::find($categoryId) : null;
if ($selectedCategory === null) {
    $categoryId = null;
}

$categories = Category::allWithCounts();
$activities = Activity::search($categoryId, $term);

$pageTitle = $selectedCategory ? $selectedCategory['name'] . ' activities' : 'Activities';
$activeNav = 'activities';
require __DIR__ . '/includes/header.php';
?>

<h1><?= e($pageTitle) ?></h1>
<?php if ($selectedCategory && $selectedCategory['description']): ?>
    <p class="lead"><?= e($selectedCategory['description']) ?></p>
<?php endif; ?>

<!-- GET form: filters appear in the URL, so results can be bookmarked or shared. -->
<form class="filter-bar" method="get" action="<?= e(url('activities.php')) ?>" role="search">
    <div class="field">
        <label for="q">Search</label>
        <input type="search" id="q" name="q" value="<?= e($term) ?>"
               maxlength="100" placeholder="e.g. sleep, calm, walk">
    </div>
    <div class="field">
        <label for="category">Category</label>
        <select id="category" name="category">
            <option value="">All categories</option>
            <?php foreach ($categories as $category): ?>
                <option value="<?= (int) $category['id'] ?>"
                    <?= (int) $category['id'] === $categoryId ? 'selected' : '' ?>>
                    <?= e($category['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="filter-actions">
        <button class="btn" type="submit">Apply</button>
        <?php if ($categoryId !== null || $term !== ''): ?>
            <a class="btn btn--ghost" href="<?= e(url('activities.php')) ?>">Clear</a>
        <?php endif; ?>
    </div>
</form>

<p class="result-count" role="status">
    <?= count($activities) ?> <?= count($activities) === 1 ? 'activity' : 'activities' ?> found
</p>

<?php if ($activities === []): ?>
    <div class="panel empty-state">
        <p>No activities match your search. Try a different word or category.</p>
    </div>
<?php else: ?>
    <div class="card-grid">
        <?php foreach ($activities as $activity): ?>
            <?php require __DIR__ . '/includes/activity-card.php'; ?>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>

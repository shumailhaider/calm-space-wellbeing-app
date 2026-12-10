<?php
/**
 * Single activity page (?id=).
 * Database operation: SELECT one row by id, bound as a parameter.
 */

declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';

$id = query_int('id');
$activity = $id !== null ? Activity::findPublished($id) : null;

if ($activity === null) {
    not_found('That activity does not exist or is no longer available.');
}

$embedUrl = youtube_embed_url($activity['video_url']);

$pageTitle   = $activity['title'];
$activeNav   = 'activities';
$pageScripts = ['js/api.js', 'js/activity.js'];
require __DIR__ . '/includes/header.php';
?>

<nav class="breadcrumb" aria-label="Breadcrumb">
    <a href="<?= e(url('activities.php')) ?>">Activities</a>
    <span aria-hidden="true">/</span>
    <a href="<?= e(url('activities.php?category=' . (int) $activity['category_id'])) ?>">
        <?= e($activity['category_name']) ?>
    </a>
</nav>

<article class="activity-detail" style="--hue: <?= category_hue((int) $activity['category_id']) ?>">
    <header>
        <p class="card-meta">
            <span class="tag"><?= e($activity['category_name']) ?></span>
            <span><?= (int) $activity['duration_minutes'] ?> minutes</span>
        </p>
        <h1><?= e($activity['title']) ?></h1>
        <p class="lead"><?= e($activity['summary']) ?></p>
    </header>

    <?php if (!empty($activity['image_path'])): ?>
        <img class="detail-image" src="<?= e(url($activity['image_path'])) ?>" alt="">
    <?php endif; ?>

    <?php if (current_user() !== null): ?>
        <!-- Sent by assets/js/activity.js with fetch(); no page reload. -->
        <form id="add-to-plan" class="add-to-plan panel" data-activity-id="<?= (int) $activity['id'] ?>">
            <div class="field">
                <label for="plan-date">Add to my plan for</label>
                <input id="plan-date" name="planned_date" type="date" required value="<?= e(date('Y-m-d')) ?>">
            </div>
            <button class="btn" type="submit">Add to my plan</button>
            <p id="add-to-plan-message" class="form-message" role="status" aria-live="polite"></p>
        </form>
    <?php else: ?>
        <p class="panel add-to-plan">
            <a href="<?= e(url('login.php?next=' . urlencode('activity.php?id=' . (int) $activity['id']))) ?>">Log in</a>
            or <a href="<?= e(url('register.php')) ?>">create an account</a> to add this to your plan.
        </p>
    <?php endif; ?>

    <div class="panel prose">
        <h2>How to do it</h2>
        <?php // nl2br keeps the admin's line breaks; e() runs first so it stays safe. ?>
        <p><?= nl2br(e($activity['description'])) ?></p>
    </div>

    <?php if ($embedUrl !== null): ?>
        <div class="video-wrap">
            <iframe src="<?= e($embedUrl) ?>"
                    title="Video: <?= e($activity['title']) ?>"
                    loading="lazy"
                    allow="accelerometer; encrypted-media; gyroscope; picture-in-picture"
                    allowfullscreen></iframe>
        </div>
    <?php endif; ?>

    <?php // Only http(s) links are printed, so a stored "javascript:" URL can never run. ?>
    <?php if (!empty($activity['external_link']) && preg_match('~^https?://~i', $activity['external_link'])): ?>
        <p>
            <a href="<?= e($activity['external_link']) ?>" rel="noopener noreferrer" target="_blank">
                Read more about this (opens in a new tab)
            </a>
        </p>
    <?php endif; ?>
</article>

<?php require __DIR__ . '/includes/footer.php'; ?>

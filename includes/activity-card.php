<?php
/**
 * One activity card (presentation tier). Expects $activity (array row).
 * Shared by the home page and the activities list so they look identical.
 */
?>
<article class="card" style="--hue: <?= category_hue((int) $activity['category_id']) ?>">
    <?php if (!empty($activity['image_path'])): ?>
        <img class="card-image" src="<?= e(url($activity['image_path'])) ?>" alt="" loading="lazy">
    <?php else: ?>
        <div class="card-image card-image--placeholder" aria-hidden="true"></div>
    <?php endif; ?>
    <div class="card-body">
        <p class="card-meta">
            <span class="tag"><?= e($activity['category_name']) ?></span>
            <span><?= (int) $activity['duration_minutes'] ?> min</span>
        </p>
        <h3 class="card-title">
            <a href="<?= e(url('activity.php?id=' . (int) $activity['id'])) ?>">
                <?= e($activity['title']) ?>
            </a>
        </h3>
        <p><?= e($activity['summary']) ?></p>
    </div>
</article>

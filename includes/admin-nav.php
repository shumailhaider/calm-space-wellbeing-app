<?php
/**
 * Sub-navigation shown at the top of every admin page.
 * Expects $adminNav to name the current section.
 */
$adminLinks = [
    'dashboard'  => ['Dashboard', 'admin/index.php'],
    'activities' => ['Activities', 'admin/activities.php'],
    'categories' => ['Categories', 'admin/categories.php'],
    'breathing'  => ['Breathing', 'admin/breathing.php'],
];
?>
<nav class="admin-nav" aria-label="Admin">
    <span class="admin-badge">Admin</span>
    <ul>
        <?php foreach ($adminLinks as $key => [$label, $path]): ?>
            <li>
                <a href="<?= e(url($path)) ?>" <?= ($adminNav ?? '') === $key ? 'aria-current="page"' : '' ?>>
                    <?= e($label) ?>
                </a>
            </li>
        <?php endforeach; ?>
    </ul>
</nav>

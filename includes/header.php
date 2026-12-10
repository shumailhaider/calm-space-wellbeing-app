<?php
/**
 * Shared page header (presentation tier).
 * Expects: $pageTitle (string) and $activeNav (string) set by the page.
 * Optional: $pageScripts (array of JS files under assets/) printed by footer.php.
 */
$pageTitle = $pageTitle ?? APP_NAME;
$activeNav = $activeNav ?? '';
$user      = current_user();

// Navigation items: key => [label, link]. Extra items depend on who is logged in.
$navItems = [
    'home'       => ['Home', url()],
    'activities' => ['Activities', url('activities.php')],
    'breathe'    => ['Breathe', url('breathe.php')],
];
if ($user !== null) {
    $navItems['diary'] = ['My plan', url('diary.php')];
}
if (is_admin()) {
    $navItems['admin'] = ['Admin', url('admin/index.php')];
}
if ($user !== null) {
    $navItems['account'] = ['Account', url('account.php')];
}
?>
<!DOCTYPE html>
<html lang="en-GB">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="<?= e(APP_NAME) ?>: mental wellbeing activities and a personal plan.">
    <!-- Read by assets/js/api.js: where the API lives and the CSRF token to send. -->
    <meta name="app-base" content="<?= e(BASE_URL) ?>">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <title><?= e($pageTitle === APP_NAME ? APP_NAME : $pageTitle . ' | ' . APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>">
</head>
<body>
<a class="skip-link" href="#main">Skip to main content</a>

<header class="site-header">
    <div class="container header-inner">
        <a class="brand" href="<?= e(url()) ?>">
            <span class="brand-mark" aria-hidden="true"></span>
            <?= e(APP_NAME) ?>
        </a>
        <nav aria-label="Main">
            <ul class="nav-list">
                <?php foreach ($navItems as $key => [$label, $link]): ?>
                    <li>
                        <a href="<?= e($link) ?>"
                           <?= $key === $activeNav ? 'aria-current="page"' : '' ?>>
                            <?= e($label) ?>
                        </a>
                    </li>
                <?php endforeach; ?>

                <?php if ($user === null): ?>
                    <li><a href="<?= e(url('login.php')) ?>" <?= $activeNav === 'login' ? 'aria-current="page"' : '' ?>>Log in</a></li>
                    <li><a class="nav-cta" href="<?= e(url('register.php')) ?>" <?= $activeNav === 'register' ? 'aria-current="page"' : '' ?>>Sign up</a></li>
                <?php else: ?>
                    <li>
                        <!-- Logout is a POST with a CSRF token, so a link on another
                             site cannot log the user out. -->
                        <form class="nav-logout" method="post" action="<?= e(url('logout.php')) ?>">
                            <?= csrf_field() ?>
                            <button type="submit">Log out <span class="visually-hidden"><?= e($user['username']) ?></span></button>
                        </form>
                    </li>
                <?php endif; ?>
            </ul>
        </nav>
    </div>
</header>

<main id="main" class="container" tabindex="-1">
<?php foreach (take_flashes() as $flash): ?>
    <div class="alert alert--<?= e($flash['type']) ?>" role="status"><?= e($flash['message']) ?></div>
<?php endforeach; ?>

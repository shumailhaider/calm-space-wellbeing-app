<?php
/**
 * Login page.
 * Database operations: SELECT (find user), UPDATE (only if the stored hash
 * needs upgrading to a newer algorithm).
 */

declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';

// Where to go after logging in, e.g. back to the activity they were viewing.
$next = safe_next(query_string('next', 200) ?: post_string('next', 200)) ?? 'diary.php';

if (current_user() !== null) {
    redirect($next);
}

$error = '';
$login = '';

if (is_post()) {
    $login    = post_string('login', 255);
    $password = $_POST['password'] ?? '';

    if (!csrf_form_is_valid()) {
        $error = 'Your session expired. Please try again.';
    } elseif ($login === '' || !is_string($password) || $password === '') {
        $error = 'Enter your username or email and your password.';
    } else {
        $user = User::findForLogin($login);

        // Always run password_verify, even for unknown users, so the response
        // time does not reveal which usernames exist. The fallback is the hash
        // of a random value nobody knows.
        $hash  = $user['password_hash'] ?? '$2y$10$cMxC3NxSZiVM5ekhImg5luHpY6BWOqJBbp4jZylEuGwOx4wuKm.IK';
        $valid = password_verify($password, $hash) && $user !== null;

        if ($valid) {
            if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
                User::updatePassword((int) $user['id'], $password);
            }
            login_user($user);
            flash('success', 'Welcome back, ' . $user['username'] . '.');
            redirect($next);
        }

        // Same message whether the username or the password was wrong.
        $error = 'Incorrect username/email or password.';
    }
}

$pageTitle = 'Log in';
$activeNav = 'login';
require __DIR__ . '/includes/header.php';
?>

<section class="auth-card panel">
    <h1>Log in</h1>

    <?php if ($error !== ''): ?>
        <div class="alert alert--error" role="alert"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="post" action="<?= e(url('login.php')) ?>" class="stack">
        <?= csrf_field() ?>
        <input type="hidden" name="next" value="<?= e($next) ?>">

        <div class="field">
            <label for="login">Username or email</label>
            <input id="login" name="login" type="text" required maxlength="255"
                   autocomplete="username" value="<?= e($login) ?>">
        </div>

        <div class="field">
            <label for="password">Password</label>
            <input id="password" name="password" type="password" required
                   maxlength="72" autocomplete="current-password">
        </div>

        <button class="btn" type="submit">Log in</button>
    </form>

    <p class="auth-switch">New here? <a href="<?= e(url('register.php')) ?>">Create an account</a></p>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>

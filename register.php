<?php
/**
 * Registration page.
 * Database operations: SELECT (is the username/email taken?) and INSERT (new user).
 * Pattern: Post/Redirect/Get - after a successful POST we redirect, so
 * refreshing the page cannot submit the form twice.
 */

declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/form-error.php';

if (current_user() !== null) {
    redirect('diary.php');
}

$errors = [];
$username = '';
$email = '';

if (is_post()) {
    $username        = post_string('username', 50);
    $email           = post_string('email', 255);
    $password        = $_POST['password'] ?? '';
    $passwordConfirm = $_POST['password_confirm'] ?? '';

    if (!csrf_form_is_valid()) {
        $errors['form'] = 'Your session expired. Please try again.';
    }

    // --- Server-side validation (the browser checks too, but can be bypassed) ---
    if (preg_match('/^[A-Za-z0-9_]{3,30}$/', $username) !== 1) {
        $errors['username'] = 'Use 3 to 30 letters, numbers or underscores.';
    } elseif (User::usernameExists($username)) {
        $errors['username'] = 'That username is already taken.';
    }

    if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        $errors['email'] = 'Enter a valid email address, like name@example.com.';
    } elseif (User::emailExists($email)) {
        $errors['email'] = 'An account with that email already exists.';
    }

    if (!is_string($password) || mb_strlen($password) < 8 || mb_strlen($password) > 72) {
        // 72 is the most bcrypt uses, so longer passwords would be silently cut.
        $errors['password'] = 'Use between 8 and 72 characters.';
    } elseif ($password !== $passwordConfirm) {
        $errors['password_confirm'] = 'The passwords do not match.';
    }

    if ($errors === []) {
        try {
            $userId = User::create($username, $email, $password);
            login_user(['id' => $userId]);
            flash('success', 'Welcome, ' . $username . '! Your account is ready.');
            redirect('diary.php');
        } catch (PDOException $e) {
            // 23000 = duplicate key: someone registered the same name a moment ago.
            if ($e->getCode() !== '23000') {
                throw $e;
            }
            $errors['form'] = 'That username or email was just taken. Please choose another.';
        }
    }
}

$pageTitle = 'Create an account';
$activeNav = 'register';
require __DIR__ . '/includes/header.php';
?>

<section class="auth-card panel">
    <h1>Create an account</h1>
    <p class="lead">Save activities to your own plan and track how you are getting on.</p>

    <?php if (isset($errors['form'])): ?>
        <div class="alert alert--error" role="alert"><?= e($errors['form']) ?></div>
    <?php elseif ($errors !== []): ?>
        <div class="alert alert--error" role="alert">Please fix the highlighted fields.</div>
    <?php endif; ?>

    <form method="post" action="<?= e(url('register.php')) ?>" class="stack" novalidate>
        <?= csrf_field() ?>

        <div class="field">
            <label for="username">Username</label>
            <input id="username" name="username" type="text" required
                   minlength="3" maxlength="30" pattern="[A-Za-z0-9_]+"
                   autocomplete="username" value="<?= e($username) ?>"
                   <?= field_attrs($errors, 'username') ?>>
            <?= field_error($errors, 'username') ?>
        </div>

        <div class="field">
            <label for="email">Email</label>
            <input id="email" name="email" type="email" required maxlength="255"
                   autocomplete="email" value="<?= e($email) ?>"
                   <?= field_attrs($errors, 'email') ?>>
            <?= field_error($errors, 'email') ?>
        </div>

        <div class="field">
            <label for="password">Password <span class="hint">(at least 8 characters)</span></label>
            <input id="password" name="password" type="password" required
                   minlength="8" maxlength="72" autocomplete="new-password"
                   <?= field_attrs($errors, 'password') ?>>
            <?= field_error($errors, 'password') ?>
        </div>

        <div class="field">
            <label for="password_confirm">Confirm password</label>
            <input id="password_confirm" name="password_confirm" type="password" required
                   minlength="8" maxlength="72" autocomplete="new-password"
                   <?= field_attrs($errors, 'password_confirm') ?>>
            <?= field_error($errors, 'password_confirm') ?>
        </div>

        <button class="btn" type="submit">Create account</button>
    </form>

    <p class="auth-switch">Already have an account? <a href="<?= e(url('login.php')) ?>">Log in</a></p>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>

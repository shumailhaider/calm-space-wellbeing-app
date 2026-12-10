<?php
/**
 * Account page: the user's details and a change-password form.
 * Database operations: SELECT (current hash), UPDATE (new hash).
 */

declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/form-error.php';

$user = require_login();
$errors = [];

if (is_post()) {
    $current = $_POST['current_password'] ?? '';
    $new     = $_POST['new_password'] ?? '';
    $confirm = $_POST['new_password_confirm'] ?? '';

    if (!csrf_form_is_valid()) {
        $errors['form'] = 'Your session expired. Please try again.';
    } elseif (!is_string($current) || !password_verify($current, User::passwordHash((int) $user['id']) ?? '')) {
        $errors['current_password'] = 'Your current password is not correct.';
    } elseif (!is_string($new) || mb_strlen($new) < 8 || mb_strlen($new) > 72) {
        $errors['new_password'] = 'Use between 8 and 72 characters.';
    } elseif ($new === $current) {
        $errors['new_password'] = 'Choose a password different from your current one.';
    } elseif ($new !== $confirm) {
        $errors['new_password_confirm'] = 'The new passwords do not match.';
    }

    if ($errors === []) {
        User::updatePassword((int) $user['id'], $new);
        session_regenerate_id(true);   // new session id after a credential change
        flash('success', 'Your password has been changed.');
        redirect('account.php');
    }
}

$pageTitle = 'Your account';
$activeNav = 'account';
require __DIR__ . '/includes/header.php';
?>

<h1>Your account</h1>

<div class="admin-columns">
    <section class="panel" aria-labelledby="details-heading">
        <h2 id="details-heading">Details</h2>
        <dl class="details-list">
            <dt>Username</dt><dd><?= e($user['username']) ?></dd>
            <dt>Email</dt><dd><?= e($user['email']) ?></dd>
            <dt>Account type</dt><dd><?= $user['role'] === 'admin' ? 'Administrator' : 'Standard user' ?></dd>
            <dt>Member since</dt><dd><?= e(date('j F Y', strtotime($user['created_at']))) ?></dd>
        </dl>
    </section>

    <section class="panel" aria-labelledby="password-heading">
        <h2 id="password-heading">Change password</h2>

        <?php if (isset($errors['form'])): ?>
            <div class="alert alert--error" role="alert"><?= e($errors['form']) ?></div>
        <?php endif; ?>

        <form method="post" action="<?= e(url('account.php')) ?>" class="stack" novalidate>
            <?= csrf_field() ?>
            <!-- Hidden username helps password managers update the right entry. -->
            <input type="text" name="username" value="<?= e($user['username']) ?>" autocomplete="username" hidden>

            <div class="field">
                <label for="current_password">Current password</label>
                <input id="current_password" name="current_password" type="password" required
                       autocomplete="current-password" maxlength="72" <?= field_attrs($errors, 'current_password') ?>>
                <?= field_error($errors, 'current_password') ?>
            </div>
            <div class="field">
                <label for="new_password">New password <span class="hint">(at least 8 characters)</span></label>
                <input id="new_password" name="new_password" type="password" required minlength="8" maxlength="72"
                       autocomplete="new-password" <?= field_attrs($errors, 'new_password') ?>>
                <?= field_error($errors, 'new_password') ?>
            </div>
            <div class="field">
                <label for="new_password_confirm">Confirm new password</label>
                <input id="new_password_confirm" name="new_password_confirm" type="password" required
                       minlength="8" maxlength="72" autocomplete="new-password"
                       <?= field_attrs($errors, 'new_password_confirm') ?>>
                <?= field_error($errors, 'new_password_confirm') ?>
            </div>
            <button class="btn" type="submit">Change password</button>
        </form>
    </section>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>

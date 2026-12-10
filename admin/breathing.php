<?php
/**
 * Admin: manage breathing patterns used by the breathing tool.
 * Database operations: SELECT, INSERT, UPDATE, DELETE.
 * ?edit=ID loads a pattern into the form; otherwise the form adds a new one.
 * Every change is a POST with a CSRF token, then a redirect (PRG).
 */

declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/form-error.php';

require_admin();

$editId  = query_int('edit');
$editing = $editId !== null ? BreathingPattern::find($editId) : null;

$values = [
    'name'             => $editing['name'] ?? '',
    'description'      => $editing['description'] ?? '',
    'inhale_seconds'   => (int) ($editing['inhale_seconds'] ?? 4),
    'hold_in_seconds'  => (int) ($editing['hold_in_seconds'] ?? 0),
    'exhale_seconds'   => (int) ($editing['exhale_seconds'] ?? 4),
    'hold_out_seconds' => (int) ($editing['hold_out_seconds'] ?? 0),
    'default_cycles'   => (int) ($editing['default_cycles'] ?? 5),
    'is_active'        => (int) ($editing['is_active'] ?? 1),
];
$errors = [];

if (is_post()) {
    if (!csrf_form_is_valid()) {
        flash('error', 'Your session expired. Please try again.');
        redirect('admin/breathing.php');
    }

    $action = post_string('action', 10);
    $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT) ?: null;

    if ($action === 'delete' && $id !== null && ($pattern = BreathingPattern::find($id)) !== null) {
        $used = BreathingPattern::sessionCount($id);
        if ($used > 0) {
            flash('error', '"' . $pattern['name'] . '" is used by ' . $used . ' saved '
                . ($used === 1 ? 'session' : 'sessions') . '. Untick "Available to users" to hide it instead.');
        } else {
            BreathingPattern::delete($id);
            flash('success', 'Deleted "' . $pattern['name'] . '".');
        }
        redirect('admin/breathing.php');
    }

    if ($action === 'save') {
        $values = [
            'name'        => post_string('name', 60),
            'description' => post_string('description', 255),
            'is_active'   => isset($_POST['is_active']) ? 1 : 0,
        ];
        foreach (BreathingPattern::LIMITS as $field => [$min, $max]) {
            $number = filter_input(INPUT_POST, $field, FILTER_VALIDATE_INT,
                ['options' => ['min_range' => $min, 'max_range' => $max]]);
            $values[$field] = is_int($number) ? $number : (int) ($_POST[$field] ?? 0);
            if (!is_int($number)) {
                $errors[$field] = "Enter a whole number from $min to $max.";
            }
        }

        if (mb_strlen($values['name']) < 2) {
            $errors['name'] = 'Enter a name of at least 2 characters.';
        } elseif (BreathingPattern::nameTaken($values['name'], $id)) {
            $errors['name'] = 'A pattern with that name already exists.';
        }

        if ($errors === []) {
            $data = $values;
            $data['description'] = $values['description'] ?: null;
            if ($id !== null && BreathingPattern::find($id) !== null) {
                BreathingPattern::update($id, $data);
                flash('success', 'Saved "' . $values['name'] . '".');
            } else {
                BreathingPattern::create($data);
                flash('success', 'Added "' . $values['name'] . '".');
            }
            redirect('admin/breathing.php');
        }
        $editing = $id !== null ? BreathingPattern::find($id) : null;   // keep the form in edit mode
    }
}

$patterns = BreathingPattern::allWithUsage();
$fieldLabels = [
    'inhale_seconds'   => 'Breathe in',
    'hold_in_seconds'  => 'Hold (full)',
    'exhale_seconds'   => 'Breathe out',
    'hold_out_seconds' => 'Hold (empty)',
    'default_cycles'   => 'Suggested cycles',
];

$pageTitle   = 'Breathing patterns';
$activeNav   = 'admin';
$adminNav    = 'breathing';
$pageScripts = ['js/admin.js'];
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/admin-nav.php';
?>

<h1>Breathing patterns</h1>
<p class="lead">These patterns appear in the <a href="<?= e(url('breathe.php')) ?>">guided breathing tool</a>. Times are in seconds; a hold of 0 is skipped.</p>

<div class="admin-columns admin-columns--form-right">
    <section aria-labelledby="patterns-heading">
        <h2 id="patterns-heading" class="visually-hidden">Existing patterns</h2>
        <div class="table-wrap panel">
            <table class="data-table">
                <thead>
                    <tr>
                        <th scope="col">Pattern</th>
                        <th scope="col" class="nowrap">Timing (s)<span class="visually-hidden">: in, hold, out, hold</span></th>
                        <th scope="col">Cycles</th>
                        <th scope="col">Sessions</th>
                        <th scope="col">Status</th>
                        <th scope="col"><span class="visually-hidden">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($patterns as $pattern): ?>
                        <tr>
                            <th scope="row"><?= e($pattern['name']) ?></th>
                            <td class="nowrap"><?= (int) $pattern['inhale_seconds'] ?> · <?= (int) $pattern['hold_in_seconds'] ?> · <?= (int) $pattern['exhale_seconds'] ?> · <?= (int) $pattern['hold_out_seconds'] ?></td>
                            <td><?= (int) $pattern['default_cycles'] ?></td>
                            <td><?= (int) $pattern['session_count'] ?></td>
                            <td><span class="status-pill" data-status="<?= $pattern['is_active'] ? 'done' : 'skipped' ?>"><?= $pattern['is_active'] ? 'Available' : 'Hidden' ?></span></td>
                            <td class="row-actions">
                                <a class="btn btn--small btn--ghost" href="<?= e(url('admin/breathing.php?edit=' . (int) $pattern['id'])) ?>">
                                    Edit<span class="visually-hidden"> <?= e($pattern['name']) ?></span>
                                </a>
                                <form method="post" action="<?= e(url('admin/breathing.php')) ?>" class="inline-form"
                                      data-confirm="Delete the &quot;<?= e($pattern['name']) ?>&quot; pattern?">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int) $pattern['id'] ?>">
                                    <button class="btn btn--small btn--danger" type="submit">Delete<span class="visually-hidden"> <?= e($pattern['name']) ?></span></button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section class="panel" aria-labelledby="form-heading">
        <h2 id="form-heading"><?= $editing ? 'Edit "' . e($editing['name']) . '"' : 'Add a pattern' ?></h2>
        <?php if ($errors !== []): ?>
            <div class="alert alert--error" role="alert">Please fix the highlighted fields.</div>
        <?php endif; ?>

        <form method="post" action="<?= e(url('admin/breathing.php' . ($editing ? '?edit=' . (int) $editing['id'] : ''))) ?>" class="stack" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save">
            <?php if ($editing): ?>
                <input type="hidden" name="id" value="<?= (int) $editing['id'] ?>">
            <?php endif; ?>

            <div class="field">
                <label for="name">Name</label>
                <input id="name" name="name" type="text" required maxlength="60"
                       value="<?= e($values['name']) ?>" <?= field_attrs($errors, 'name') ?>>
                <?= field_error($errors, 'name') ?>
            </div>
            <div class="field">
                <label for="description">Description <span class="hint">(optional)</span></label>
                <textarea id="description" name="description" rows="2" maxlength="255"><?= e($values['description']) ?></textarea>
            </div>

            <div class="timing-grid">
                <?php foreach (BreathingPattern::LIMITS as $field => [$min, $max]): ?>
                    <div class="field">
                        <label for="<?= e($field) ?>"><?= e($fieldLabels[$field]) ?></label>
                        <input id="<?= e($field) ?>" name="<?= e($field) ?>" type="number" required
                               min="<?= $min ?>" max="<?= $max ?>" value="<?= (int) $values[$field] ?>"
                               <?= field_attrs($errors, $field) ?>>
                        <?= field_error($errors, $field) ?>
                    </div>
                <?php endforeach; ?>
            </div>

            <label class="checkbox">
                <input type="checkbox" name="is_active" <?= $values['is_active'] ? 'checked' : '' ?>>
                Available to users
            </label>

            <div class="form-actions">
                <button class="btn" type="submit"><?= $editing ? 'Save changes' : 'Add pattern' ?></button>
                <?php if ($editing): ?>
                    <a class="btn btn--ghost" href="<?= e(url('admin/breathing.php')) ?>">Cancel</a>
                <?php endif; ?>
            </div>
        </form>
    </section>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>

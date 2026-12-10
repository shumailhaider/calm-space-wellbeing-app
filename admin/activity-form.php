<?php
/**
 * Admin: add a new activity (no ?id) or edit one (?id=5).
 * Database operations: SELECT (load), INSERT (add) or UPDATE (edit).
 * Uses Post/Redirect/Get: a successful save redirects to the list.
 */

declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/form-error.php';
require __DIR__ . '/../includes/upload.php';

require_admin();

// --- Load the activity when editing ------------------------------------------
$id = query_int('id');
$existing = null;
if ($id !== null) {
    $existing = Activity::find($id);
    if ($existing === null) {
        not_found('That activity does not exist.');
    }
}
$isEdit = $existing !== null;

$categories = Category::allWithCounts();
if ($categories === []) {
    flash('info', 'Create a category before adding activities.');
    redirect('admin/categories.php');
}

// Form values: start from the saved activity (edit) or sensible defaults (add).
$values = [
    'title'            => $existing['title'] ?? '',
    'category_id'      => (int) ($existing['category_id'] ?? 0),
    'summary'          => $existing['summary'] ?? '',
    'description'      => $existing['description'] ?? '',
    'duration_minutes' => (int) ($existing['duration_minutes'] ?? 10),
    'video_url'        => $existing['video_url'] ?? '',
    'external_link'    => $existing['external_link'] ?? '',
    'is_published'     => (int) ($existing['is_published'] ?? 1),
];
$errors = [];

if (is_post()) {
    // --- Read and validate every field on the server -------------------------
    $values = [
        'title'            => post_string('title', 120),
        'category_id'      => (int) filter_input(INPUT_POST, 'category_id', FILTER_VALIDATE_INT),
        'summary'          => post_string('summary', 255),
        'description'      => post_string('description', 5000),
        'duration_minutes' => (int) filter_input(INPUT_POST, 'duration_minutes', FILTER_VALIDATE_INT),
        'video_url'        => post_string('video_url', 255),
        'external_link'    => post_string('external_link', 255),
        'is_published'     => isset($_POST['is_published']) ? 1 : 0,
    ];

    if (!csrf_form_is_valid()) {
        $errors['form'] = 'Your session expired. Please try again.';
    }
    if (mb_strlen($values['title']) < 3) {
        $errors['title'] = 'Enter a title of at least 3 characters.';
    }
    if (Category::find($values['category_id']) === null) {
        $errors['category_id'] = 'Choose a category.';
    }
    if (mb_strlen($values['summary']) < 10) {
        $errors['summary'] = 'Write a short summary (at least 10 characters).';
    }
    if (mb_strlen($values['description']) < 20) {
        $errors['description'] = 'Explain how to do the activity (at least 20 characters).';
    }
    if ($values['duration_minutes'] < 1 || $values['duration_minutes'] > 240) {
        $errors['duration_minutes'] = 'Enter a length between 1 and 240 minutes.';
    }
    if ($values['video_url'] !== '' && youtube_embed_url($values['video_url']) === null) {
        $errors['video_url'] = 'Only YouTube links can be embedded, e.g. https://www.youtube.com/watch?v=...';
    }
    if ($values['external_link'] !== ''
        && (filter_var($values['external_link'], FILTER_VALIDATE_URL) === false
            || preg_match('~^https?://~i', $values['external_link']) !== 1)) {
        $errors['external_link'] = 'Enter a full web address starting with https://';
    }

    // --- Image: only handled once everything else is valid -------------------
    $oldImage = $existing['image_path'] ?? null;
    $newImage = $oldImage;
    if ($errors === []) {
        try {
            $uploaded = save_uploaded_image('image');
            if ($uploaded !== null) {
                $newImage = $uploaded;
            } elseif (isset($_POST['remove_image'])) {
                $newImage = null;
            }
        } catch (RuntimeException $e) {
            $errors['image'] = $e->getMessage();
        }
    }

    if ($errors === []) {
        $data = $values;
        $data['image_path']    = $newImage;
        $data['video_url']     = $values['video_url'] ?: null;      // empty -> NULL
        $data['external_link'] = $values['external_link'] ?: null;

        if ($isEdit) {
            Activity::update($id, $data);
            flash('success', 'Saved changes to "' . $values['title'] . '".');
        } else {
            Activity::create($data);
            flash('success', 'Added "' . $values['title'] . '".');
        }

        // The old file is only removed after the database no longer points to it.
        if ($oldImage !== null && $oldImage !== $newImage) {
            delete_uploaded_image($oldImage);
        }
        redirect('admin/activities.php');
    }
}

$pageTitle = $isEdit ? 'Edit activity' : 'Add activity';
$activeNav = 'admin';
$adminNav  = 'activities';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/admin-nav.php';
?>

<p class="breadcrumb"><a href="<?= e(url('admin/activities.php')) ?>">&larr; All activities</a></p>
<h1><?= e($pageTitle) ?></h1>

<?php if (isset($errors['form'])): ?>
    <div class="alert alert--error" role="alert"><?= e($errors['form']) ?></div>
<?php elseif ($errors !== []): ?>
    <div class="alert alert--error" role="alert">Please fix the highlighted fields.</div>
<?php endif; ?>

<!-- enctype multipart/form-data is required for file uploads. -->
<form class="panel admin-form stack" method="post" enctype="multipart/form-data"
      action="<?= e(url('admin/activity-form.php' . ($isEdit ? '?id=' . (int) $id : ''))) ?>" novalidate>
    <?= csrf_field() ?>

    <div class="form-row">
        <div class="field field--wide">
            <label for="title">Title</label>
            <input id="title" name="title" type="text" required maxlength="120"
                   value="<?= e($values['title']) ?>" <?= field_attrs($errors, 'title') ?>>
            <?= field_error($errors, 'title') ?>
        </div>
        <div class="field">
            <label for="category_id">Category</label>
            <select id="category_id" name="category_id" required <?= field_attrs($errors, 'category_id') ?>>
                <option value="">Choose…</option>
                <?php foreach ($categories as $category): ?>
                    <option value="<?= (int) $category['id'] ?>"
                        <?= (int) $category['id'] === $values['category_id'] ? 'selected' : '' ?>>
                        <?= e($category['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?= field_error($errors, 'category_id') ?>
        </div>
        <div class="field field--narrow">
            <label for="duration_minutes">Minutes</label>
            <input id="duration_minutes" name="duration_minutes" type="number" min="1" max="240" required
                   value="<?= (int) $values['duration_minutes'] ?>" <?= field_attrs($errors, 'duration_minutes') ?>>
            <?= field_error($errors, 'duration_minutes') ?>
        </div>
    </div>

    <div class="field">
        <label for="summary">Summary <span class="hint">(shown on cards, up to 255 characters)</span></label>
        <input id="summary" name="summary" type="text" required maxlength="255"
               value="<?= e($values['summary']) ?>" <?= field_attrs($errors, 'summary') ?>>
        <?= field_error($errors, 'summary') ?>
    </div>

    <div class="field">
        <label for="description">How to do it</label>
        <textarea id="description" name="description" rows="7" required maxlength="5000"
                  <?= field_attrs($errors, 'description') ?>><?= e($values['description']) ?></textarea>
        <?= field_error($errors, 'description') ?>
    </div>

    <fieldset class="field-group">
        <legend>Image <span class="hint">(optional: JPG, PNG or WebP, up to 2 MB)</span></legend>
        <?php if (!empty($existing['image_path'])): ?>
            <div class="current-image">
                <img src="<?= e(url($existing['image_path'])) ?>" alt="Current image">
                <label class="checkbox"><input type="checkbox" name="remove_image"> Remove current image</label>
            </div>
        <?php endif; ?>
        <label for="image" class="visually-hidden">Upload an image</label>
        <input id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp"
               <?= field_attrs($errors, 'image') ?>>
        <?= field_error($errors, 'image') ?>
        <p class="hint">Only use images you own or that are free to use, and list their licence in the report.</p>
    </fieldset>

    <div class="form-row">
        <div class="field">
            <label for="video_url">YouTube video <span class="hint">(optional)</span></label>
            <input id="video_url" name="video_url" type="url" maxlength="255"
                   placeholder="https://www.youtube.com/watch?v=…"
                   value="<?= e($values['video_url']) ?>" <?= field_attrs($errors, 'video_url') ?>>
            <?= field_error($errors, 'video_url') ?>
        </div>
        <div class="field">
            <label for="external_link">Further reading link <span class="hint">(optional)</span></label>
            <input id="external_link" name="external_link" type="url" maxlength="255"
                   placeholder="https://www.nhs.uk/…"
                   value="<?= e($values['external_link']) ?>" <?= field_attrs($errors, 'external_link') ?>>
            <?= field_error($errors, 'external_link') ?>
        </div>
    </div>

    <label class="checkbox">
        <input type="checkbox" name="is_published" <?= $values['is_published'] ? 'checked' : '' ?>>
        Published (visible to users)
    </label>

    <div class="form-actions">
        <button class="btn" type="submit"><?= $isEdit ? 'Save changes' : 'Add activity' ?></button>
        <a class="btn btn--ghost" href="<?= e(url('admin/activities.php')) ?>">Cancel</a>
    </div>
</form>

<?php require __DIR__ . '/../includes/footer.php'; ?>

<?php
/**
 * "My plan" - the user's personal plan/diary (login required).
 *
 * PHP renders the page shell and the add form. The list itself is loaded
 * and kept up to date by assets/js/diary.js through api/diary.php, so
 * adding, ticking off, editing and deleting never reload the page.
 */

declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';

$user = require_login();

// Activities for the "choose an activity" dropdown, grouped by category.
$activitiesByCategory = [];
foreach (Activity::search(null, '') as $activity) {
    $activitiesByCategory[$activity['category_name']][] = $activity;
}

// Pre-select an activity if we arrived from ?activity=ID.
$preselected = query_int('activity');

$pageTitle   = 'My plan';
$activeNav   = 'diary';
$pageScripts = ['js/api.js', 'js/diary.js'];
require __DIR__ . '/includes/header.php';
?>

<h1>My plan</h1>
<p id="diary-summary" class="lead" tabindex="-1">Loading your plan…</p>

<!-- Results of actions are announced here (aria-live) for screen readers. -->
<div id="diary-status" class="alert" role="status" aria-live="polite" hidden></div>

<noscript>
    <div class="alert alert--error">Your plan needs JavaScript turned on to load.</div>
</noscript>

<div class="diary-layout">
    <section class="panel diary-add" aria-labelledby="add-heading">
        <h2 id="add-heading">Add to your plan</h2>
        <form id="add-entry-form" class="stack" novalidate>
            <div class="field">
                <label for="entry-activity">Activity</label>
                <select id="entry-activity" name="activity_id">
                    <option value="">My own activity (describe it below)</option>
                    <?php foreach ($activitiesByCategory as $categoryName => $activities): ?>
                        <optgroup label="<?= e($categoryName) ?>">
                            <?php foreach ($activities as $activity): ?>
                                <option value="<?= (int) $activity['id'] ?>"
                                    <?= (int) $activity['id'] === $preselected ? 'selected' : '' ?>>
                                    <?= e($activity['title']) ?> (<?= (int) $activity['duration_minutes'] ?> min)
                                </option>
                            <?php endforeach; ?>
                        </optgroup>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="field">
                <label for="entry-date">Date</label>
                <input id="entry-date" name="planned_date" type="date" required
                       value="<?= e(date('Y-m-d')) ?>">
            </div>

            <div class="field">
                <label for="entry-notes">Notes <span class="hint">(optional, unless it is your own activity)</span></label>
                <textarea id="entry-notes" name="notes" rows="3"
                          maxlength="<?= DiaryEntry::NOTES_MAX ?>"
                          placeholder="e.g. Before work, or how it went"></textarea>
            </div>

            <button class="btn" type="submit">Add to plan</button>
        </form>
    </section>

    <div class="diary-lists">
        <section aria-labelledby="upcoming-heading" aria-busy="true">
            <h2 id="upcoming-heading">Coming up</h2>
            <ol id="upcoming-list" class="entry-list"></ol>
            <p id="upcoming-empty" class="panel empty-state" hidden>Nothing planned yet.</p>
        </section>

        <section aria-labelledby="past-heading">
            <h2 id="past-heading">Earlier</h2>
            <ol id="past-list" class="entry-list"></ol>
            <p id="past-empty" class="panel empty-state" hidden>Past activities will appear here.</p>
        </section>
    </div>
</div>

<!-- Blueprint for one entry. diary.js copies it and fills in the text. -->
<template id="entry-template">
    <li class="entry">
        <div class="entry-head">
            <time class="entry-date"></time>
            <span class="status-pill"></span>
        </div>
        <h3 class="entry-title"></h3>
        <p class="entry-meta"></p>
        <p class="entry-notes"></p>

        <div class="entry-actions">
            <button type="button" class="btn btn--small" data-action="done">Mark done</button>
            <button type="button" class="btn btn--small btn--ghost" data-action="skipped">Skip</button>
            <button type="button" class="btn btn--small btn--ghost" data-action="planned">Undo</button>
            <button type="button" class="btn btn--small btn--ghost" data-action="edit">Edit</button>
            <button type="button" class="btn btn--small btn--danger" data-action="delete">Delete</button>
        </div>

        <form class="entry-edit stack" hidden novalidate>
            <div class="field">
                <label>Date <input name="planned_date" type="date" required></label>
            </div>
            <div class="field">
                <label>Notes <textarea name="notes" rows="2" maxlength="<?= DiaryEntry::NOTES_MAX ?>"></textarea></label>
            </div>
            <div class="entry-actions">
                <button type="submit" class="btn btn--small">Save</button>
                <button type="button" class="btn btn--small btn--ghost" data-action="cancel">Cancel</button>
            </div>
        </form>
    </li>
</template>

<?php require __DIR__ . '/includes/footer.php'; ?>

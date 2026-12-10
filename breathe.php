<?php
/**
 * Guided breathing tool (independent contribution).
 *
 * Patterns come from the database (managed in admin/breathing.php).
 * The animation and timer run in assets/js/breathe.js. Logged-in users'
 * completed sessions are saved with fetch() to api/breathing.php and
 * their history updates without a page reload. Guests can still use it.
 * Database operations: SELECT (patterns), plus INSERT/SELECT through the API.
 */

declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';

$patterns = BreathingPattern::active();
$loggedIn = current_user() !== null;

// Pattern data for JavaScript. JSON_HEX_* flags make it safe inside <script>.
$patternJson = json_encode(array_map(fn (array $p) => [
    'id'       => (int) $p['id'],
    'name'     => $p['name'],
    'inhale'   => (int) $p['inhale_seconds'],
    'holdIn'   => (int) $p['hold_in_seconds'],
    'exhale'   => (int) $p['exhale_seconds'],
    'holdOut'  => (int) $p['hold_out_seconds'],
    'cycles'   => (int) $p['default_cycles'],
], $patterns), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR);

/** "4 in · 4 hold · 4 out · 4 hold" */
function pattern_timing(array $p): string
{
    $parts = [$p['inhale_seconds'] . ' in'];
    if ((int) $p['hold_in_seconds'] > 0)  { $parts[] = $p['hold_in_seconds'] . ' hold'; }
    $parts[] = $p['exhale_seconds'] . ' out';
    if ((int) $p['hold_out_seconds'] > 0) { $parts[] = $p['hold_out_seconds'] . ' hold'; }
    return implode(' · ', $parts);
}

$pageTitle   = 'Guided breathing';
$activeNav   = 'breathe';
$pageScripts = ['js/api.js', 'js/breathe.js'];
require __DIR__ . '/includes/header.php';
?>

<h1>Guided breathing</h1>
<p class="lead">Choose a pattern, press start, and follow the circle. Breathe in as it grows and out as it shrinks.</p>

<?php if ($patterns === []): ?>
    <p class="panel empty-state">No breathing patterns are available right now.</p>
<?php else: ?>

<div class="breathe-layout">
    <section class="panel breathe-setup" aria-labelledby="setup-heading">
        <h2 id="setup-heading">Your session</h2>
        <form id="breathe-form" class="stack">
            <fieldset class="pattern-list">
                <legend>Pattern <span class="hint">(seconds)</span></legend>
                <?php foreach ($patterns as $index => $pattern): ?>
                    <label class="pattern-option">
                        <input type="radio" name="pattern" value="<?= (int) $pattern['id'] ?>" <?= $index === 0 ? 'checked' : '' ?>>
                        <span class="pattern-text">
                            <strong><?= e($pattern['name']) ?></strong>
                            <span class="pattern-timing"><?= e(pattern_timing($pattern)) ?></span>
                            <?php if ($pattern['description']): ?>
                                <span class="pattern-description"><?= e($pattern['description']) ?></span>
                            <?php endif; ?>
                        </span>
                    </label>
                <?php endforeach; ?>
            </fieldset>

            <div class="field">
                <label for="cycles">Number of cycles</label>
                <input id="cycles" name="cycles" type="number" min="1" max="20" required
                       value="<?= (int) $patterns[0]['default_cycles'] ?>">
                <p class="hint" id="session-length" aria-live="polite"></p>
            </div>
        </form>
    </section>

    <section class="breathe-stage panel" aria-labelledby="stage-heading">
        <h2 id="stage-heading" class="visually-hidden">Breathing exercise</h2>

        <div class="breath-circle-wrap" aria-hidden="true">
            <div class="breath-circle" id="breath-circle"></div>
            <div class="breath-count" id="breath-count"></div>
        </div>

        <!-- The phase is announced to screen readers; the countdown is visual only. -->
        <p class="breath-phase" id="breath-phase" role="status" aria-live="assertive">Ready when you are</p>
        <p class="breath-progress" id="breath-progress">&nbsp;</p>

        <div class="breathe-controls">
            <button type="button" class="btn" id="start-btn">Start</button>
            <button type="button" class="btn btn--ghost" id="pause-btn" hidden>Pause</button>
            <button type="button" class="btn btn--ghost" id="stop-btn" hidden>Finish early</button>
        </div>
        <p class="breathe-message form-message" id="breathe-message" role="status" aria-live="polite"></p>
    </section>
</div>

<section class="breathe-history" aria-labelledby="history-heading">
    <h2 id="history-heading">Your sessions</h2>
    <?php if ($loggedIn): ?>
        <ul class="stat-grid stat-grid--small" id="breathing-stats">
            <li class="stat panel"><span class="stat-value" data-stat="week_sessions">–</span><span class="stat-label">sessions in the last 7 days</span></li>
            <li class="stat panel"><span class="stat-value" data-stat="total_sessions">–</span><span class="stat-label">sessions in total</span></li>
            <li class="stat panel"><span class="stat-value" data-stat="total_minutes">–</span><span class="stat-label">minutes of breathing</span></li>
        </ul>
        <ol class="session-list" id="session-list"></ol>
        <p class="panel empty-state" id="session-empty" hidden>Your completed sessions will appear here.</p>
    <?php else: ?>
        <p class="panel">
            <a href="<?= e(url('login.php?next=breathe.php')) ?>">Log in</a> or
            <a href="<?= e(url('register.php')) ?>">create an account</a>
            to save your sessions and see your progress.
        </p>
    <?php endif; ?>
</section>

<!-- Pattern timings for breathe.js (from the database). -->
<script type="application/json" id="pattern-data"><?= $patternJson ?></script>
<div id="breathe-config" data-logged-in="<?= $loggedIn ? '1' : '0' ?>" hidden></div>

<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>

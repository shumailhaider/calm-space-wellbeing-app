<?php
/**
 * Breathing JSON API - called by assets/js/breathe.js with fetch().
 *
 *   GET  api/breathing.php   my recent sessions + totals          (SELECT)
 *   POST api/breathing.php   save a session {pattern_id, cycles}  (INSERT)
 *
 * The browser only says WHICH pattern and HOW MANY cycles were completed.
 * The server works out the duration from the pattern stored in the
 * database, so a user cannot record a fake 10-hour session.
 */

declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/api.php';

const MAX_CYCLES = 50;

$user   = api_require_user();
$userId = (int) $user['id'];
$method = api_method();

if ($method === 'GET') {
    json_response(breathing_summary($userId));
}

if ($method !== 'POST') {
    header('Allow: GET, POST');
    json_error(405, 'Method not allowed.');
}

api_require_csrf();
$body = api_body();

$patternId = filter_var($body['pattern_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$pattern = $patternId !== false ? BreathingPattern::findActive($patternId) : null;
if ($pattern === null) {
    json_error(422, 'Please choose one of the available breathing patterns.');
}

$cycles = filter_var($body['cycles_completed'] ?? null, FILTER_VALIDATE_INT);
if ($cycles === false || $cycles < 1) {
    json_error(422, 'Complete at least one full cycle to save a session.');
}
if ($cycles > MAX_CYCLES) {
    json_error(422, 'A session can have at most ' . MAX_CYCLES . ' cycles.');
}

$duration = $cycles * BreathingPattern::cycleSeconds($pattern);
BreathingSession::create($userId, (int) $pattern['id'], $cycles, $duration);

json_response(breathing_summary($userId), 201);

/** Recent sessions and totals, shaped for the browser. */
function breathing_summary(int $userId): array
{
    $sessions = array_map(fn (array $row) => [
        'id'               => (int) $row['id'],
        'pattern_name'     => $row['pattern_name'],
        'cycles_completed' => (int) $row['cycles_completed'],
        'duration_seconds' => (int) $row['duration_seconds'],
        'completed_at'     => $row['completed_at'],
    ], BreathingSession::recentForUser($userId));

    return [
        'stats'    => BreathingSession::statsForUser($userId),
        'sessions' => $sessions,
    ];
}

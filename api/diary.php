<?php
/**
 * Diary JSON API - called by assets/js/diary.js and activity.js with fetch().
 *
 *   GET    api/diary.php           list my entries           (SELECT)
 *   POST   api/diary.php           add an entry              (INSERT)
 *   PATCH  api/diary.php?id=5      change status/date/notes  (UPDATE)
 *   DELETE api/diary.php?id=5      remove an entry           (DELETE)
 *
 * Every request needs a logged-in user; every change also needs the CSRF
 * token. All input is validated here, then passed to the DiaryEntry model,
 * which binds it into prepared statements.
 */

declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/api.php';

$user   = api_require_user();
$userId = (int) $user['id'];
$method = api_method();

if ($method !== 'GET') {
    api_require_csrf();
}

switch ($method) {
    case 'GET':
        json_response([
            'today'   => date('Y-m-d'),
            'entries' => array_map('present_entry', DiaryEntry::forUser($userId)),
        ]);

    case 'POST':
        $body = api_body();
        $errors = [];

        $activityId  = read_activity_id($body, $errors);
        $plannedDate = read_date($body, $errors);
        $notes       = read_notes($body, $errors);

        if ($activityId === null && $notes === null && !isset($errors['notes']) && !isset($errors['activity_id'])) {
            $errors['notes'] = 'Choose an activity, or describe your own in the notes.';
        }
        if ($errors !== []) {
            json_error(422, 'Please check the highlighted fields.', $errors);
        }

        $id = DiaryEntry::create($userId, $activityId, $plannedDate, $notes);
        json_response(['entry' => present_entry(DiaryEntry::find($id, $userId))], 201);

    case 'PATCH':
        $entry = find_entry_or_404($userId);
        $body = api_body();
        $errors = [];
        $changes = [];

        if (array_key_exists('status', $body)) {
            if (!in_array($body['status'], DiaryEntry::STATUSES, true)) {
                $errors['status'] = 'Unknown status.';
            } else {
                $changes['status'] = $body['status'];
            }
        }
        if (array_key_exists('planned_date', $body)) {
            $changes['planned_date'] = read_date($body, $errors);
        }
        if (array_key_exists('notes', $body)) {
            $changes['notes'] = read_notes($body, $errors);
            if ($changes['notes'] === null && $entry['activity_id'] === null) {
                $errors['notes'] = 'Your own activities need a description.';
            }
        }
        if ($changes === [] && $errors === []) {
            json_error(400, 'Nothing to update.');
        }
        if ($errors !== []) {
            json_error(422, 'Please check the highlighted fields.', $errors);
        }

        DiaryEntry::update((int) $entry['id'], $userId, $changes);
        json_response(['entry' => present_entry(DiaryEntry::find((int) $entry['id'], $userId))]);

    case 'DELETE':
        $entry = find_entry_or_404($userId);
        DiaryEntry::delete((int) $entry['id'], $userId);
        json_response(['deleted' => (int) $entry['id']]);

    default:
        header('Allow: GET, POST, PATCH, DELETE');
        json_error(405, 'Method not allowed.');
}

// --- Helpers used only by this endpoint ------------------------------------

/** Shape a database row for the browser, with proper number/boolean types. */
function present_entry(array $row): array
{
    return [
        'id'                 => (int) $row['id'],
        'activity_id'        => $row['activity_id'] !== null ? (int) $row['activity_id'] : null,
        'activity_title'     => $row['activity_title'],
        'activity_published' => (bool) $row['activity_published'],
        'category_name'      => $row['category_name'],
        'duration_minutes'   => $row['duration_minutes'] !== null ? (int) $row['duration_minutes'] : null,
        'planned_date'       => $row['planned_date'],
        'status'             => $row['status'],
        'notes'              => $row['notes'],
    ];
}

/** The entry named by ?id=, if it belongs to this user; otherwise reply 404. */
function find_entry_or_404(int $userId): array
{
    $id = query_int('id');
    $entry = $id !== null ? DiaryEntry::find($id, $userId) : null;
    if ($entry === null) {
        json_error(404, 'That plan item no longer exists.');
    }
    return $entry;
}

/** Optional activity id: must be a published activity if given. */
function read_activity_id(array $body, array &$errors): ?int
{
    $value = $body['activity_id'] ?? null;
    if ($value === null || $value === '') {
        return null;
    }
    $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($id === false || Activity::findPublished($id) === null) {
        $errors['activity_id'] = 'Please choose an activity from the list.';
        return null;
    }
    return $id;
}

/** Required date in YYYY-MM-DD, within a sensible range. */
function read_date(array $body, array &$errors): string
{
    $value = $body['planned_date'] ?? '';
    if (!is_string($value) || !is_valid_date($value)) {
        $errors['planned_date'] = 'Choose a valid date.';
        return '';
    }
    $min = date('Y-m-d', strtotime('-1 year'));
    $max = date('Y-m-d', strtotime('+1 year'));
    if ($value < $min || $value > $max) {
        $errors['planned_date'] = 'Choose a date within a year of today.';
    }
    return $value;
}

/** Optional notes: trimmed, empty becomes null, length-limited. */
function read_notes(array $body, array &$errors): ?string
{
    $value = $body['notes'] ?? null;
    if ($value === null) {
        return null;
    }
    if (!is_string($value)) {
        $errors['notes'] = 'Notes must be text.';
        return null;
    }
    $value = trim($value);
    if (mb_strlen($value) > DiaryEntry::NOTES_MAX) {
        $errors['notes'] = 'Notes can be up to ' . DiaryEntry::NOTES_MAX . ' characters.';
    }
    return $value === '' ? null : $value;
}

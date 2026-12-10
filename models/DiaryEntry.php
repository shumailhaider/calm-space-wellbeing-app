<?php
/**
 * DiaryEntry model: the only place that runs SQL against diary_entries.
 *
 * Every query includes "user_id = :user_id", so a user can only ever read
 * or change THEIR OWN entries, even if they guess another entry's id.
 */

declare(strict_types=1);

final class DiaryEntry
{
    public const STATUSES = ['planned', 'done', 'skipped'];
    public const NOTES_MAX = 1000;

    /** Fields an UPDATE is allowed to change (whitelist). */
    private const EDITABLE = ['planned_date', 'status', 'notes'];

    private const SELECT =
        'SELECT d.id, d.activity_id, d.planned_date, d.status, d.notes,
                a.title AS activity_title, a.duration_minutes,
                a.is_published AS activity_published, c.name AS category_name
           FROM diary_entries d
      LEFT JOIN activities a ON a.id = d.activity_id
      LEFT JOIN categories c ON c.id = a.category_id';

    /** SELECT all of a user's entries, oldest date first. */
    public static function forUser(int $userId): array
    {
        $stmt = db()->prepare(self::SELECT . ' WHERE d.user_id = :user_id ORDER BY d.planned_date, d.id');
        $stmt->execute([':user_id' => $userId]);
        return $stmt->fetchAll();
    }

    /** SELECT one entry, only if it belongs to this user. */
    public static function find(int $id, int $userId): ?array
    {
        $stmt = db()->prepare(self::SELECT . ' WHERE d.id = :id AND d.user_id = :user_id');
        $stmt->execute([':id' => $id, ':user_id' => $userId]);
        return $stmt->fetch() ?: null;
    }

    /** INSERT a new entry and return its id. */
    public static function create(int $userId, ?int $activityId, string $plannedDate, ?string $notes): int
    {
        $stmt = db()->prepare(
            'INSERT INTO diary_entries (user_id, activity_id, planned_date, notes)
             VALUES (:user_id, :activity_id, :planned_date, :notes)'
        );
        $stmt->execute([
            ':user_id'      => $userId,
            ':activity_id'  => $activityId,
            ':planned_date' => $plannedDate,
            ':notes'        => $notes,
        ]);
        return (int) db()->lastInsertId();
    }

    /**
     * UPDATE some fields of an entry. Column names come only from the
     * EDITABLE whitelist, never from user input; the values are bound.
     */
    public static function update(int $id, int $userId, array $changes): void
    {
        $sets = [];
        $params = [':id' => $id, ':user_id' => $userId];

        foreach (self::EDITABLE as $column) {
            if (array_key_exists($column, $changes)) {
                $sets[] = "$column = :$column";
                $params[":$column"] = $changes[$column];
            }
        }
        if ($sets === []) {
            return;
        }

        $stmt = db()->prepare(
            'UPDATE diary_entries SET ' . implode(', ', $sets) . ' WHERE id = :id AND user_id = :user_id'
        );
        $stmt->execute($params);
    }

    /** DELETE an entry. Returns false if it did not exist / was not theirs. */
    public static function delete(int $id, int $userId): bool
    {
        $stmt = db()->prepare('DELETE FROM diary_entries WHERE id = :id AND user_id = :user_id');
        $stmt->execute([':id' => $id, ':user_id' => $userId]);
        return $stmt->rowCount() > 0;
    }

    /** Site-wide totals by status, for the admin dashboard. */
    public static function statusTotals(): array
    {
        $stmt = db()->prepare('SELECT status, COUNT(*) AS total FROM diary_entries GROUP BY status');
        $stmt->execute();
        $totals = array_fill_keys(self::STATUSES, 0);
        foreach ($stmt->fetchAll() as $row) {
            $totals[$row['status']] = (int) $row['total'];
        }
        return $totals;
    }
}

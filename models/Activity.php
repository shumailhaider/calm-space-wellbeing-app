<?php
/**
 * Activity model: the only place that runs SQL against the activities table.
 * Pages call these methods; they never write SQL themselves.
 */

declare(strict_types=1);

final class Activity
{
    /** Columns shown on listing cards, joined with the category name. */
    private const CARD_COLUMNS =
        'a.id, a.title, a.summary, a.duration_minutes, a.image_path,
         a.category_id, c.name AS category_name';

    /**
     * Published activities, optionally filtered by category and/or a search term.
     * Both filters come from the URL, so both are bound as parameters.
     */
    public static function search(?int $categoryId, string $term): array
    {
        $sql = 'SELECT ' . self::CARD_COLUMNS . '
                  FROM activities a
                  JOIN categories c ON c.id = a.category_id
                 WHERE a.is_published = 1';
        $params = [];

        if ($categoryId !== null) {
            $sql .= ' AND a.category_id = :category_id';
            $params[':category_id'] = $categoryId;
        }

        if ($term !== '') {
            // Escape LIKE wildcards so "%" or "_" typed by a user are matched literally.
            $like = '%' . addcslashes($term, '%_\\') . '%';
            $sql .= ' AND (a.title LIKE :term_title OR a.summary LIKE :term_summary)';
            $params[':term_title']   = $like;
            $params[':term_summary'] = $like;
        }

        $sql .= ' ORDER BY c.name, a.title';

        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /** The most recently added published activities, for the home page. */
    public static function latest(int $limit = 3): array
    {
        $stmt = db()->prepare(
            'SELECT ' . self::CARD_COLUMNS . '
               FROM activities a
               JOIN categories c ON c.id = a.category_id
              WHERE a.is_published = 1
           ORDER BY a.created_at DESC, a.id DESC
              LIMIT :limit'
        );
        // LIMIT must be bound as an integer, not a string.
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /** One published activity with full details, or null if missing/hidden. */
    public static function findPublished(int $id): ?array
    {
        $stmt = db()->prepare(
            'SELECT a.*, c.name AS category_name
               FROM activities a
               JOIN categories c ON c.id = a.category_id
              WHERE a.id = :id AND a.is_published = 1'
        );
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: null;
    }

    // --- Admin methods (include hidden activities) ------------------------

    /** Columns an admin can write. Keys are fixed here, never taken from input. */
    private const WRITABLE = [
        'category_id', 'title', 'summary', 'description', 'duration_minutes',
        'image_path', 'video_url', 'external_link', 'is_published',
    ];

    /** Every activity, published or hidden, with how many plans include it. */
    public static function allForAdmin(): array
    {
        $stmt = db()->prepare(
            'SELECT a.id, a.title, a.duration_minutes, a.is_published, a.updated_at,
                    c.name AS category_name,
                    (SELECT COUNT(*) FROM diary_entries d WHERE d.activity_id = a.id) AS plan_count
               FROM activities a
               JOIN categories c ON c.id = a.category_id
           ORDER BY a.updated_at DESC, a.id DESC'
        );
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /** One activity by id whether published or not. */
    public static function find(int $id): ?array
    {
        $stmt = db()->prepare('SELECT * FROM activities WHERE id = :id');
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: null;
    }

    /** INSERT a new activity from validated data. Returns the new id. */
    public static function create(array $data): int
    {
        $data = array_intersect_key($data, array_flip(self::WRITABLE));
        $columns = array_keys($data);
        $placeholders = array_map(fn ($c) => ':' . $c, $columns);

        $stmt = db()->prepare(
            'INSERT INTO activities (' . implode(', ', $columns) . ')
             VALUES (' . implode(', ', $placeholders) . ')'
        );
        $stmt->execute(array_combine($placeholders, array_values($data)));
        return (int) db()->lastInsertId();
    }

    /** UPDATE an activity with validated data (only whitelisted columns). */
    public static function update(int $id, array $data): void
    {
        $data = array_intersect_key($data, array_flip(self::WRITABLE));
        if ($data === []) {
            return;
        }
        $sets = [];
        $params = [':id' => $id];
        foreach ($data as $column => $value) {
            $sets[] = "$column = :$column";
            $params[":$column"] = $value;
        }
        $stmt = db()->prepare('UPDATE activities SET ' . implode(', ', $sets) . ' WHERE id = :id');
        $stmt->execute($params);
    }

    /** UPDATE just the published flag (used by the async toggle). */
    public static function setPublished(int $id, bool $published): void
    {
        $stmt = db()->prepare('UPDATE activities SET is_published = :published WHERE id = :id');
        $stmt->execute([':published' => $published ? 1 : 0, ':id' => $id]);
    }

    /** DELETE an activity. Diary entries keep their date/notes (ON DELETE SET NULL). */
    public static function delete(int $id): bool
    {
        $stmt = db()->prepare('DELETE FROM activities WHERE id = :id');
        $stmt->execute([':id' => $id]);
        return $stmt->rowCount() > 0;
    }

    /** Numbers for the admin dashboard. */
    public static function counts(): array
    {
        $stmt = db()->prepare(
            'SELECT COUNT(*) AS total,
                    COALESCE(SUM(is_published), 0) AS published
               FROM activities'
        );
        $stmt->execute();
        return $stmt->fetch();
    }

    /** The activities users add to their plans most often. */
    public static function mostPlanned(int $limit = 5): array
    {
        $stmt = db()->prepare(
            'SELECT a.id, a.title, COUNT(d.id) AS plan_count,
                    COALESCE(SUM(d.status = \'done\'), 0) AS done_count
               FROM activities a
               JOIN diary_entries d ON d.activity_id = a.id
           GROUP BY a.id, a.title
           ORDER BY plan_count DESC, a.title
              LIMIT :limit'
        );
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}

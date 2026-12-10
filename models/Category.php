<?php
/**
 * Category model: the only place that runs SQL against the categories table.
 */

declare(strict_types=1);

final class Category
{
    /** All categories with how many published activities each one has. */
    public static function allWithCounts(): array
    {
        // No user input in this query, but it still uses prepare() so
        // every query in the app follows the same pattern.
        $stmt = db()->prepare(
            'SELECT c.id, c.name, c.description,
                    COUNT(a.id) AS activity_count
               FROM categories c
          LEFT JOIN activities a
                 ON a.category_id = c.id AND a.is_published = 1
           GROUP BY c.id, c.name, c.description
           ORDER BY c.name'
        );
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /** One category by id, or null if it does not exist. */
    public static function find(int $id): ?array
    {
        $stmt = db()->prepare('SELECT id, name, description FROM categories WHERE id = :id');
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: null;
    }

    // --- Admin methods -------------------------------------------------------

    /** True if another category already uses this name (case-insensitive). */
    public static function nameTaken(string $name, ?int $exceptId = null): bool
    {
        $stmt = db()->prepare(
            'SELECT 1 FROM categories WHERE LOWER(name) = LOWER(:name) AND id <> :except_id'
        );
        $stmt->execute([':name' => $name, ':except_id' => $exceptId ?? 0]);
        return (bool) $stmt->fetchColumn();
    }

    /** All activities in a category, published or hidden. */
    public static function activityCount(int $id): int
    {
        $stmt = db()->prepare('SELECT COUNT(*) FROM activities WHERE category_id = :id');
        $stmt->execute([':id' => $id]);
        return (int) $stmt->fetchColumn();
    }

    public static function create(string $name, ?string $description): int
    {
        $stmt = db()->prepare('INSERT INTO categories (name, description) VALUES (:name, :description)');
        $stmt->execute([':name' => $name, ':description' => $description]);
        return (int) db()->lastInsertId();
    }

    public static function update(int $id, string $name, ?string $description): void
    {
        $stmt = db()->prepare('UPDATE categories SET name = :name, description = :description WHERE id = :id');
        $stmt->execute([':name' => $name, ':description' => $description, ':id' => $id]);
    }

    /** DELETE a category. The page checks it is empty first (the FK also blocks it). */
    public static function delete(int $id): void
    {
        $stmt = db()->prepare('DELETE FROM categories WHERE id = :id');
        $stmt->execute([':id' => $id]);
    }
}

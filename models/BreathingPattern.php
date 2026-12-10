<?php
/**
 * BreathingPattern model: the only place that runs SQL against breathing_patterns.
 * Patterns are managed by admins and drive the breathing tool (breathe.php).
 */

declare(strict_types=1);

final class BreathingPattern
{
    /** Allowed range for each field: [min, max]. Used by the admin form. */
    public const LIMITS = [
        'inhale_seconds'   => [2, 10],
        'hold_in_seconds'  => [0, 10],
        'exhale_seconds'   => [2, 12],
        'hold_out_seconds' => [0, 10],
        'default_cycles'   => [1, 20],
    ];

    private const COLUMNS =
        'id, name, description, inhale_seconds, hold_in_seconds,
         exhale_seconds, hold_out_seconds, default_cycles, is_active';

    /** Seconds for one full cycle of a pattern (in + hold + out + hold). */
    public static function cycleSeconds(array $pattern): int
    {
        return (int) $pattern['inhale_seconds'] + (int) $pattern['hold_in_seconds']
             + (int) $pattern['exhale_seconds'] + (int) $pattern['hold_out_seconds'];
    }

    /** Patterns users can choose from. */
    public static function active(): array
    {
        $stmt = db()->prepare('SELECT ' . self::COLUMNS . ' FROM breathing_patterns WHERE is_active = 1 ORDER BY id');
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /** Every pattern with how many sessions used it (admin list). */
    public static function allWithUsage(): array
    {
        $stmt = db()->prepare(
            'SELECT p.id, p.name, p.description, p.inhale_seconds, p.hold_in_seconds,
                    p.exhale_seconds, p.hold_out_seconds, p.default_cycles, p.is_active,
                    COUNT(s.id) AS session_count
               FROM breathing_patterns p
          LEFT JOIN breathing_sessions s ON s.pattern_id = p.id
           GROUP BY p.id, p.name, p.description, p.inhale_seconds, p.hold_in_seconds,
                    p.exhale_seconds, p.hold_out_seconds, p.default_cycles, p.is_active
           ORDER BY p.id'
        );
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $stmt = db()->prepare('SELECT ' . self::COLUMNS . ' FROM breathing_patterns WHERE id = :id');
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: null;
    }

    /** One pattern only if users may currently choose it. */
    public static function findActive(int $id): ?array
    {
        $pattern = self::find($id);
        return ($pattern !== null && (int) $pattern['is_active'] === 1) ? $pattern : null;
    }

    public static function nameTaken(string $name, ?int $exceptId = null): bool
    {
        $stmt = db()->prepare(
            'SELECT 1 FROM breathing_patterns WHERE LOWER(name) = LOWER(:name) AND id <> :except_id'
        );
        $stmt->execute([':name' => $name, ':except_id' => $exceptId ?? 0]);
        return (bool) $stmt->fetchColumn();
    }

    /** INSERT a pattern from validated data. */
    public static function create(array $data): int
    {
        $stmt = db()->prepare(
            'INSERT INTO breathing_patterns
                (name, description, inhale_seconds, hold_in_seconds, exhale_seconds,
                 hold_out_seconds, default_cycles, is_active)
             VALUES
                (:name, :description, :inhale_seconds, :hold_in_seconds, :exhale_seconds,
                 :hold_out_seconds, :default_cycles, :is_active)'
        );
        $stmt->execute(self::params($data));
        return (int) db()->lastInsertId();
    }

    /** UPDATE a pattern from validated data. */
    public static function update(int $id, array $data): void
    {
        $stmt = db()->prepare(
            'UPDATE breathing_patterns
                SET name = :name, description = :description,
                    inhale_seconds = :inhale_seconds, hold_in_seconds = :hold_in_seconds,
                    exhale_seconds = :exhale_seconds, hold_out_seconds = :hold_out_seconds,
                    default_cycles = :default_cycles, is_active = :is_active
              WHERE id = :id'
        );
        $stmt->execute(self::params($data) + [':id' => $id]);
    }

    /** DELETE a pattern. The page checks it has no sessions first (the FK also blocks it). */
    public static function delete(int $id): void
    {
        $stmt = db()->prepare('DELETE FROM breathing_patterns WHERE id = :id');
        $stmt->execute([':id' => $id]);
    }

    public static function sessionCount(int $id): int
    {
        $stmt = db()->prepare('SELECT COUNT(*) FROM breathing_sessions WHERE pattern_id = :id');
        $stmt->execute([':id' => $id]);
        return (int) $stmt->fetchColumn();
    }

    /** Map validated form data to named parameters (fixed keys only). */
    private static function params(array $data): array
    {
        return [
            ':name'             => $data['name'],
            ':description'      => $data['description'],
            ':inhale_seconds'   => $data['inhale_seconds'],
            ':hold_in_seconds'  => $data['hold_in_seconds'],
            ':exhale_seconds'   => $data['exhale_seconds'],
            ':hold_out_seconds' => $data['hold_out_seconds'],
            ':default_cycles'   => $data['default_cycles'],
            ':is_active'        => $data['is_active'],
        ];
    }
}

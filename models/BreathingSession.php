<?php
/**
 * BreathingSession model: the only place that runs SQL against breathing_sessions.
 * Every user query is limited to that user's own rows.
 */

declare(strict_types=1);

final class BreathingSession
{
    /** INSERT a completed session. Returns the new id. */
    public static function create(int $userId, int $patternId, int $cycles, int $durationSeconds): int
    {
        $stmt = db()->prepare(
            'INSERT INTO breathing_sessions (user_id, pattern_id, cycles_completed, duration_seconds, completed_at)
             VALUES (:user_id, :pattern_id, :cycles, :duration, :completed_at)'
        );
        $stmt->execute([
            ':user_id'      => $userId,
            ':pattern_id'   => $patternId,
            ':cycles'       => $cycles,
            ':duration'     => $durationSeconds,
            // Set from PHP so it matches the app's time zone (Europe/London).
            ':completed_at' => date('Y-m-d H:i:s'),
        ]);
        return (int) db()->lastInsertId();
    }

    /** SELECT a user's most recent sessions with the pattern name. */
    public static function recentForUser(int $userId, int $limit = 8): array
    {
        $stmt = db()->prepare(
            'SELECT s.id, s.cycles_completed, s.duration_seconds, s.completed_at,
                    p.name AS pattern_name
               FROM breathing_sessions s
               JOIN breathing_patterns p ON p.id = s.pattern_id
              WHERE s.user_id = :user_id
           ORDER BY s.completed_at DESC, s.id DESC
              LIMIT :limit'
        );
        $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /** Totals for one user: all time and the last 7 days. */
    public static function statsForUser(int $userId): array
    {
        $stmt = db()->prepare(
            'SELECT COUNT(*) AS total_sessions,
                    COALESCE(SUM(duration_seconds), 0) AS total_seconds,
                    COALESCE(SUM(completed_at >= :since), 0) AS week_sessions
               FROM breathing_sessions
              WHERE user_id = :user_id'
        );
        $stmt->execute([
            ':user_id' => $userId,
            ':since'   => date('Y-m-d H:i:s', strtotime('-7 days')),
        ]);
        $row = $stmt->fetch();
        return [
            'total_sessions' => (int) $row['total_sessions'],
            'total_minutes'  => intdiv((int) $row['total_seconds'], 60),
            'week_sessions'  => (int) $row['week_sessions'],
        ];
    }

    /** Site-wide totals for the admin dashboard. */
    public static function totals(): array
    {
        $stmt = db()->prepare(
            'SELECT COUNT(*) AS sessions, COALESCE(SUM(duration_seconds), 0) AS seconds FROM breathing_sessions'
        );
        $stmt->execute();
        $row = $stmt->fetch();
        return ['sessions' => (int) $row['sessions'], 'minutes' => intdiv((int) $row['seconds'], 60)];
    }
}

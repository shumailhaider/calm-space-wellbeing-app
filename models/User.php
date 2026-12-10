<?php
/**
 * User model: the only place that runs SQL against the users table.
 */

declare(strict_types=1);

final class User
{
    /** Public details only - never the password hash. */
    public static function findById(int $id): ?array
    {
        $stmt = db()->prepare(
            'SELECT id, username, email, role, created_at FROM users WHERE id = :id'
        );
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: null;
    }

    /** Look up by username OR email for logging in (includes the hash). */
    public static function findForLogin(string $login): ?array
    {
        $stmt = db()->prepare(
            'SELECT id, username, role, password_hash
               FROM users
              WHERE username = :username OR email = :email
              LIMIT 1'
        );
        $stmt->execute([':username' => $login, ':email' => $login]);
        return $stmt->fetch() ?: null;
    }

    public static function usernameExists(string $username): bool
    {
        $stmt = db()->prepare('SELECT 1 FROM users WHERE username = :username');
        $stmt->execute([':username' => $username]);
        return (bool) $stmt->fetchColumn();
    }

    public static function emailExists(string $email): bool
    {
        $stmt = db()->prepare('SELECT 1 FROM users WHERE email = :email');
        $stmt->execute([':email' => $email]);
        return (bool) $stmt->fetchColumn();
    }

    /** INSERT a new standard user. The password is hashed here, never stored as text. */
    public static function create(string $username, string $email, string $password): int
    {
        $stmt = db()->prepare(
            'INSERT INTO users (username, email, password_hash, role)
             VALUES (:username, :email, :password_hash, :role)'
        );
        $stmt->execute([
            ':username'      => $username,
            ':email'         => $email,
            ':password_hash' => password_hash($password, PASSWORD_DEFAULT),
            ':role'          => 'user',
        ]);
        return (int) db()->lastInsertId();
    }

    /** UPDATE the stored hash (used for rehashing and for changing password). */
    public static function updatePassword(int $id, string $password): void
    {
        $stmt = db()->prepare('UPDATE users SET password_hash = :hash WHERE id = :id');
        $stmt->execute([':hash' => password_hash($password, PASSWORD_DEFAULT), ':id' => $id]);
    }

    /** Number of accounts with a given role. */
    public static function countByRole(string $role): int
    {
        $stmt = db()->prepare('SELECT COUNT(*) FROM users WHERE role = :role');
        $stmt->execute([':role' => $role]);
        return (int) $stmt->fetchColumn();
    }

    /** The stored password hash for one user (used to confirm the current password). */
    public static function passwordHash(int $id): ?string
    {
        $stmt = db()->prepare('SELECT password_hash FROM users WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $hash = $stmt->fetchColumn();
        return $hash === false ? null : $hash;
    }
}

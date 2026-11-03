<?php

declare(strict_types=1);

namespace Joseph\Auth;

/**
 * Role constants. Order matters for comparisons: admin > collaborator > viewer.
 */
final class Role
{
    public const ADMIN = 'admin';
    public const COLLABORATOR = 'collaborator';
    public const VIEWER = 'viewer';

    private const RANK = [
        self::VIEWER => 1,
        self::COLLABORATOR => 2,
        self::ADMIN => 3,
    ];

    public static function atLeast(string $role, string $minimum): bool
    {
        return (self::RANK[$role] ?? 0) >= (self::RANK[$minimum] ?? 99);
    }

    public static function isValid(string $role): bool
    {
        return isset(self::RANK[$role]);
    }
}

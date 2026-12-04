<?php

namespace App\Domain;

use App\Domain\Exception\BusinessRuleViolation;

/** Internal operator (admin or archivist). Only knows the password HASH, never the password (article IX). */
final class User
{
    private function __construct(
        public readonly string $id,
        public readonly string $username,
        public readonly string $passwordHash,
        public readonly Role $role,
    ) {}

    /** CA-02.2: the username is stored lowercase and trimmed. */
    public static function normalizeUsername(string $raw): string
    {
        $username = mb_strtolower(trim($raw));
        if ($username === '' || mb_strlen($username) > 120) {
            throw BusinessRuleViolation::validation('username', 'es obligatorio y admite máximo 120 caracteres');
        }

        return $username;
    }

    /** CA-02.1 and CA-02.3: the API only creates archivists; asking for "admin" or another role is 422. */
    public static function createArchivist(string $id, string $username, string $passwordHash, string $requestedRole): self
    {
        if ($requestedRole !== Role::Archivist->value) {
            throw BusinessRuleViolation::validation('role', 'solo se permite el rol archivist');
        }

        return new self($id, self::normalizeUsername($username), $passwordHash, Role::Archivist);
    }

    /** The initial admin is created at startup from the environment (plan D-10), never by the API. */
    public static function bootstrapAdmin(string $id, string $username, string $passwordHash): self
    {
        return new self($id, self::normalizeUsername($username), $passwordHash, Role::Admin);
    }

    public static function restore(string $id, string $username, string $passwordHash, string $role): self
    {
        return new self($id, $username, $passwordHash, Role::from($role));
    }
}

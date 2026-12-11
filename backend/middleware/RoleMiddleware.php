<?php

require_once __DIR__ . '/AuthMiddleware.php';

final class RoleMiddleware
{
    public static function requireRole(array $allowedRoles): array
    {
        $user = AuthMiddleware::requireAuth();

        $role = $user['role'] ?? null;
        if (!is_string($role) || !in_array($role, $allowedRoles, true)) {
            throw new Exception('Forbidden: insufficient permissions.', 403);
        }

        return $user;
    }
}

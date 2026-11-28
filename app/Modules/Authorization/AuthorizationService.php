<?php

declare(strict_types=1);

namespace App\Modules\Authorization;

use App\Core\Config;
use App\Core\Database;
use App\Modules\AuditLogs\AuditLogService;

final class AuthorizationService
{
    public static function userRole(int $userId): ?string
    {
        $row = Database::fetch(
            'SELECT r.slug
             FROM user_roles ur
             JOIN roles r ON r.id = ur.role_id
             WHERE ur.user_id = ?
             LIMIT 1',
            [$userId]
        );
        return $row['slug'] ?? null;
    }

    public static function userRoleData(int $userId): ?array
    {
        return Database::fetch(
            'SELECT r.id, r.slug, r.name_key, r.display_name, r.description, r.base_role, r.home_route, r.is_system
             FROM user_roles ur
             JOIN roles r ON r.id = ur.role_id
             WHERE ur.user_id = ?
             LIMIT 1',
            [$userId]
        );
    }

    public static function hasPermission(int $userId, string $permissionSlug): bool
    {
        $dbCount = (int) Database::fetchColumn(
            'SELECT COUNT(*)
             FROM user_roles ur
             JOIN role_permissions rp ON rp.role_id = ur.role_id
             JOIN permissions p ON p.id = rp.permission_id
             WHERE ur.user_id = ? AND p.slug = ?',
            [$userId, $permissionSlug]
        );
        if ($dbCount > 0) {
            return true;
        }

        $roleData = self::userRoleData($userId);
        if (!$roleData) {
            return false;
        }

        $role = $roleData['slug'] ?? '';
        $baseRole = $roleData['base_role'] ?? '';

        $configPerms = Config::get("permissions.roles.{$role}.permissions", []);
        if (in_array($permissionSlug, $configPerms, true)) {
            return true;
        }

        if ($baseRole && $baseRole !== $role) {
            $baseConfigPerms = Config::get("permissions.roles.{$baseRole}.permissions", []);
            return in_array($permissionSlug, $baseConfigPerms, true);
        }

        return false;
    }

    public static function hasAnyPermission(int $userId, array $permissionSlugs): bool
    {
        foreach ($permissionSlugs as $slug) {
            if (self::hasPermission($userId, $slug)) {
                return true;
            }
        }
        return false;
    }

    public static function dashboardRouteForRole(?string $role): string
    {
        if (!$role) {
            return '/login';
        }

        $dbRole = Database::fetch('SELECT home_route, base_role FROM roles WHERE slug = ? LIMIT 1', [$role]);
        if (!empty($dbRole['home_route']) && $dbRole['home_route'] !== '/dashboard') {
            return $dbRole['home_route'];
        }

        $baseRole = $dbRole['base_role'] ?? $role;
        return (string) Config::get("permissions.roles.{$baseRole}.home", (string) Config::get("permissions.roles.{$role}.home", '/dashboard'));
    }

    public static function getAllRoles(): array
    {
        return Database::fetchAll(
            'SELECT r.*,
                    (SELECT COUNT(*) FROM user_roles ur WHERE ur.role_id = r.id) AS users_count,
                    (SELECT COUNT(*) FROM role_permissions rp WHERE rp.role_id = r.id) AS permissions_count
             FROM roles r
             ORDER BY r.is_system DESC, r.id ASC'
        );
    }

    public static function getRoleById(int $id): ?array
    {
        return Database::fetch('SELECT * FROM roles WHERE id = ? LIMIT 1', [$id]);
    }

    public static function getRoleBySlug(string $slug): ?array
    {
        return Database::fetch('SELECT * FROM roles WHERE slug = ? LIMIT 1', [$slug]);
    }

    public static function getAllPermissionsGrouped(): array
    {
        $perms = Database::fetchAll('SELECT * FROM permissions ORDER BY module ASC, slug ASC');
        $grouped = [];
        foreach ($perms as $p) {
            $mod = $p['module'] ?: 'general';
            $grouped[$mod][] = $p;
        }
        return $grouped;
    }

    public static function getRolePermissionIds(int $roleId): array
    {
        $rows = Database::fetchAll('SELECT permission_id FROM role_permissions WHERE role_id = ?', [$roleId]);
        return array_map(static fn(array $r): int => (int) $r['permission_id'], $rows);
    }

    public static function createCustomRole(array $data, array $permissionIds, ?int $actorId = null): array
    {
        $slug = strtolower(trim((string) ($data['slug'] ?? '')));
        $displayName = trim((string) ($data['display_name'] ?? ''));
        $baseRole = trim((string) ($data['base_role'] ?? 'vice_principal'));
        $homeRoute = trim((string) ($data['home_route'] ?? '/dashboard'));
        $description = trim((string) ($data['description'] ?? ''));

        if (!preg_match('/^[a-z0-9_-]{3,50}$/', $slug)) {
            return ['ok' => false, 'error' => 'شناسه نقش (Slug) باید فقط شامل حروف انگلیسی، اعداد، خط فاصله یا زیرخط و بین ۳ تا ۵۰ کاراکتر باشد.'];
        }

        if ($displayName === '') {
            return ['ok' => false, 'error' => 'نام نمایشی نقش الزامی است.'];
        }

        $existing = Database::fetch('SELECT id FROM roles WHERE slug = ? LIMIT 1', [$slug]);
        if ($existing) {
            return ['ok' => false, 'error' => 'نقشی با این شناسه انگلیسی قبلاً تعریف شده است.'];
        }

        $validBaseRoles = ['super_admin', 'director', 'vice_principal', 'counselor', 'teacher', 'student', 'parent'];
        if (!in_array($baseRole, $validBaseRoles, true)) {
            $baseRole = 'vice_principal';
        }

        $now = date('Y-m-d H:i:s');
        $roleId = Database::transaction(static function () use ($slug, $displayName, $description, $baseRole, $homeRoute, $permissionIds, $now): int {
            $rid = Database::insert(
                'INSERT INTO roles (slug, name_key, display_name, description, base_role, home_route, is_system, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, ?, 0, ?, ?)',
                [$slug, 'roles.custom.' . $slug, $displayName, $description ?: null, $baseRole, $homeRoute ?: '/dashboard', $now, $now]
            );

            foreach ($permissionIds as $pid) {
                $pidInt = (int) $pid;
                if ($pidInt > 0) {
                    Database::execute(
                        'INSERT IGNORE INTO role_permissions (role_id, permission_id) VALUES (?, ?)',
                        [$rid, $pidInt]
                    );
                }
            }
            return $rid;
        });

        AuditLogService::log($actorId, 'roles.create', 'role', $roleId, [
            'slug' => $slug,
            'display_name' => $displayName,
            'base_role' => $baseRole,
            'perms_count' => count($permissionIds),
        ]);

        return ['ok' => true, 'role_id' => $roleId];
    }

    public static function updateCustomRole(int $roleId, array $data, array $permissionIds, ?int $actorId = null): array
    {
        $role = self::getRoleById($roleId);
        if (!$role) {
            return ['ok' => false, 'error' => 'نقش مورد نظر یافت نشد.'];
        }

        $displayName = trim((string) ($data['display_name'] ?? $role['display_name']));
        $description = trim((string) ($data['description'] ?? $role['description']));
        $baseRole = trim((string) ($data['base_role'] ?? $role['base_role']));
        $homeRoute = trim((string) ($data['home_route'] ?? $role['home_route']));

        if ($displayName === '') {
            return ['ok' => false, 'error' => 'نام نمایشی نقش الزامی است.'];
        }

        $validBaseRoles = ['super_admin', 'director', 'vice_principal', 'counselor', 'teacher', 'student', 'parent'];
        if (!in_array($baseRole, $validBaseRoles, true)) {
            $baseRole = (string) ($role['base_role'] ?? 'vice_principal');
        }

        $now = date('Y-m-d H:i:s');
        Database::transaction(static function () use ($roleId, $displayName, $description, $baseRole, $homeRoute, $permissionIds, $now): void {
            Database::execute(
                'UPDATE roles SET display_name = ?, description = ?, base_role = ?, home_route = ?, updated_at = ? WHERE id = ?',
                [$displayName, $description ?: null, $baseRole, $homeRoute ?: '/dashboard', $now, $roleId]
            );

            Database::execute('DELETE FROM role_permissions WHERE role_id = ?', [$roleId]);
            foreach ($permissionIds as $pid) {
                $pidInt = (int) $pid;
                if ($pidInt > 0) {
                    Database::execute(
                        'INSERT IGNORE INTO role_permissions (role_id, permission_id) VALUES (?, ?)',
                        [$roleId, $pidInt]
                    );
                }
            }
        });

        AuditLogService::log($actorId, 'roles.update', 'role', $roleId, [
            'display_name' => $displayName,
            'perms_count' => count($permissionIds),
        ]);

        return ['ok' => true];
    }

    public static function deleteCustomRole(int $roleId, ?int $actorId = null): array
    {
        $role = self::getRoleById($roleId);
        if (!$role) {
            return ['ok' => false, 'error' => 'نقش مورد نظر یافت نشد.'];
        }

        if ((int) $role['is_system'] === 1) {
            return ['ok' => false, 'error' => 'نقش‌های اصلی سیستم قابل حذف نیستند.'];
        }

        $assignedCount = (int) Database::fetchColumn('SELECT COUNT(*) FROM user_roles WHERE role_id = ?', [$roleId]);
        if ($assignedCount > 0) {
            return ['ok' => false, 'error' => "امکان حذف نقش وجود ندارد چون {$assignedCount} کاربر دارای این نقش هستند. ابتدا نقش کاربران را تغییر دهید."];
        }

        Database::transaction(static function () use ($roleId): void {
            Database::execute('DELETE FROM role_permissions WHERE role_id = ?', [$roleId]);
            Database::execute('DELETE FROM roles WHERE id = ?', [$roleId]);
        });

        AuditLogService::log($actorId, 'roles.delete', 'role', $roleId, ['slug' => $role['slug']]);

        return ['ok' => true];
    }
}

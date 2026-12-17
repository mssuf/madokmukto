<?php
declare(strict_types=1);

/**
 * Additive policy wrapper: the existing admin_role_can() decision remains
 * authoritative and must be supplied by the caller. This class never edits RBAC.
 */
final class WebsiteAccessPolicy
{
    public function allowsAction(
        string $role,
        bool $hasActiveWebsiteAssignment,
        string $accessLevel,
        string $action,
        bool $existingRolePermission
    ): bool {
        if (!$existingRolePermission) {
            return false;
        }

        $role = strtolower(trim($role));
        $accessLevel = strtolower(trim($accessLevel));
        $action = strtolower(trim($action));

        if ($role !== 'super_admin' && !$hasActiveWebsiteAssignment) {
            return false;
        }

        $levels = array(
            'view' => array('view'),
            'operate' => array('view', 'operate'),
            'manage' => array('view', 'operate', 'manage')
        );
        if (!isset($levels[$accessLevel]) || !in_array($action, $levels[$accessLevel], true)) {
            return false;
        }

        return true;
    }
}

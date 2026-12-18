<?php
/**
 * Bulk User Entity Assignment logic for GLPI 10.0.x.
 *
 * Adds or preserves Profile_User authorizations and sets users' default entity
 * to the selected entity. Existing authorizations and recursion are preserved.
 */
class PluginBulkuserentityUserassignment
{
    public static function canUse()
    {
        return Session::haveRight('user', UPDATE);
    }

    /**
     * Accounts that must not be modified by this plugin.
     */
    private static function isProtectedUser($username)
    {
        $protected = ['glpi', 'normal', 'post-only', 'tech'];

        return in_array(
            strtolower(trim((string)$username)),
            $protected,
            true
        );
    }
	
    public static function getUsers()
    {
        global $DB;

        // TS24 has fewer than 200 accounts, so display all non-deleted users.
        // Do not filter the display list with User::canViewItem(): in GLPI 10
        // this checks the target user's assigned authorization entities and may
        // hide accounts even for a manager operating at Root/Full structure.
        // Authorization is still validated individually in execute() before
        // attempting to grant a Profile_User row.
        $iterator = $DB->request([
            'SELECT'  => [
                'id', 'name', 'realname', 'firstname', 'entities_id',
                'is_active', 'is_deleted',
            ],
            'FROM'    => 'glpi_users',
            'WHERE'   => ['is_deleted' => 0],
            'ORDERBY' => ['realname', 'firstname', 'name'],
        ]);

        $users = [];
        foreach ($iterator as $row) {
            if (self::isProtectedUser($row['name'])) {
                continue;
            }

            $users[] = $row;
        }
        return $users;
    }

    public static function getEntities()
    {
        global $DB;

        $entities = array_map('intval', $_SESSION['glpiactiveentities'] ?? []);
        $where = [];
        if (!Session::canViewAllEntities()) {
            if (!$entities) {
                return [];
            }
            $where['id'] = $entities;
        }

        $iterator = $DB->request([
            'SELECT'  => ['id', 'name', 'completename'],
            'FROM'    => 'glpi_entities',
            'WHERE'   => $where,
            'ORDERBY' => 'completename',
        ]);
        $result = [];
        foreach ($iterator as $row) {
            $result[(int)$row['id']] = $row;
        }
        return $result;
    }

    public static function getGrantableProfiles()
    {
        global $DB;

        $iterator = $DB->request([
            'SELECT'  => ['id', 'name', 'interface'],
            'FROM'    => 'glpi_profiles',
            'ORDERBY' => 'name',
        ]);
        $profiles = [];
        foreach ($iterator as $row) {
            $pid = (int)$row['id'];
            // Never offer the Super-Admin profile through this bulk tool.
            if (strcasecmp(trim($row['name']), 'Super-Admin') === 0) {
                continue;
            }
            if (Profile::currentUserHaveMoreRightThan([$pid])) {
                $profiles[$pid] = $row;
            }
        }
        return $profiles;
    }

    public static function execute($userIds, $entityId, $profileId, $recursive)
    {
        $summary = [
            'added'              => 0,
            'existing'            => 0,
            'default_changed'      => 0,
            'default_unchanged'    => 0,
            'failed'              => 0,
            'details'             => [],
        ];

        if (!self::canUse()) {
            throw new RuntimeException(__('You do not have permission to use this function.', 'bulkuserentity'));
        }

        $entityId = (int)$entityId;
        $profileId = (int)$profileId;
        $recursive = (int)(bool)$recursive;

        $entities = self::getEntities();
        $profiles = self::getGrantableProfiles();

        if (!isset($entities[$entityId])) {
            throw new RuntimeException(__('The selected entity is not available in your active entities.', 'bulkuserentity'));
        }
        if (!isset($profiles[$profileId])) {
            throw new RuntimeException(__('The selected profile is not grantable by your current profile.', 'bulkuserentity'));
        }
        if (!Session::haveAccessToEntity($entityId)) {
            throw new RuntimeException(__('You do not have access to the selected entity.', 'bulkuserentity'));
        }

        $userIds = array_values(array_unique(array_filter(array_map('intval', (array)$userIds))));
        if (count($userIds) === 0) {
            throw new RuntimeException(__('No users were selected.', 'bulkuserentity'));
        }

        foreach ($userIds as $userId) {
            $user = new User();

            if (!$user->getFromDB($userId)) {
                $summary['failed']++;
                $summary['details'][] = [
                    'user'    => (string)$userId,
                    'status'  => 'failed',
                    'message' => __('User is unavailable; no changes made.', 'bulkuserentity'),
                ];
                continue;
            }

            if (self::isProtectedUser($user->fields['name'] ?? '')) {
                $summary['failed']++;
                $summary['details'][] = [
                    'user'    => $user->getName(),
                    'status'  => 'failed',
                    'message' => 'This account is protected from bulk entity assignment.',
                ];
                continue;
            }

            if (!$user->can($userId, READ)) {
                $summary['failed']++;
                $summary['details'][] = [
                    'user'    => (string)$userId,
                    'status'  => 'failed',
                    'message' => __('User is unavailable or not readable; no changes made.', 'bulkuserentity'),
                ];
                continue;
            }

            $link = new Profile_User();
            $criteria = [
                'users_id'    => $userId,
                'profiles_id' => $profileId,
                'entities_id' => $entityId,
            ];

            if ($link->getFromDBByCrit($criteria)) {
                // Preserve existing authorization and recursion.
                $summary['existing']++;
                $authorization = 'existing';
            } else {
                $linkId = $link->add([
                    'users_id'     => $userId,
                    'profiles_id'  => $profileId,
                    'entities_id'  => $entityId,
                    'is_recursive' => $recursive,
                    'is_dynamic'   => 0,
                ]);

                if (!$linkId) {
                    $summary['failed']++;
                    $summary['details'][] = [
                        'user'    => $user->getName(),
                        'status'  => 'failed',
                        'message' => __('Authorization could not be added; default entity was not changed. GLPI rejected the authorization (rights/entity/profile checks).', 'bulkuserentity'),
                    ];
                    continue;
                }

                $summary['added']++;
                $authorization = 'added';
            }

            // Refresh the user after authorization is added or confirmed.
            $user = new User();
            if (!$user->getFromDB($userId)) {
                $summary['failed']++;
                $summary['details'][] = [
                    'user'    => (string)$userId,
                    'status'  => 'partial',
                    'message' => (
                        $authorization === 'added'
                            ? __('Authorization added', 'bulkuserentity')
                            : __('Authorization already existed and was preserved', 'bulkuserentity')
                    ) . __(', but User could not be reloaded; default entity was not changed.', 'bulkuserentity'),
                ];
                continue;
            }

            $currentDefault = (int)$user->fields['entities_id'];
            if ($currentDefault === $entityId) {
                $summary['default_unchanged']++;
                $summary['details'][] = [
                    'user'    => $user->getName(),
                    'status'  => 'success',
                    'message' => ($authorization === 'added'
                        ? __('Authorization added. ', 'bulkuserentity')
                        : __('Authorization already existed and was preserved. ', 'bulkuserentity'))
                        . __('Default entity was already correct; no update needed.', 'bulkuserentity'),
                ];
                continue;
            }

            // Check update permission for this user in GLPI's entity context.
            if (!$user->can($userId, UPDATE)) {
                $summary['failed']++;
                $summary['details'][] = [
                    'user'    => $user->getName(),
                    'status'  => 'partial',
                    'message' => ($authorization === 'added'
                        ? __('Authorization added. ', 'bulkuserentity')
                        : __('Existing authorization preserved. ', 'bulkuserentity'))
                        . __('Default entity was not changed: insufficient User update permission in this entity context.', 'bulkuserentity'),
                ];
                continue;
            }

            $updated = $user->update([
                'id'         => $userId,
                'entities_id' => $entityId,
            ]);

            // Verify the resulting value rather than trusting update() alone.
            $verify = new User();
            $verified = $verify->getFromDB($userId)
                && (int)$verify->fields['entities_id'] === $entityId;

            if ($updated && $verified) {
                $summary['default_changed']++;
                $summary['details'][] = [
                    'user'    => $user->getName(),
                    'status'  => 'success',
                    'message' => ($authorization === 'added'
                        ? __('Authorization added. ', 'bulkuserentity')
                        : __('Existing authorization preserved. ', 'bulkuserentity'))
                        . __('Default entity changed successfully.', 'bulkuserentity'),
                ];
            } else {
                $summary['failed']++;
                $summary['details'][] = [
                    'user'    => $user->getName(),
                    'status'  => 'partial',
                    'message' => ($authorization === 'added'
                        ? __('Authorization added. ', 'bulkuserentity')
                        : __('Existing authorization preserved. ', 'bulkuserentity'))
                        . __('Default entity update failed or could not be verified; no authorization was removed.', 'bulkuserentity'),
                ];
            }
        }

        return $summary;
    }

}

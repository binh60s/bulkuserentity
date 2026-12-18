# Bulk User Entity Assignment (GLPI 10.0.x)

Version: 1.0.4  
Folder: `bulkuserentity`  
Target: GLPI 10.0.x / PHP 7.4-compatible syntax

## What it does

- Displays non-deleted users in one page.
- Supports click-to-sort user columns.
- Allows checkbox selection and Select all.
- Selects a target entity and a grantable profile, plus Recursive for newly created authorizations.
- Adds the selected Profile/Entity authorization if it does not already exist.
- Preserves existing matching authorizations, including their recursion setting.
- Sets the selected target entity as each selected user's Default Entity.
- Does not remove or replace existing authorizations.
- Does not offer the Super-Admin profile.
- Uses GLPI permission checks, CSRF validation, and per-user results.
- Creates no plugin-owned database tables.

## Execution behavior

For each selected user:

1. Validate that the user can be read and that the selected entity/profile is available and grantable.
2. If the matching Profile/User/Entity authorization exists, preserve it as-is, including recursion.
3. Otherwise, attempt to add the authorization using the selected Recursive setting.
4. After the authorization is added or confirmed, set the user's Default Entity to the selected entity if it differs.
5. Reload the user from GLPI and verify the resulting Default Entity.
6. Report the result per user, including partial failures. An authorization is not removed if changing the Default Entity fails.

Summary counters distinguish authorization added/existing, Default Entity changed/already correct, and failed/partial users.

## Install

1. Extract the archive so the directory is `/var/www/html/glpi/plugins/bulkuserentity/`.
2. Confirm it contains `setup.php`, `hook.php`, `front/`, and `inc/`.
3. In GLPI, go to **Setup > Plugins**.
4. Install or update **Bulk User Entity Assignment**, then Enable it.
5. Users with GLPI User-management Update rights can access it under the plugin menu.

## Important

Profiles are limited by GLPI's `Profile::currentUserHaveMoreRightThan()` checks. The Super-Admin profile is excluded as an additional guard.

Test with one non-privileged user first. Verify the authorization in the User's **Authorizations** tab and the Default Entity in the user's profile/settings.

## Uninstall

The plugin creates no tables. Uninstalling removes the plugin entry only; authorization rows previously added remain in GLPI and must be removed through GLPI if desired.

## Version history

- **1.0.4** — Adds selected entity as Default Entity for selected users; preserves existing matching authorizations and recursion; verifies Default Entity update; reports changed/already correct/partial outcomes.
- **1.0.3** — Baseline bulk Profile/User/Entity authorization assignment.
- **1.0.2** — User listing includes non-deleted accounts; execution validates each selected user.

<?php
/** Dedicated Administration menu entry for Bulk User Entity Assignment. */
class PluginBulkuserentityMenu
{
    public static function getMenuName($nb = 0)
    {
        return __('Bulk User Entity Assignment', 'bulkuserentity');
    }

    public static function getMenuContent()
    {
        if (!Session::haveRight('user', UPDATE)) {
            return false;
        }

        return [
            'title' => __('Bulk User Entity Assignment', 'bulkuserentity'),
            'page'  => '/plugins/bulkuserentity/front/userassignment.php',
            'icon'  => 'ti ti-users',
        ];
    }
}

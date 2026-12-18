<?php
/**
 * Bulk User Entity Assignment plugin for GLPI 10.0.x
 * Copyright (C) 2026
 * License: GPL-3.0-or-later
 */

define('PLUGIN_BULKUSERENTITY_VERSION', '1.0.4');
define('PLUGIN_BULKUSERENTITY_MIN_GLPI', '10.0.0');
define('PLUGIN_BULKUSERENTITY_MAX_GLPI', '10.0.99');

function plugin_version_bulkuserentity()
{
    return [
        'name'         => 'Bulk User Entity Assignment',
        'version'      => PLUGIN_BULKUSERENTITY_VERSION,
        'author'       => 'TS24 internal',
        'license'      => 'GPLv3+',
        'homepage'     => '',
        'requirements'  => [
            'glpi' => [
                'min' => PLUGIN_BULKUSERENTITY_MIN_GLPI,
                'max' => PLUGIN_BULKUSERENTITY_MAX_GLPI,
            ],
        ],
    ];
}

function plugin_init_bulkuserentity()
{
    global $PLUGIN_HOOKS;

    $PLUGIN_HOOKS['csrf_compliant']['bulkuserentity'] = true;

    // Add a dedicated entry under Administration for users allowed to manage users.
    if (Session::haveRight('user', UPDATE)) {
        $PLUGIN_HOOKS['menu_toadd']['bulkuserentity'] = [
            'admin' => 'PluginBulkuserentityMenu',
        ];
    }
}

function plugin_bulkuserentity_check_prerequisites()
{
    return version_compare(GLPI_VERSION, PLUGIN_BULKUSERENTITY_MIN_GLPI, '>=')
        && version_compare(GLPI_VERSION, PLUGIN_BULKUSERENTITY_MAX_GLPI, '<=');
}


function plugin_bulkuserentity_check_config($verbose = false)
{
    return true;
}

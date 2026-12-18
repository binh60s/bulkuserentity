<?php
/**
 * Install/uninstall hooks. This plugin does not create plugin tables.
 */

function plugin_bulkuserentity_install()
{
    return true;
}

function plugin_bulkuserentity_uninstall()
{
    // No plugin-owned data to remove.
    return true;
}

<?php

/* Reminder: always indent with 4 spaces (no tabs). */
// +---------------------------------------------------------------------------+
// | Ban Plugin 2.0.0                                                          |
// +---------------------------------------------------------------------------+
// | install_defaults.php                                                      |
// |                                                                           |
// | Initial Installation Defaults used when loading the online configuration  |
// | records. These settings are only used during the initial installation     |
// | and not referenced any more once the plugin is installed.                 |
// +---------------------------------------------------------------------------+
// | Copyright (C) 2008-2010 by the following authors:                         |
// |                                                                           |
// | Authors: Blaine Lang      - blaine AT portalparts DOT com                 |
// |          Dirk Haun        - dirk AT haun-online DOT de                    |
// +---------------------------------------------------------------------------+
// |                                                                           |
// | This program is free software; you can redistribute it and/or             |
// | modify it under the terms of the GNU General Public License               |
// | as published by the Free Software Foundation; either version 2            |
// | of the License, or (at your option) any later version.                    |
// |                                                                           |
// | This program is distributed in the hope that it will be useful,           |
// | but WITHOUT ANY WARRANTY; without even the implied warranty of            |
// | MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the             |
// | GNU General Public License for more details.                              |
// |                                                                           |
// | You should have received a copy of the GNU General Public License         |
// | along with this program; if not, write to the Free Software Foundation,   |
// | Inc., 59 Temple Place - Suite 330, Boston, MA  02111-1307, USA.           |
// |                                                                           |
// +---------------------------------------------------------------------------+

/**
* Install data and defaults for the Ban plugin configuration
*
* @package Ban
*/

if (isset($_SERVER['PHP_SELF']) && strpos(strtolower($_SERVER['PHP_SELF']), 'install_defaults.php') !== false) {
    die('This file can not be used on its own!');
}


/**
* Initialize Ban plugin configuration
*
* Creates the database entries for the configuation if they don't already
* exist. Initial values will be taken from $_BAN_CONF if available (e.g. from
* an old config.php), uses $_BAN_DEFAULT otherwise.
*
* @return   boolean     true: success; false: an error occurred
*
*/
function plugin_initconfig_ban()
{
    return BAN_installNativeConfig(false);
}

require_once __DIR__ . '/lib/BanConfig.php';

/**
 * Initialize only missing rows. Explicit upgrade imports backed-up legacy settings.
 * @param bool $upgrade Existing Ban 2.0.5 installation
 * @return bool
 */
function BAN_installNativeConfig($upgrade)
{
    global $_CONF, $_TABLES, $_BAN_CONF;
    $c = config::get_instance();
    $native = $c->get_config('ban');
    $native = is_array($native) ? $native : array();
    $legacy = array();
    if ($upgrade) {
        // A deployment may supply an administrator-reviewed per-site legacy copy.
        $file = $_CONF['path_data'] . 'ban-legacy-config.php';
        if (is_file($file)) {
            $legacy = BAN_readLegacySettings($file);
        } elseif (is_array($_BAN_CONF)) {
            $legacy = $_BAN_CONF;
        }
    }
    $values = BAN_mergeConfig($legacy, $native);
    $structure = array(array('sg_main','subgroup',0));
    foreach (array('main','ttl','logging','sfs','behavior') as $id => $tab) {
        $structure[] = array('tab_' . $tab, 'tab', $id);
        $structure[] = array('fs_' . $tab, 'fieldset', $id);
    }
    foreach ($structure as $item) {
        if (!BAN_configRowExists($item[0])) {
            $c->add($item[0], NULL, $item[1], 0, $item[2], NULL, 0, true, 'ban', $item[2]);
        }
        if (!BAN_configRowExists($item[0])) {
            return false;
        }
    }
    $sort = 10;
    foreach (BAN_configSchema() as $key => $def) {
        if (!BAN_configRowExists($key)) {
            $c->add($key, $values[$key], $def[1], 0, $def[3], $def[2], $sort, true, 'ban', $def[3]);
        }
        if (!BAN_configRowExists($key)) {
            return false;
        }
        $sort += 10;
    }
    // On upgrades, create any missing rights without replacing existing mappings.
    if ($upgrade) {
        $group = (int) DB_getItem($_TABLES['groups'], 'grp_id', "grp_name='Ban Admin'");
        if ($group <= 0) {
            return false;
        }
        foreach (array('main','ttl','logging','sfs','behavior') as $tab) {
            $name = 'config.ban.tab_' . $tab;
            $feature = (int) DB_getItem($_TABLES['features'], 'ft_id', "ft_name='$name'");
            if (!$feature) {
                if (DB_query("INSERT INTO {$_TABLES['features']} (ft_name, ft_descr) VALUES ('$name', 'Configure Ban settings')", 1) === false) {
                    return false;
                }
                $feature = (int) DB_getItem($_TABLES['features'], 'ft_id', "ft_name='$name'");
            }
            if (!$feature) {
                return false;
            }
            if (!DB_count($_TABLES['access'], array('acc_ft_id','acc_grp_id'), array($feature,$group))) {
                if (DB_query("INSERT INTO {$_TABLES['access']} (acc_ft_id, acc_grp_id) VALUES ($feature,$group)", 1) === false) {
                    return false;
                }
            }
        }
    }
    return true;
}

/**
 * Verify a persisted native configuration row.
 * @param string $key Schema key
 * @return bool
 */
function BAN_configRowExists($key)
{
    global $_TABLES;
    return DB_count($_TABLES['conf_values'], array('name','group_name'), array($key,'ban')) === 1 ||
        (int) DB_count($_TABLES['conf_values'], array('name','group_name'), array($key,'ban')) === 1;
}

/**
 * Read a trusted administrator-created PHP file returning an array of legacy settings.
 * @param string $file Site-local backup file
 * @return array
 */
function BAN_readLegacySettings($file)
{
    $values = include $file;
    return is_array($values) ? $values : array();
}

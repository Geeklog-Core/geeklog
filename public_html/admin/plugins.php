<?php

/* Reminder: always indent with 4 spaces (no tabs). */
// +---------------------------------------------------------------------------+
// | Geeklog 2.1                                                               |
// +---------------------------------------------------------------------------+
// | plugins.php                                                               |
// |                                                                           |
// | Geeklog plugin administration page.                                       |
// +---------------------------------------------------------------------------+
// | Copyright (C) 2000-2011 by the following authors:                         |
// |                                                                           |
// | Authors: Tony Bibbs        - tony AT tonybibbs DOT com                    |
// |          Mark Limburg      - mlimburg AT users DOT sourceforge DOT net    |
// |          Jason Whittenburg - jwhitten AT securitygeeks DOT com            |
// |          Dirk Haun         - dirk AT haun-online DOT de                   |
// |          Matt West         - matt AT mattdanger DOT net                   |
// |          Rouslan Placella  - rouslan {at} placella {dot} com              |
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
 * This is the plugin administration page. Here you can install, uninstall,
 * upgrade, enable, disable, and upload plugins.
 */

/**
 * Geeklog common function library
 */
require_once '../lib-common.php';

/**
 * Security check to ensure user even belongs on this page
 */
require_once 'auth.inc.php';

// Uncomment the line below if you need to debug the HTTP variables being passed
// to the script.  This will sometimes cause errors but it will allow you to see
// the data being passed in a POST operation
// echo COM_debug($_POST);

// define upload error codes introduced in later PHP versions
if (!defined('UPLOAD_ERR_NO_TMP_DIR')) {
    define('UPLOAD_ERR_NO_TMP_DIR', 6);
}
if (!defined('UPLOAD_ERR_CANT_WRITE')) {
    define('UPLOAD_ERR_CANT_WRITE', 7);
}
if (!defined('UPLOAD_ERR_EXTENSION')) {
    define('UPLOAD_ERR_EXTENSION', 8);
}

$display = '';

if (!SEC_hasRights('plugin.edit')) {
    $display .= COM_showMessageText($MESSAGE[29], $MESSAGE[30]);
    $display = COM_createHTMLDocument($display, array('pagetitle' => $MESSAGE[30]));
    COM_accessLog("User {$_USER['username']} tried to illegally access the plugin administration screen.");
    COM_output($display);
    exit;
}

/**
 * Shows the plugin information center for installed plugins
 *
 * @param    string $pi_name Plugin name
 * @return   string              HTML for plugin editor form or error message
 * @todo     FIXME   Move that COM_errorLog message to the language files ...
 */
function plugin_info_installed($pi_name)
{
    global $_CONF, $_TABLES, $_USER, $LANG32, $LANG_ADMIN;

    $retval = '';

    if (strlen($pi_name) == 0) {
        $retval .= COM_showMessageText($LANG32[12], $LANG32[13]);

        return $retval;
    }

    $result = DB_query("SELECT pi_homepage,pi_version,pi_gl_version,pi_enabled,pi_load FROM {$_TABLES['plugins']} WHERE pi_name = '$pi_name'");
    if (DB_numRows($result) <> 1) {
        // Serious problem, we got a pi_name that doesn't exist
        // or returned more than one row
        $msg = COM_errorLog('Error in editing plugin ' . $pi_name
            . '. Either the plugin does not exist or there is more than one row with with same pi_name.  Bailing out to prevent trouble.');
        $retval .= COM_showMessageText($msg, $LANG32[13]);

        return $retval;
    }

    $A = DB_fetchArray($result);

    $plg_templates = COM_newTemplate(CTL_core_templatePath($_CONF['path_layout'] . 'admin/plugins'));
    $plg_templates->set_file('editor', 'editor.thtml');
    $plg_templates->set_var('start_block_editor', COM_startBlock($LANG32[13], '', COM_getBlockTemplate('_admin_block', 'header')));
    $plg_templates->set_var('pi_icon', PLG_getIcon($pi_name));
    $plugin_code_version = PLG_chkVersion($pi_name);
    if (empty($plugin_code_version)) {
        $code_version = $LANG_ADMIN['na'];
    } else {
        $code_version = $plugin_code_version;
    }
    $pi_installed_version = $A['pi_version'];
    $plg_templates->set_var('lang_pluginname', $LANG32[26]);
    $plg_templates->set_var('pi_name', $pi_name);
    $plg_templates->set_var('pi_display_name', plugin_get_pluginname($pi_name));
    $plg_templates->set_var('lang_pluginhomepage', $LANG32[27]);
    $plg_templates->set_var('pi_homepage', $A['pi_homepage']);
    $plg_templates->set_var('lang_pluginversion', $LANG32[28]);
    $plg_templates->set_var('pi_version', $A['pi_version']);
    $plg_templates->set_var('lang_plugincodeversion', $LANG32[33]);
    $plg_templates->set_var('pi_codeversion', $code_version);
    $plg_templates->set_var('lang_load', $LANG32[43]);
    $plg_templates->set_var('pi_load', $A['pi_load']);
    $plg_templates->set_var('lang_dependencies', $LANG32[50]);
    $plg_templates->set_var('pi_dependencies', PLG_printDependencies($pi_name, $A['pi_gl_version']));
    $plg_templates->set_var('lang_enabled', $LANG32[19]);
    if ($A['pi_enabled'] == 1) {
        $plg_templates->set_var('pi_enabled', $LANG32[20]);
    } else {
        if (file_exists($_CONF['path'] . 'plugins/' . $pi_name
            . '/functions.inc')) {
            $plg_templates->set_var('pi_enabled', $LANG32[21]);
        } else {
            $plg_templates->set_var('pi_unavailable', true);
            $plg_templates->set_var('pi_enabled', $LANG32[54]);
        }
    }
    $plg_templates->set_var('back', $LANG32[60]);
    $plg_templates->set_var('gltoken', SEC_createToken());
    $plg_templates->set_var('gltoken_name', CSRF_TOKEN);
    $plg_templates->set_var('end_block',
        COM_endBlock(COM_getBlockTemplate('_admin_block', 'footer')));

    $retval .= $plg_templates->finish($plg_templates->parse('output', 'editor'));

    return $retval;
}

/**
 * Shows the plugin information center for uninstalled plugins
 *
 * @param    string $pi_name Plugin name
 * @return   string              HTML for plugin editor form or error message
 */
function plugin_info_uninstalled($pi_name)
{
    global $_CONF, $_TABLES, $_USER, $LANG32, $LANG_ADMIN;

    $retval = '';
    if (strlen($pi_name) == 0) {
        $retval .= COM_showMessageText($LANG32[12], $LANG32[13]);

        return $retval;
    }
    // Get data
    $params = PLG_getParams($pi_name);

    // Do template stuff
    $plg_templates = COM_newTemplate(CTL_core_templatePath($_CONF['path_layout'] . 'admin/plugins'));
    $plg_templates->set_file('editor', 'info.thtml');
    $plg_templates->set_var('start_block_editor', COM_startBlock('',
        '', COM_getBlockTemplate('_admin_block', 'header')));
    $plg_templates->set_var('pi_icon', PLG_getIcon($pi_name));
    $plg_templates->set_var('title', $LANG32[13]);
    $plg_templates->set_var('lang_pluginname', $LANG32[26]);
    $plg_templates->set_var('pi_display_name', plugin_get_pluginname($pi_name));
    $plg_templates->set_var('lang_pluginversion', $LANG32[17]);
    $plg_templates->set_var('pi_version', $params['info']['pi_version']);
    $plg_templates->set_var('lang_pluginhomepage', $LANG32[27]);
    if (!empty($params['info']['pi_homepage'])) {
        $plg_templates->set_var('pi_homepage', COM_CreateLink($params['info']['pi_homepage'], $params['info']['pi_homepage']));
    } else {
        $plg_templates->set_var('pi_homepage', $LANG_ADMIN['na']);
    }
    $pi_deps = PLG_printDependencies($pi_name, $params['info']['pi_gl_version']);
    $plg_templates->set_var('lang_dependencies', $LANG32[50]);
    $plg_templates->set_var('pi_dependencies', $pi_deps);
    $plg_templates->set_var('back', $LANG32[60]);
    $plg_templates->set_var('end_block',
        COM_endBlock(COM_getBlockTemplate('_admin_block', 'footer')));
    $retval .= $plg_templates->finish($plg_templates->parse('output', 'editor'));

    return $retval;
}

/**
 * Toggle plugin status from enabled to disabled and back
 *
 * @param    array $plugin_name name of the plugin to be toggled
 * @return   void
 */
function changePluginStatus($plugin_name)
{
    global $_TABLES, $_DB_table_prefix, $_PLUGINS;

    if (!empty($plugin_name)) {
        // First find out the current state of the plugin
        $plugin_is_enabled = '';
        $sql = "SELECT pi_enabled FROM {$_TABLES['plugins']} WHERE pi_name = ('{$plugin_name}')";
        $result = DB_query($sql);
        if (DB_numRows($result) > 0) {
            list($plugin_is_enabled) = DB_fetchArray($result);
        }
        // Then toggle the state of the plugin
        if ($plugin_is_enabled == '1') {
            // Disable plugin
            PLG_enableStateChange($plugin_name, false);
            DB_change($_TABLES['plugins'], 'pi_enabled', 0,
                'pi_name', $plugin_name);
            $status = 'disabled';
        } elseif ($plugin_is_enabled === '0') {
            // Enable plugin
            PLG_enableStateChange($plugin_name, true);
            DB_change($_TABLES['plugins'], 'pi_enabled', 1,
                'pi_name', $plugin_name);
            $status = 'enabled';
        } else {
            return;
        }

        // Callbacks must see the persisted plugin state in load order.
        $result = DB_query("SELECT pi_name FROM {$_TABLES['plugins']} WHERE pi_enabled = 1 ORDER BY pi_load ASC");
        $_PLUGINS = array();
        while ($row = DB_fetchArray($result)) {
            $_PLUGINS[] = $row['pi_name'];
        }
        PLG_pluginStateChange($plugin_name, $status);
    }
}

/**
 * Creates list of uninstalled plugins (if any) and offers install link to them.
 *
 * @param    string $token Security token to use in list
 * @return   string          HTML containing list of uninstalled plugins
 */
function show_newplugins($token)
{
    global $_CONF, $_TABLES, $LANG32;

    require_once $_CONF['path_system'] . 'lib-admin.php';

    $plugins = array();
    $plugins_dir = $_CONF['path'] . 'plugins/';
    $fd = opendir($plugins_dir);
    $index = 1;
    $retval = '';
    $data_arr = array();

    while (($dir = @readdir($fd)) == true) {
        if (($dir !== '.') && ($dir !== '..') && ($dir !== 'CVS') &&
            (substr($dir, 0, 1) !== '.') && is_dir($plugins_dir . $dir)
        ) {
            clearstatcache();
            // Check and see if this plugin is installed - if there is a record.
            // If not then it's a new plugin
            if (DB_count($_TABLES['plugins'], 'pi_name', $dir) == 0) {
                $plugin_ok = false;
                $plugin_new_style = false;
                // additionally, check if a 'functions.inc' exists
                if (file_exists($plugins_dir . $dir . '/functions.inc')) {
                    // new plugins will have a autoinstall.php
                    if (file_exists($plugins_dir . $dir . '/autoinstall.php')) {
                        $plugin_ok = true;
                        $plugin_new_style = true;
                    } else {
                        // and finally, since we're going to link to it, check
                        // if an install script exists
                        $adminurl = $_CONF['site_admin_url'];
                        if (strrpos($adminurl, '/') == strlen($adminurl)) {
                            $adminurl = substr($adminurl, 0, -1);
                        }
                        $pos = strrpos($adminurl, '/');
                        if ($pos === false) {
                            // didn't work out - use the URL
                            $admindir = $_CONF['site_admin_url'];
                        } else {
                            $admindir = $_CONF['path_html']
                                . substr($adminurl, $pos + 1);
                        }
                        $fh = @fopen($admindir . '/plugins/' . $dir
                            . '/install.php', 'r');
                        if ($fh) {
                            fclose($fh);
                            $plugin_ok = true;
                            $plugin_new_style = false;
                        }
                    }
                    if ($plugin_ok) {
                        if ($plugin_new_style) {
                            $url = $_CONF['site_admin_url'] . '/plugins.php'
                                . '?mode=autoinstall&amp;plugin=' . $dir;
                        } else {
                            $url = $_CONF['site_admin_url'] . '/plugins/' . $dir
                                . '/install.php?action=install';
                        }
                        $url .= '&amp;' . CSRF_TOKEN . '=' . $token;
                        $data_arr[] = array(
                            'pi_name'         => $dir,
                            'pi_display_name' => plugin_get_pluginname($dir),
                            'pi_gl_version'   => '',
                            'number'          => $index,
                            'install_link'    => $url,
							'token'    		  => $token,
                        );
                        $index++;
                    }
                }
            }
        }
    }

    $header_arr = array(      # display 'text' and use table field 'field'
        array('text' => $LANG32[59], 'field' => 'info_uninstalled'),
        array('text' => $LANG32[16], 'field' => 'pi_display_name'),
        array('text' => $LANG32[17], 'field' => 'pi_version'),
        array('text' => $LANG32[50], 'field' => 'pi_dependencies'),
        array('text' => $LANG32[22], 'field' => 'install_link'),
    );
	if (SEC_hasRights('plugin.install') && SEC_hasRights('plugin.upload')) {
		$header_arr[] = array('text' => $LANG32['delete'], 'field' => 'delete_plugin');
	}

    $text_arr = array('title'    => $LANG32[14],
                      'form_url' => $_CONF['site_admin_url'] . '/plugins.php',
    );
    $retval .= ADMIN_simpleList('ADMIN_getListField_newplugins', $header_arr, $text_arr, $data_arr);

    return $retval;
}

/**
 * Updates a plugin (call its upgrade function).
 *
 * @param    string $pi_name name of the plugin to uninstall
 * @return   string              HTML for error or success message
 */
function do_update($pi_name)
{
    global $_CONF, $LANG32;

    $retval = '';

    if (!empty($pi_name)) {
        $result = PLG_upgrade($pi_name);
        if ($result > 0) {
            if ($result === true) { // Catch returns that are just true/false
                PLG_pluginStateChange($pi_name, 'upgraded');
                COM_redirect($_CONF['site_admin_url'] . '/plugins.php?msg=60');
            } else {    // Plugin returned a message number
                COM_redirect($_CONF['site_admin_url']
                    . '/plugins.php?msg=' . $result . '&amp;plugin='
                    . $pi_name
                );
            }
        } else {  // Plugin function returned a false
            $retval = COM_showMessage(95);
        }
    } else { // no plugin name given
        $retval = COM_showMessageText($LANG32[12], $LANG32[13]);
    }

    $retval = COM_createHTMLDocument($retval, array('pagetitle' => $LANG32[13]));

    return $retval;
}


/**
 * Uninstall a plugin (call its uninstall function).
 *
 * @param    string $pi_name name of the plugin to uninstall
 * @return   string              HTML for error or success message
 */
function do_uninstall($pi_name)
{
    global $_CONF, $_TABLES, $_DB_table_prefix;

    $retval = false;

    if (empty($pi_name) || (strlen($pi_name) == 0)) {
        return false;
    }

    // if the plugin is disabled, load the functions.inc now
    if (!function_exists('plugin_uninstall_' . $pi_name) &&
        !function_exists('plugin_autouninstall_' . $pi_name)
    ) {
        require_once $_CONF['path'] . 'plugins/' . $pi_name . '/functions.inc';
    }

    if (PLG_uninstall($pi_name)) {
        PLG_pluginStateChange($pi_name, 'uninstalled');

        $retval = 45; // success msg
    } else {
        $retval = 95; // error msg
    }

    return $retval;
}

/**
 * Delete a plugin files
 *
 * @param    string $pi_name name of the plugin to delete
 * @return   string              HTML for error or success message
 */
function do_deletefiles($pi_name)
{
    global $_CONF, $_TABLES, $_DB_table_prefix;

    $retval = false;

    if (empty($pi_name) || (strlen($pi_name) == 0)) {
        return false;
    }

	if (PLG_checkAvailable($pi_name, 0) == 'uninstalled') {
		$plugin_dir = $_CONF['path'] . 'plugins/' . $pi_name;
		if (file_exists($plugin_dir)) {
			Geeklog\FileSystem::remove($plugin_dir);
		}

		$public_dir = $_CONF['path_html'] . $pi_name;
		if (file_exists($public_dir)) {
			Geeklog\FileSystem::remove($public_dir);
		}

		$admin_dir = $_CONF['path_admin'] . 'plugins/' . $pi_name;
		if (file_exists($admin_dir)) {
			Geeklog\FileSystem::remove($admin_dir);
		}

        $retval = 160; // success msg
    } else {
        $retval = 95; // error msg
    }

    return $retval;
}

/**
 * List available plugins
 *
 * @param    string $token Security token
 * @return   string          formatted list of plugins
 */
function listplugins($token)
{
    global $_CONF, $_TABLES, $LANG32, $LANG_ADMIN, $_IMAGE_TYPE;

    require_once $_CONF['path_system'] . 'lib-admin.php';

    $outcome = PLG_resolveDependencies();

    $retval = '';
    $header_arr = array(      # display 'text' and use table field 'field'
        array('text' => $LANG32[59], 'field' => 'info_installed', 'sort' => false),
        array('text' => $LANG32[43], 'field' => 'pi_load', 'sort' => true),
        array('text' => $LANG32[16], 'field' => 'pi_name', 'sort' => true),
        array('text' => $LANG32[17], 'field' => 'pi_version', 'sort' => true),
        array('text' => $LANG32[50], 'field' => 'pi_dependencies', 'sort' => false),    // No corresponding field in "plugins" table
        array('text' => $LANG_ADMIN['enabled'], 'field' => 'pi_enabled', 'sort' => true),
        array('text' => $LANG32[25], 'field' => 'delete', 'sort' => false),
    );
	
    $defsort_arr = array('field' => 'pi_load', 'direction' => 'asc');

    $menu_arr = array(
        array(
            'url'  => $_CONF['site_admin_url'],
            'text' => $LANG_ADMIN['admin_home'],
        ),
    );

    // JS required by the delete feature
    $retval .= '<script type="text/javascript">/* quick Javascript confirmation function */';
    $retval .= 'function confirm_action(msg,url){if(confirm(msg)){location.href=url;}}';
    $retval .= '</script>';

    $retval .= COM_startBlock($LANG32[5], '',
        COM_getBlockTemplate('_admin_block', 'header'));

    if ($outcome == false) {
        $retval .= COM_showMessageText($LANG32[58]);
    }

    $retval .= ADMIN_createMenu(
        $menu_arr,
        $LANG32[11],
        $_CONF['layout_url'] . '/images/icons/plugins.' . $_IMAGE_TYPE
    );

    $text_arr = array(
		'title'    => $LANG32['installed_plugins'],
        'has_extras'   => true,
        'instructions' => $LANG32[11],
        'form_url'     => $_CONF['site_admin_url'] . '/plugins.php',
    );

    $query_arr = array(
        'table'          => 'plugins',
        'sql'            => "SELECT pi_name, pi_version, pi_gl_version, pi_load, "
            . "pi_enabled, pi_homepage FROM {$_TABLES['plugins']} WHERE 1=1",
        'query_fields'   => array('pi_name'),
        'default_filter' => '',
    );

    // this is a dummy variable so we know the form has been used if all plugins
    // should be disabled in order to disable the last one.
    $form_arr = array(
        'top'    => '<input type="hidden" name="' . CSRF_TOKEN . '" value="'
            . $token . '"' . XHTML . '>',
        'bottom' => '<input type="hidden" name="pluginenabler" value="true"'
            . XHTML . '>',
    );

    $retval .= ADMIN_list('plugins', 'ADMIN_getListField_plugins', $header_arr,
        $text_arr, $query_arr, $defsort_arr, '', $token, '', $form_arr, false);
    $retval .= COM_endBlock(COM_getBlockTemplate('_admin_block', 'footer'));

    return $retval;
}

/**
 * Re-orders all plugins by load order in increments of 10
 *
 * @return   void
 */
function reorderplugins()
{
    global $_TABLES;

    $pluginOrd = 10;
    $stepNumber = 10;

    $sql = "SELECT * FROM {$_TABLES['plugins']} ORDER BY pi_load ASC;";
    $result = DB_query($sql);
    while ($A = DB_fetchArray($result)) {
        if ($A['pi_load'] != $pluginOrd) {  // only update incorrect ones
            DB_query("UPDATE {$_TABLES['plugins']} SET pi_load = '{$pluginOrd}' WHERE pi_name = '{$A['pi_name']}'");
        }
        $pluginOrd += $stepNumber;
    }
}

/**
 * Change the load order of a plugin
 *
 * @param    string $pi_name     Name of the plugin
 * @param    mixed  $where       Where to move the plugin specified by $pi_name.
 *                               Valid values are "up" and "dn", which stand for
 *                               "Move 'Up' or 'Down' through the load order"
 *                               or any integer between 0 and 10000.
 * @return   void
 */
function change_load_order($pi_name = '', $where = '')
{
    if (!empty($pi_name) && !empty($where)) {
        global $_CONF, $_TABLES;
        $q = "SELECT pi_load FROM {$_TABLES['plugins']} WHERE pi_name = '$pi_name'";
        $q = DB_query($q);
        if (DB_numRows($q) == 1) { // if the plugin exists
            $query = '';
            switch ($where) {
                case "up":
                    $A = DB_fetchArray($q);
                    if ($A['pi_load'] > 10) { // no negative values
                        $query = "UPDATE {$_TABLES['plugins']} SET pi_load = pi_load-11 WHERE pi_name = '{$pi_name}'";
                    }
                    break;

                case "dn":
                    $query = "UPDATE {$_TABLES['plugins']} SET pi_load = pi_load+11 WHERE pi_name = '{$pi_name}'";
                    break;

                default:
                    if (is_numeric($where) && $where >= 0 && $where <= 10000) {
                        $where = (int) $where;
                        $query = "UPDATE {$_TABLES['plugins']} SET pi_load = {$where} WHERE pi_name = '{$pi_name}'";
                    } else {
                        COM_errorLog("plugins admin error: Attempt to assign an invalid load order '$where' to plugin '$pi_name'");
                    }
                    break;
            }
            if (!empty($query)) {
                DB_query($query);
                reorderplugins();
            }
        } else {
            COM_errorLog("plugins admin error: Attempt to move a non existent plugin: $pi_name");
        }
    }
}

/**
 * Check if an error occurred while uploading a file
 *
 * @param   array $mFile    $_FILE['uploaded_file']
 * @return  mixed           Returns the error string if an error occurred,
 *                          returns false if no error occurred
 */
function plugin_getUploadError($mFile)
{
    global $LANG32;

    $retval = '';

    if (isset($mFile['error']) && ($mFile['error'] !== UPLOAD_ERR_OK)) { // If an error occurred while uploading the file.
        if ($mFile['error'] > UPLOAD_ERR_EXTENSION) { // If the error code isn't known
            $retval = $LANG32[99]; // Unknown error
        } else {
            $retval = $LANG32[$mFile['error'] + 100]; // Print the error
        }
    } else { // If no upload error occurred
        $retval = false;
    }

    return $retval;
}

/**
 * Check if uploads are possible
 *
 * @return   array     a list of errors or an empty array, if there weren't any.
 */
function plugin_upload_enabled()
{
    global $_CONF, $LANG32;

    // If 'file_uploads' is enabled in php.ini
    // and the plugin directories are writable by the web server.
    $errors = array();
    
    if (COM_isDemoMode()) {
        $errors[] = $LANG32[69];
    }
    if (!ini_get('file_uploads')) {
        $errors[] = $LANG32[66];
    }
    if (!is_writable($_CONF['path'] . 'plugins/')) {
        $errors[] = sprintf($LANG32[67], $_CONF['path'] . 'plugins/');
    }
    if (!is_writable($_CONF['path_html'])) {
        $errors[] = sprintf($LANG32[67], $_CONF['path_html']);
    }
    if (!is_writable($_CONF['path_admin'] . 'plugins/')) {
        $errors[] = sprintf($LANG32[67], $_CONF['path_admin'] . 'plugins/');
    }
    if (!SEC_hasRights('plugin.install')) {
        $errors[] = $LANG32[68];
    }
    if (!SEC_hasRights('plugin.upload')) {
        $errors[] = $LANG32[69];
    }

    return $errors;
}

/**
 * Display upload form
 *
 * @param    string $token Security token
 * @return   string          HTML for the upload form
 */
function plugin_show_uploadform($token)
{
    global $_CONF, $LANG28, $LANG32;

    $plg_templates = COM_newTemplate(CTL_core_templatePath($_CONF['path_layout'] . 'admin/plugins'));
    $plg_templates->set_file('upload', 'upload.thtml');    
    $plg_templates->set_var('start_block_editor', COM_startBlock('', '', COM_getBlockTemplate('_admin_block', 'header')));    

    // Check if all the requirements needed to upload a plugin are met
    $errors = plugin_upload_enabled();
    if (count($errors) == 0) {
        // Show the upload form
        $plg_templates->set_var('lang_message', $LANG32[40]);
        $plg_templates->set_var('lang_file_title', $LANG28[29]);
        $plg_templates->set_var('lang_upload', $LANG32[41]);
        $plg_templates->set_var('gltoken', SEC_createToken());
        $plg_templates->set_var('gltoken_name', CSRF_TOKEN);
        $plg_templates->set_var('end_block', COM_endBlock(COM_getBlockTemplate('_admin_block', 'footer')));        
    } else {
        // Show the errors
        $plg_templates->set_var('show_errors', true);
        $plg_templates->set_var('lang_error_message', $LANG32[65]);
        $plg_templates->set_block('upload', 'error_items'); 
        foreach ($errors as $key => $value) {
            $plg_templates->set_var('error_item', $value);
            $plg_templates->parse('error_items', 'error_items', true);
            
        }
    }
    
    return $plg_templates->finish($plg_templates->parse('output', 'upload'));
}

/**
 * Restore backed-up directories when plugin extraction fails.
 *
 * @param string $plugin Plugin directory name
 * @param bool   $had_previous Whether a previous version existed
 */
function plugin_restore_previous_files($plugin, $had_previous)
{
    global $_CONF;

    $paths = array(
        $_CONF['path'] . 'plugins/' . $plugin,
        $_CONF['path_html'] . $plugin,
        $_CONF['path_admin'] . 'plugins/' . $plugin,
    );
    foreach ($paths as $path) {
        if ($had_previous && file_exists($path . '.previous')) {
            if (file_exists($path)) {
                Geeklog\FileSystem::remove($path);
            }
            if (!rename($path . '.previous', $path)) {
                COM_errorLog("Plugin upload rollback failed for '$path'.");
            }
        }
    }
}

/**
 * Restore the plugin's database enable state after a failed upload.
 */
function plugin_restore_upload_state($plugin, $was_enabled, $callback)
{
    global $_TABLES;

    if ($was_enabled) {
        if (is_callable($callback)) {
            changePluginStatus($plugin);
        } else {
            DB_change($_TABLES['plugins'], 'pi_enabled', 1, 'pi_name', $plugin);
        }
    }
}

/**
 * Invalidate PHP bytecode for newly deployed plugin files, when supported.
 */
function plugin_invalidate_uploaded_opcache($plugin)
{
    global $_CONF;

    if (!function_exists('opcache_invalidate')) {
        return;
    }

    $paths = array(
        $_CONF['path'] . 'plugins/' . $plugin,
        $_CONF['path_html'] . $plugin,
        $_CONF['path_admin'] . 'plugins/' . $plugin,
    );

    foreach ($paths as $path) {
        if (!is_dir($path)) {
            continue;
        }
        $files = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS)
        );
        foreach ($files as $file) {
            if ($file->isFile() && preg_match('/\.(php|inc)$/i', $file->getFilename())) {
                @opcache_invalidate($file->getPathname(), true);
            }
        }
    }
}

/**
 * Handle uploaded plugin
 *
 * @return   string      HTML: redirect or main plugin screen + error message
 */
function plugin_upload()
{
    global $_CONF, $_TABLES;

    $retval = '';

    $upload_success = false;

    // If an error occurred while uploading the file.
    $error_msg = plugin_getUploadError($_FILES['plugin']);
    if (!empty($error_msg)) {
        $retval .= plugin_main($error_msg);
    } else {
        $plugin_file = $_CONF['path_data'] . $_FILES['plugin']['name']; // Name the plugin file

        try {
            $archive = new Unpacker($_FILES['plugin']['tmp_name'], $_FILES['plugin']['type']);
        } catch (Exception $e) {
            COM_redirect($_CONF['site_admin_url'] . '/plugins.php?msg=161');
            exit;
        }

        $tmp = $archive->getList(); // Grab the contents of the tarball to see what the plugin name is
        $dirName = isset($tmp[0]['filename'])
            ? preg_replace('/\\/.*$/', '', $tmp[0]['filename']) : '';

        // Never use an archive-supplied path as a plugin directory name.
        if (!preg_match('/^[a-zA-Z0-9_-]+$/D', $dirName)) {
            COM_redirect($_CONF['site_admin_url'] . '/plugins.php?msg=100');
            exit;
        }

        if (empty($dirName)) { // If $dirname is blank it's probably because the user uploaded a non Tarball file.
            COM_redirect($_CONF['site_admin_url'] . '/plugins.php?msg=100');
        } else {
            $pi_did_exist = false; // plugin directory already existed
            $pi_had_entry = false; // plugin had an entry in the database
            $pi_was_enabled = false; // plugin was enabled
            $callback = 'plugin_enablestatechange_' . $dirName;

            if (file_exists($_CONF['path'] . 'plugins/' . $dirName)) {
                $pi_did_exist = true;

                // plugin directory already exists
                $pstatus = DB_query("SELECT pi_name, pi_enabled FROM {$_TABLES['plugins']} WHERE pi_name = '$dirName'");
                $A = DB_fetchArray($pstatus);
                if (isset($A['pi_name'])) {
                    $pi_had_entry = true;
                    $pi_was_enabled = ($A['pi_enabled'] == 1);
                }

                if ($pi_was_enabled) {
                    // disable temporarily while we move the files around
                    if (is_callable($callback)) {
                        changePluginStatus($dirName);
                    } else {
                        DB_change($_TABLES['plugins'], 'pi_enabled', 0,
                            'pi_name', $dirName);
                    }
                }

                $plugin_dir = $_CONF['path'] . 'plugins/' . $dirName;
                if (file_exists($plugin_dir . '.previous')) {
                    Geeklog\FileSystem::remove($plugin_dir . '.previous');
                }
                if (file_exists($plugin_dir) &&
                    !rename($plugin_dir, $plugin_dir . '.previous')
                ) {
                    plugin_restore_upload_state($dirName, $pi_was_enabled, $callback);
                    COM_redirect($_CONF['site_admin_url'] . '/plugins.php?msg=72');
                    exit;
                }

                $public_dir = $_CONF['path_html'] . $dirName;
                if (file_exists($public_dir . '.previous')) {
                    Geeklog\FileSystem::remove($public_dir . '.previous');
                }
                if (file_exists($public_dir) &&
                    !rename($public_dir, $public_dir . '.previous')
                ) {
                    plugin_restore_previous_files($dirName, true);
                    plugin_restore_upload_state($dirName, $pi_was_enabled, $callback);
                    COM_redirect($_CONF['site_admin_url'] . '/plugins.php?msg=72');
                    exit;
                }

                $admin_dir = $_CONF['path_admin'] . 'plugins/' . $dirName;
                if (file_exists($admin_dir . '.previous')) {
                    Geeklog\FileSystem::remove($admin_dir . '.previous');
                }
                if (file_exists($admin_dir) &&
                    !rename($admin_dir, $admin_dir . '.previous')
                ) {
                    plugin_restore_previous_files($dirName, true);
                    plugin_restore_upload_state($dirName, $pi_was_enabled, $callback);
                    COM_redirect($_CONF['site_admin_url'] . '/plugins.php?msg=72');
                    exit;
                }
            }

            /**
             * Install the plugin
             * This doesn't work if the public_html & public_html/admin/plugins directories aren't 777
             */

            $pi_name = $dirName;

            // Do not discard backups if extraction or installation fails.
            $upload_success = $archive->unpack($_CONF['path'] . 'plugins/');
            $plg_path = $_CONF['path'] . 'plugins/' . $pi_name . '/';

            // Check legacy plugin metadata in the extracted directory.
            // Never extract plugin archives into persistent site data.
            if ($upload_success) {
                $plugin_inst = $plg_path . 'admin/install.php';

                if (is_file($plugin_inst)) {
                    $fileData = file_get_contents($plugin_inst);

                    if ($fileData === false) {
                        $upload_success = false;
                    } else {
                        $fileData = str_replace(
                            array("\n", ' '), '', $fileData
                        );
                        $name = preg_replace(
                            '/^.*\$pi\_name=\'/', '', $fileData
                        );
                        $name = preg_replace('/\'.*$/', '', $name);

                        if (!empty($name) &&
                            !preg_match('/\<\?php/', $name) &&
                            !preg_match('/--/', $name) &&
                            $name !== $dirName
                        ) {
                            COM_errorLog(
                                "Plugin upload rejected: archive directory and plugin name differ."
                            );
                            $upload_success = false;
                        }
                    }
                }
            }

            if ($upload_success && file_exists($plg_path . 'functions.inc')) {
                if (file_exists($plg_path . 'public_html')) {
                    $upload_success = rename($plg_path . 'public_html', $_CONF['path_html'] . $pi_name);
                }
                if ($upload_success && file_exists($plg_path . 'admin')) {
                    $upload_success = rename($plg_path . 'admin', $_CONF['path_admin'] . 'plugins/' . $pi_name);
                }
            } else {
                $upload_success = false;
            }

            unset($archive);

            if (!$upload_success) {
                COM_errorLog("Plugin upload failed while extracting or moving files for '$dirName'.");
                plugin_restore_previous_files($dirName, $pi_did_exist);
                if (!$pi_did_exist && is_dir($plg_path)) {
                    Geeklog\FileSystem::remove($plg_path);
                }
                plugin_restore_upload_state($dirName, $pi_was_enabled, $callback);
                COM_redirect($_CONF['site_admin_url'] . '/plugins.php?msg=72');
                exit;
            }

            // Old functions.inc is already loaded in this request, but the
            // next request must load the newly uploaded PHP code.
            plugin_invalidate_uploaded_opcache($dirName);

            // cleanup when uploading a new version
            if ($pi_did_exist) {
                $plugin_dir = $_CONF['path'] . 'plugins/' . $dirName;
                if (file_exists($plugin_dir . '.previous')) {
                    Geeklog\FileSystem::remove($plugin_dir . '.previous');
                }

                $public_dir = $_CONF['path_html'] . $dirName;
                if (file_exists($public_dir . '.previous')) {
                    Geeklog\FileSystem::remove($public_dir . '.previous');
                }

                $admin_dir = $_CONF['path_admin'] . 'plugins/' . $dirName;
                if (file_exists($admin_dir . '.previous')) {
                    Geeklog\FileSystem::remove($admin_dir . '.previous');
                }

                if ($pi_was_enabled) {
                    // Enable the plugin again
                    if (is_callable($callback)) {
                        changePluginStatus($dirName);
                    } else {
                        DB_change($_TABLES['plugins'], 'pi_enabled', 1, 'pi_name', $dirName);
                    }
                }
            }

            $msg_with_plugin_name = false;
            if ($pi_did_exist) {
                if ($pi_was_enabled) {
                    // Always check the new code in a fresh PHP request.
                    // PLG_chkVersion() here could call the OLD functions.inc.
                    // Authorize this continuation after the validated upload.
                    $upgradeToken = bin2hex(random_bytes(32));

                    \Geeklog\Session::setVar('plugin_pending_upgrade', array(
                        'plugin' => $dirName,
                        'token' => $upgradeToken,
                        'uid' => \Geeklog\Session::getUid(),
                        'expires' => time() + 300,
                    ));

                    $url = $_CONF['site_admin_url'] . '/plugins.php'
                        . '?mode=continue_upgrade'
                        . '&amp;plugin=' . urlencode($dirName)
                        . '&amp;upgrade_token=' . urlencode($upgradeToken);
                    COM_redirect($url);
                    exit;
                }
                $msg = 98; // successfully uploaded
            } elseif (file_exists($plg_path . 'autoinstall.php')) {
                // if the plugin has an autoinstall.php, install it now
                if (plugin_autoinstall($pi_name)) {
                    PLG_pluginStateChange($pi_name, 'installed');
                    $msg = 44; // successfully installed
                } else {
                    $msg = 72; // an error occurred while installing the plugin
                }
            } else {
                $msg = 98; // successfully uploaded
            }

            $url = $_CONF['site_admin_url'] . '/plugins.php?msg=' . $msg;
            if ($msg_with_plugin_name) {
                $url .= '&amp;plugin=' . $dirName;
            }
            COM_redirect($url);
        }
    }

    return $retval;
}

/**
 * Continue a plugin upgrade that started in plugin_upload()
 *
 * @param    string $plugin       plugin name
 * @param    string $pi_version   current plugin version
 * @param    string $code_version plugin version to be upgraded to
 * @return   string                  HTML refresh
 * @see      function plugin_upload
 */
function continue_upgrade($plugin)
{
    global $_CONF, $_TABLES;

    // Only a previously authorized upload may initiate an upgrade.
    $pending = \Geeklog\Session::getVar('plugin_pending_upgrade', array());
    $token = Geeklog\Input::fGet('upgrade_token', '');

    if (!SEC_hasRights('plugin.install,plugin.upload') ||
        !preg_match('/^[a-zA-Z0-9_-]+$/D', $plugin) ||
        !is_array($pending) ||
        !isset($pending['plugin'], $pending['token'],
            $pending['uid'], $pending['expires']) ||
        $pending['plugin'] !== $plugin ||
        $pending['uid'] !== \Geeklog\Session::getUid() ||
        $pending['expires'] <= time() ||
        !is_string($token) ||
        !hash_equals($pending['token'], $token)
    ) {
        COM_redirect($_CONF['site_admin_url'] . '/plugins.php?msg=72');
        exit;
    }

    // Consume the authorization before executing any upgrade operation.
    \Geeklog\Session::unsetVar('plugin_pending_upgrade');

    $result = DB_query("SELECT pi_version, pi_enabled FROM {$_TABLES['plugins']} " .
        "WHERE pi_name = '" . DB_escapeString($plugin) . "'");
    if (!$result || DB_numRows($result) !== 1) {
        COM_redirect($_CONF['site_admin_url'] . '/plugins.php?msg=72');
        exit;
    }

    $row = DB_fetchArray($result);
    if ($row['pi_enabled'] != 1 || empty($row['pi_version'])) {
        COM_redirect($_CONF['site_admin_url'] . '/plugins.php?msg=72');
        exit;
    }

    // lib-common.php loaded the new plugin functions for this request.
    $code_version = PLG_chkVersion($plugin);
    if (empty($code_version)) {
        COM_errorLog("Plugin upload: cannot determine code version for '$plugin'.");
        $msg = 72;
    } elseif ($row['pi_version'] == $code_version) {
        $msg = 98; // Upload succeeded; no database upgrade needed.
    } else {
        $upgrade_result = PLG_upgrade($plugin);
        if ($upgrade_result === true) {
            PLG_pluginStateChange($plugin, 'upgraded');
            $msg = 60;
        } elseif (is_int($upgrade_result) && $upgrade_result > 0) {
            $msg = $upgrade_result;
        } else {
            COM_errorLog("Plugin upgrade failed for '$plugin'.");
            $msg = 95;
        }
    }

    COM_redirect($_CONF['site_admin_url'] . '/plugins.php?msg=' . $msg);
    exit;
}

/**
 * Show main plugin screen: installed and uninstalled plugins, upload form
 *
 * @param    string $message (optional) message to display
 * @param    string $token   an optional csrf token
 * @return   string              HTML for the plugin screen
 */
function plugin_main($message = '', $token = '')
{
    global $LANG32;

    $retval = '';

    if (!empty($message)) {
        $retval .= COM_showMessageText($message);
    } else {
        // The confirmation survives the canonical redirect only once.
        $flashMessage = \Geeklog\Session::getVar('plugins_confirmation_message', 0);
        if ($flashMessage == 60 || $flashMessage == 98) {
            \Geeklog\Session::unsetVar('plugins_confirmation_message');
            $retval .= COM_showMessage((int) $flashMessage);
        } else {
            $retval .= COM_showMessageFromParameter();
        }
    }

    if (empty($token)) {
        $token = SEC_createToken();
    }

    $retval .= listplugins($token);
    if (SEC_hasRights('plugin.install')) {
        $retval .= show_newplugins($token);
    }

    // Show the upload form or an error message
    $retval .= plugin_show_uploadform($token);

    $retval = COM_createHTMLDocument($retval, array('pagetitle' => $LANG32[5]));

    return $retval;
}

/**
 * Prepare and perform plugin auto install
 *
 * @param    string $plugin Plugin name (internal name, i.e. directory name)
 * @return   boolean             true on success, false otherwise
 */
function plugin_autoinstall($plugin)
{
    global $_CONF, $LANG32;

    $plugin = COM_applyFilter($plugin);
    $plugin = COM_sanitizeFilename($plugin);
    $autoinstall = $_CONF['path'] . 'plugins/' . $plugin . '/autoinstall.php';

    if (empty($plugin) || !file_exists($autoinstall)) {
        COM_errorLog('autoinstall.php not found', 1);

        return false;
    }

    require_once $autoinstall;

    $check_compatible = 'plugin_compatible_with_this_version_' . $plugin;
    if (function_exists($check_compatible)) {
        if (!$check_compatible($plugin)) {
            COM_errorLog($LANG32[9]);

            return false;
        }
    }

    $auto_install = 'plugin_autoinstall_' . $plugin;
    if (!function_exists($auto_install)) {
        COM_errorLog("Function '$auto_install' not found", 1);

        return false;
    }

    $inst_parms = $auto_install($plugin);
    if (($inst_parms === false) || empty($inst_parms)) {
        COM_errorLog('No install parameters', 1);

        return false;
    }

    return plugin_do_autoinstall($plugin, $inst_parms);
}

/**
 * Do the actual plugin auto install
 *
 * @param    string  $plugin     Plugin name
 * @param    array   $inst_parms Installation parameters for the plugin
 * @param    boolean $verbose    true: enable verbose logging
 * @return   boolean             true on success, false otherwise
 */
function plugin_do_autoinstall($plugin, $inst_parms, $verbose = true)
{
    global $_CONF, $_TABLES, $_USER, $_DB_dbms, $_DB_table_prefix;

    $base_path = $_CONF['path'] . 'plugins/' . $plugin . '/';

    if ($verbose) {
        COM_errorLog("Attempting to install the '$plugin' plugin", 1);
    }

    // sanity checks in $inst_parms
    if (isset($inst_parms['info'])) {
        $pi_name = $inst_parms['info']['pi_name'];
        $pi_version = $inst_parms['info']['pi_version'];
        $pi_gl_version = $inst_parms['info']['pi_gl_version'];
        $pi_homepage = $inst_parms['info']['pi_homepage'];
    }
    if (empty($pi_name) || ($pi_name != $plugin) || empty($pi_version) ||
        empty($pi_gl_version) || empty($pi_homepage)
    ) {
        COM_errorLog('Incomplete plugin info', 1);

        return false;
    }

    // add plugin tables, if any
    if (!empty($inst_parms['tables'])) {
        $tables = $inst_parms['tables'];
        foreach ($tables as $table) {
            $_TABLES[$table] = $_DB_table_prefix . $table;
        }
    }

    // Create the plugin's group(s), if any
    $groups = array();
    $admin_group_id = 0;
    if (!empty($inst_parms['groups'])) {
        $groups = $inst_parms['groups'];
        foreach ($groups as $name => $desc) {
            if ($verbose) {
                COM_errorLog("Attempting to create '$name' group", 1);
            }

            $grp_name = DB_escapeString($name);
            $grp_desc = DB_escapeString($desc);
            $sql = array();

            $sql['pgsql'] = "INSERT INTO {$_TABLES['groups']} (grp_id,grp_name, grp_descr) VALUES ((SELECT NEXTVAL('{$_TABLES['groups']}_grp_id_seq')),'$grp_name', '$grp_desc')";
            $sql['mysql'] = "INSERT INTO {$_TABLES['groups']} (grp_name, grp_descr) VALUES ('$grp_name', '$grp_desc')";

            DB_query($sql, 1);
            if (DB_error()) {
                COM_errorLog('Error creating plugin group', 1);
                PLG_uninstall($plugin);

                return false;
            }

            // keep the new group's ID for use in the mappings section (below)
            $groups[$name] = DB_insertId();

            // assume that the first group is the plugin's Admin group
            if ($admin_group_id == 0) {
                $admin_group_id = $groups[$name];
            }
        }
    }

    // Create the plugin's table(s)
    $_SQL = array();
    $DEFVALUES = array();
    if (file_exists($base_path . 'sql/' . $_DB_dbms . '_install.php')) {
        require_once $base_path . 'sql/' . $_DB_dbms . '_install.php';
    }

    if (count($_SQL) > 0) {
        $use_innodb = false;
        if (($_DB_dbms == 'mysql') &&
            (DB_getItem($_TABLES['vars'], 'value', "name = 'database_engine'")
                == 'InnoDB')
        ) {
            $use_innodb = true;
        }

        foreach ($_SQL as $sql) {
            $sql = str_replace('#group#', $admin_group_id, $sql);
            DB_query($sql);
            if (DB_error()) {
                COM_errorLog('Error creating plugin table', 1);
                PLG_uninstall($plugin);

                return false;
            }
        }
    }

    // Add the plugin's features
    if ($verbose) {
        COM_errorLog("Attempting to add '$plugin' features", 1);
    }

    $features = array();
    $mappings = array();
    if (!empty($inst_parms['features'])) {
        $features = $inst_parms['features'];
        if (!empty($inst_parms['mappings'])) {
            $mappings = $inst_parms['mappings'];
        }

        foreach ($features as $feature => $desc) {
            $ft_name = DB_escapeString($feature);
            $ft_desc = DB_escapeString($desc);
            $sql = array();

            $sql['pgsql'] = "INSERT INTO {$_TABLES['features']} (ft_id,ft_name, ft_descr)
                     VALUES ((SELECT nextval('{$_TABLES['features']}_ft_id_seq')),'$ft_name', '$ft_desc')";

            $sql['mysql'] = "INSERT INTO {$_TABLES['features']} (ft_name, ft_descr)
                    VALUES ('$ft_name', '$ft_desc')";

            DB_query($sql, 1);
            if (DB_error()) {
                COM_errorLog('Error adding plugin feature', 1);
                PLG_uninstall($plugin);

                return false;
            }

            $feat_id = DB_insertId();

            if (isset($mappings[$feature])) {
                foreach ($mappings[$feature] as $group) {
                    if ($verbose) {
                        COM_errorLog("Adding '$feature' feature to the '$group' group", 1);
                    }

                    DB_query("INSERT INTO {$_TABLES['access']} (acc_ft_id, acc_grp_id) VALUES ($feat_id, {$groups[$group]})");
                    if (DB_error()) {
                        COM_errorLog('Error mapping plugin feature', 1);
                        PLG_uninstall($plugin);

                        return false;
                    }
                }
            }
        }
    }

    // Add plugin's Admin group to the Root user group
    // (assumes that the Root group's ID is always 1)
    if (count($groups) > 0) {
        if ($verbose) {
            COM_errorLog("Attempting to give all users in the Root group access to the '$plugin' Admin group", 1);
        }

        foreach ($groups as $key => $value) {
            DB_query("INSERT INTO {$_TABLES['group_assignments']} VALUES "
                . "($value, NULL, 1)");
            if (DB_error()) {
                COM_errorLog('Error adding plugin admin group to Root group', 1);
                PLG_uninstall($plugin);

                return false;
            }
        }
    }

    // Pre-populate tables or run any other SQL queries
    if (count($DEFVALUES) > 0) {
        if ($verbose) {
            COM_errorLog('Inserting default data', 1);
        }
        foreach ($DEFVALUES as $sql) {
            $sql = str_replace('#group#', $admin_group_id, $sql);
            DB_query($sql, 1);
            if (DB_error()) {
                COM_errorLog('Error adding plugin default data', 1);
                PLG_uninstall($plugin);

                return false;
            }
        }
    }

    // Load the online configuration records
    $load_config = 'plugin_load_configuration_' . $plugin;
    if (function_exists($load_config)) {
        if (!$load_config($plugin)) {
            COM_errorLog('Error loading plugin configuration', 1);
            PLG_uninstall($plugin);

            return false;
        }

        require_once $_CONF['path'] . 'system/classes/config.class.php';
        $config = config::get_instance();
        $config->initConfig(); // force re-reading, including new plugin conf
    }

    // Finally, register the plugin with Geeklog
    if ($verbose) {
        COM_errorLog("Registering '$plugin' plugin", 1);
    }

    // silently delete an existing entry
    DB_delete($_TABLES['plugins'], 'pi_name', $plugin);

    DB_query("INSERT INTO {$_TABLES['plugins']} (pi_name, pi_version, pi_gl_version, pi_homepage, pi_enabled) VALUES "
        . "('$plugin', '$pi_version', '$pi_gl_version', '$pi_homepage', 1)");

    if (DB_error()) {
        COM_errorLog('Failed to register plugin', 1);
        PLG_uninstall($plugin);

        return false;
    }

    // give the plugin a chance to perform any post-install operations
    $post_install = 'plugin_postinstall_' . $plugin;
    if (function_exists($post_install)) {
        if (!$post_install($plugin)) {
            COM_errorLog('Plugin postinstall failed', 1);
            PLG_uninstall($plugin);

            return false;
        }
    }

    if ($verbose) {
        COM_errorLog("Successfully installed the '$plugin' plugin!", 1);
    }

    // load plugin here already, for any plugins wanting to act on
    // PLG_pluginStateChange($plugin, 'installed') when we return from here
    require_once $_CONF['path'] . 'plugins/' . $plugin . '/functions.inc';

    return true;
}

/**
 * See if we can figure out the plugin's real name
 *
 * @param    string $plugin internal name / directory name
 * @return   string              real or beautified name
 */
function plugin_get_pluginname($plugin)
{
    global $_CONF;

    $retval = '';

    $plugins_dir = $_CONF['path'] . 'plugins/';
    $autoinstall = $plugins_dir . $plugin . '/autoinstall.php';

    // for new plugins, get the name from the autoinstall.php
    if (file_exists($autoinstall)) {
        require_once $autoinstall;

        $fn = 'plugin_autoinstall_' . $plugin;
        if (function_exists($fn)) {
            $info = $fn($plugin);
            if (is_array($info) && isset($info['info']) &&
                isset($info['info']['pi_display_name'])
            ) {
                $retval = $info['info']['pi_display_name'];
            }
        }
    }

    if (empty($retval)) {
        // give up and fake it
        $retval = ucwords(str_replace('_', ' ', $plugin));
    }

    return $retval;
}

// MAIN
$display = '';
$mode = Geeklog\Input::postOrGet('mode', '');

// Display upload and upgrade confirmations from a clean URL so newly
// generated CSRF tokens are tied to the canonical administration page.
if ($_SERVER['REQUEST_METHOD'] === 'GET' && $mode === '') {
    $confirmation = (int) Geeklog\Input::fGet('msg', 0);
    if (($confirmation === 60 || $confirmation === 98)
        && SEC_hasRights('plugin.install')) {
        \Geeklog\Session::setVar('plugins_confirmation_message', $confirmation);
        COM_redirect($_CONF['site_admin_url'] . '/plugins.php');
    }
}

if ($mode === 'delete') { // Uninstall Plugin
    $pi_name = Geeklog\Input::fGet('pi_name');
    if ((!empty($pi_name)) && SEC_hasRights('plugin.install')) {
        if ((Geeklog\Input::get('confirmed') == 1) && SEC_checkToken()) {
            $msg = do_uninstall($pi_name);
            if ($msg === false) {
                COM_redirect($_CONF['site_admin_url'] . '/plugins.php');
            } else {
                COM_redirect($_CONF['site_admin_url'] . '/plugins.php?msg=' . $msg);
            }
        } else {
            COM_redirect($_CONF['site_admin_url'] . '/plugins.php');
        }
    } else {
        COM_redirect($_CONF['site_admin_url'] . '/plugins.php');
    }
} elseif ($mode === 'remove') { // Delete Plugin Files (only after uninstall)
    $pi_name = Geeklog\Input::fGet('pi_name');
    if ((!empty($pi_name)) && SEC_hasRights('plugin.install') && SEC_hasRights('plugin.upload')) {
        if ((Geeklog\Input::get('confirmed') == 1) && SEC_checkToken()) {
            $msg = do_deletefiles($pi_name);
            if ($msg === false) {
                COM_redirect($_CONF['site_admin_url'] . '/plugins.php');
            } else {
                COM_redirect($_CONF['site_admin_url'] . '/plugins.php?msg=' . $msg);
            }
        } else {
            COM_redirect($_CONF['site_admin_url'] . '/plugins.php');
        }
    } else {
        COM_redirect($_CONF['site_admin_url'] . '/plugins.php');
    }
} elseif (($mode === 'updatethisplugin') && SEC_checkToken()) { // update
    $pi_name = Geeklog\Input::fGet('pi_name');
    $display .= do_update($pi_name);

} elseif ($mode === 'info_installed') {
    $display .= plugin_info_installed(Geeklog\Input::fGet('pi_name'));
    $display = COM_createHTMLDocument($display, array('pagetitle' => $LANG32[13]));

} elseif ($mode === 'info_uninstalled') {
    $display .= plugin_info_uninstalled(Geeklog\Input::fGet('pi_name'));
    $display = COM_createHTMLDocument($display, array('pagetitle' => $LANG32[13]));

} elseif ($mode === 'toggle') {
    SEC_checkToken();
    $pi_name = Geeklog\Input::fGet('pi_name', '');
    changePluginStatus($pi_name);

    $sorting = '';
    if (!empty($_GET['order']) && !empty($_GET['direction'])) { // Remember how the list was sorted
        $ord = (int) Geeklog\Input::fGet('order', 0);
        $dir = Geeklog\Input::fGet('direction', '');
        $old = Geeklog\Input::fGet('prevorder', '');

        if (in_array($ord, [1, 2, 3, 5]) &&
                in_array($dir, ['ASC', 'DESC']) &&
                in_array($old, ['pi_load', 'pi_name', 'pi_version', 'pi_enabled'])) {
            $sorting = "?order=$ord&amp;direction=$dir&amp;prevorder=$old";
        }
    }
    COM_redirect($_CONF['site_admin_url'] . '/plugins.php' . $sorting);
} elseif (($mode === 'change_load_order') && SEC_checkToken()) {
    change_load_order(Geeklog\Input::fGet('pi_name'), Geeklog\Input::fGet('where'));
    COM_redirect($_CONF['site_admin_url'] . '/plugins.php');
} elseif (($mode === 'autoinstall') && SEC_checkToken()) {
    if (SEC_hasRights('plugin.install')) {
        $plugin = Geeklog\Input::fGet('plugin', '');
        if (plugin_autoinstall($plugin)) {
            PLG_pluginStateChange($plugin, 'installed');
            COM_redirect($_CONF['site_admin_url'] . '/plugins.php?msg=44');
        } else {
            COM_redirect($_CONF['site_admin_url'] . '/plugins.php?msg=72');
        }
    } else {
        COM_redirect($_CONF['site_admin_url'] . '/plugins.php');
    }
} elseif ($mode === 'continue_upgrade') {
    $display .= continue_upgrade(
        COM_sanitizeFilename(Geeklog\Input::Get('plugin'))
    );
} elseif (isset($_FILES['plugin']) && SEC_checkToken() && SEC_hasRights('plugin.install,plugin.upload')) {
    $display .= plugin_upload();
} else { // 'cancel' or no mode at all
    $display .= plugin_main();
}

COM_output($display);

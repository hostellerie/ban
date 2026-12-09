<?php
/**
 * Ban 2.1 development — lib/BanLanguage.php
 * Plugin-owned translations and contextual substitution.
 * SPDX-License-Identifier: GPL-2.0-or-later
 */

/**
 * Load the local English fallback and supported translation.
 * @param string $locale Language file name (without extension)
 * @return void
 */
function BAN_loadLanguage($locale)
{
    global $LANG_BAN00, $PLG_ban_MESSAGE1, $PLG_ban_MESSAGE2, $PLG_ban_MESSAGE3,
        $PLG_ban_MESSAGE4, $PLG_ban_MESSAGE5;

    include __DIR__ . '/../language/english.php';
    $fallback = $LANG_BAN00;
    BAN_loadConfigLanguage();
    if (is_string($locale) && in_array($locale, array('japanese_utf-8', 'persian_utf-8'), true)) {
        include __DIR__ . '/../language/' . $locale . '.php';
        $LANG_BAN00 += $fallback;
    }
}

/**
 * Substitute named message parameters at the point of use.
 * @param string $key Plugin translation key
 * @param array $values Named parameters (pre-escaped for HTML when needed)
 * @return string
 */
function BAN_message($key, $values = array())
{
    global $LANG_BAN00;
    $map = array();
    foreach ($values as $name => $value) {
        $map['{' . $name . '}'] = (string) $value;
    }
    return isset($LANG_BAN00[$key]) ? strtr($LANG_BAN00[$key], $map) : '';
}

/**
 * Register plugin-owned labels for Geeklog Configuration.
 * @return void
 */
function BAN_loadConfigLanguage()
{
    global $LANG_configsections, $LANG_confignames, $LANG_configsubgroups, $LANG_tab, $LANG_fs, $LANG_configselects;
    $LANG_configsections['ban'] = array('label'=>'Ban', 'title'=>'Ban Configuration');
    $LANG_configsubgroups['ban'] = array('sg_main'=>'Ban settings');
    $LANG_tab['ban'] = array('tab_main'=>'Protection','tab_ttl'=>'Durations','tab_logging'=>'Logging','tab_sfs'=>'Stop Forum Spam','tab_behavior'=>'Behavior');
    $LANG_fs['ban'] = array('fs_main'=>'Protection','fs_ttl'=>'Durations','fs_logging'=>'Logging','fs_sfs'=>'Stop Forum Spam','fs_behavior'=>'Local observation and inactive legacy settings');
    $LANG_confignames['ban'] = array(
        'logging' => 'Enable logging',
        'logging_db' => 'Log local rule denials',
        'logging_sfs' => 'Log SFS denials',
        'logging_auto' => 'Log behavioral sanctions',
        'logging_error' => 'Log Core event sanctions',
        'email' => 'Enable notifications',
        'email_auto' => 'Notify on behavioral sanctions',
        'email_error' => 'Notify on Core event sanctions',
        'whois_url' => 'WHOIS link template (%s)',
        'ban_ttl_check' => 'Cleanup interval (minutes; 0 disables cleanup)',
        'ttl_short' => 'Short sanction (minutes)',
        'ttl_medium' => 'Medium sanction (minutes)',
        'ttl_long' => 'Long sanction (minutes)',
        'default_status' => 'Default manual rule status',
        'stopforumspam' => 'Enable local SFS list',
        'stopforumspam_file_date' => 'SFS update age (days)',
        'stopforumspam_auto_download' => 'Automatic SFS update (reserved until scheduler is ready)',
        'stopforumspam_retry_download' => 'Minimum SFS retry interval (seconds)',
        'plugins_ban_ip_status' => 'Plugin-requested sanction duration',
        'max_invalid_logins' => 'Enable invalid-login sanctions',
        'max_invalid_logins_status' => 'Invalid-login sanction duration',
        'error_limit' => 'Enable Core event sanctions',
        'error_limit_status' => 'Core event sanction duration',
        'behavior_enabled' => 'Use experimental local observation instead of immediate Core event sanctions',
        'behavior_enforce' => 'Allow temporary sanctions after observed threshold (explicit opt-in)',
        'ban_auto' => 'Former GUS behavioral checks (inactive)',
        'gus_user_agent' => 'Enable GUS user-agent check',
        'gus_user_agent_num' => 'GUS user agent threshold',
        'gus_user_agent_time' => 'GUS user agent window (seconds)',
        'gus_user_agent_status' => 'GUS user agent sanction duration',
        'gus_hits' => 'Enable GUS hit check',
        'gus_hits_num' => 'GUS hits threshold',
        'gus_hits_time' => 'GUS hits window (seconds)',
        'gus_hits_status' => 'GUS hits sanction duration',
        'gus_referrer' => 'Enable GUS referrer check',
        'gus_referrer_match' => 'Legacy referrer patterns',
        'gus_referrer_min' => 'Minimum referrer pattern length',
        'gus_referrer_num' => 'GUS referrer threshold',
        'gus_referrer_time' => 'GUS referrer window (seconds)',
        'gus_referrer_status' => 'GUS referrer sanction duration',
        'gus_url' => 'Enable GUS URL check',
        'gus_urls_exact' => 'Legacy exact URL patterns',
        'gus_urls_like' => 'Legacy URL prefix patterns',
        'gus_url_num' => 'GUS url threshold',
        'gus_url_time' => 'GUS url window (seconds)',
        'gus_url_status' => 'GUS url sanction duration',
    );
    $LANG_configselects['ban'] = array(
        0=>array('Enabled'=>true,'Disabled'=>false),
        1=>array('Allow'=>0,'Permanent'=>1,'Short'=>2,'Medium'=>3,'Long'=>4),
        2=>array('Short'=>2,'Medium'=>3,'Long'=>4)
    );
}

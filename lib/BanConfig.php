<?php
/**
 * Ban 2.1 — native configuration schema.
 * Copyright (C) Geeklog Ban contributors.
 * SPDX-License-Identifier: GPL-2.0-or-later
 */

/**
 * Return definitions shared by installation, migration and runtime.
 * @return array
 */
function BAN_configSchema()
{
    return array(
        'logging' => array(true, 'select', 0, 2),
        'logging_db' => array(false, 'select', 0, 2),
        'logging_sfs' => array(false, 'select', 0, 2),
        'logging_auto' => array(true, 'select', 0, 2),
        'logging_error' => array(true, 'select', 0, 2),
        'email' => array(true, 'select', 0, 2),
        'email_auto' => array(true, 'select', 0, 2),
        'email_error' => array(true, 'select', 0, 2),
        'whois_url' => array('https://whois.domaintools.com/%s', 'text', NULL, 2),
        'ban_ttl_check' => array(1440, 'text', NULL, 1),
        'ttl_short' => array(1440, 'text', NULL, 1),
        'ttl_medium' => array(10080, 'text', NULL, 1),
        'ttl_long' => array(43829, 'text', NULL, 1),
        'default_status' => array(1, 'select', 1, 0),
        'stopforumspam' => array(true, 'select', 0, 3),
        'stopforumspam_file_date' => array(7, 'text', NULL, 3),
        'stopforumspam_auto_download' => array(false, 'select', 0, 3),
        'stopforumspam_retry_download' => array(28800, 'text', NULL, 3),
        'plugins_ban_ip_status' => array(4, 'select', 2, 0),
        'max_invalid_logins' => array(true, 'select', 0, 0),
        'max_invalid_logins_status' => array(3, 'select', 2, 0),
        'error_limit' => array(true, 'select', 0, 0),
        'error_limit_status' => array(2, 'select', 2, 0),
        'behavior_enabled' => array(false, 'select', 0, 4),
        'behavior_enforce' => array(false, 'select', 0, 4),
        'ban_auto' => array(true, 'select', 0, 4),
        'gus_user_agent' => array(true, 'select', 0, 4),
        'gus_user_agent_num' => array(10, 'text', NULL, 4),
        'gus_user_agent_time' => array(10800, 'text', NULL, 4),
        'gus_user_agent_status' => array(4, 'select', 2, 4),
        'gus_hits' => array(true, 'select', 0, 4),
        'gus_hits_num' => array(500, 'text', NULL, 4),
        'gus_hits_time' => array(3600, 'text', NULL, 4),
        'gus_hits_status' => array(3, 'select', 2, 4),
        'gus_referrer' => array(false, 'select', 0, 4),
        'gus_referrer_match' => array(array(""), '@text', NULL, 4),
        'gus_referrer_min' => array(20, 'text', NULL, 4),
        'gus_referrer_num' => array(5, 'text', NULL, 4),
        'gus_referrer_time' => array(3600, 'text', NULL, 4),
        'gus_referrer_status' => array(3, 'select', 2, 4),
        'gus_url' => array(true, 'select', 0, 4),
        'gus_urls_exact' => array(array("search.php?query=search&type=all&keytype=-1%27&mode=search"), '@text', NULL, 4),
        'gus_urls_like' => array(array(""), '@text', NULL, 4),
        'gus_url_num' => array(8, 'text', NULL, 4),
        'gus_url_time' => array(3600, 'text', NULL, 4),
        'gus_url_status' => array(4, 'select', 2, 4),
    );
}

/**
 * Merge defaults with legacy values and existing native values.
 * Native values take precedence; the legacy spelling remains available to old code.
 * @param array $legacy Legacy values
 * @param array $native Native values
 * @return array
 */
function BAN_mergeConfig($legacy, $native)
{
    $result = array();
    foreach (BAN_configSchema() as $key => $definition) {
        $legacyKey = $key === 'ttl_medium' ? 'ttl_meduium' : $key;
        $value = array_key_exists($key, $native) ? $native[$key] :
            (array_key_exists($key, $legacy) ? $legacy[$key] :
            (array_key_exists($legacyKey, $legacy) ? $legacy[$legacyKey] : $definition[0]));
        $default = $definition[0];
        if (is_bool($default)) {
            $value = in_array($value, array(true, 1, '1'), true) ? true :
                (in_array($value, array(false, 0, '0'), true) ? false : $default);
        } elseif (is_int($default)) {
            $minimum = $key === 'default_status' || $key === 'ban_ttl_check' || strpos($key, 'ttl_') === 0 ? 0 : 1;
            $maximum = 52560000;
            if ($definition[2] === 1) {
                $maximum = 4;
            } elseif ($definition[2] === 2) {
                $minimum = 2;
                $maximum = 4;
            }
            $value = is_numeric($value) && (float) $value === (float) (int) $value &&
                (int) $value >= $minimum && (int) $value <= $maximum ? (int) $value : $default;
        } elseif (is_array($default)) {
            $value = is_array($value) && count(array_filter($value, 'is_string')) === count($value) ? $value : $default;
        } elseif (!is_string($value)) {
            $value = $default;
        }
        $result[$key] = $value;
    }
    $result['ttl_meduium'] = $result['ttl_medium'];
    return $result;
}


/**
 * Read an explicit, bounded, non-executable migration snapshot.
 * The snapshot must contain all previous supported settings; new settings
 * are initialized separately. Invalid or unsupported values require review.
 * @param string $file Site-private JSON snapshot
 * @return array|false
 */
function BAN_readLegacySettings($file)
{
    if (!is_file($file) || is_link($file) || !is_readable($file)) return false;
    $raw = @file_get_contents($file, false, null, 0, 262145);
    if ($raw === false || strlen($raw) > 262144) return false;
    $snapshot = json_decode($raw, true, 32);
    if (json_last_error() !== JSON_ERROR_NONE || !is_array($snapshot) ||
        !isset($snapshot['schema'], $snapshot['source_version'], $snapshot['settings']) ||
        $snapshot['schema'] !== 1 || $snapshot['source_version'] !== '2.0.5' ||
        !is_array($snapshot['settings'])) return false;
    $settings = $snapshot['settings'];
    $merged = BAN_mergeConfig($settings,array());
    foreach (BAN_configSchema() as $key=>$def) {
        if (in_array($key,array('behavior_enabled','behavior_enforce'),true)) continue;
        $source = $key === 'ttl_medium' && !array_key_exists($key,$settings) ? 'ttl_meduium' : $key;
        if (!array_key_exists($source,$settings)) return false;
        $value = $settings[$source];
        // Accept only lossless representations of the supported types.
        if (is_bool($def[0])) {
            if (!in_array($value,array(true,false,0,1,'0','1'),true) ||
                (bool)$value !== $merged[$key]) return false;
        } elseif (is_int($def[0])) {
            if ((!is_int($value) && !is_string($value)) ||
                !preg_match('/^[0-9]+$/D',(string)$value) ||
                (float)$value !== (float)$merged[$key]) return false;
        } elseif ($value !== $merged[$key]) return false;
    }
    if (isset($settings['ttl_medium'],$settings['ttl_meduium']) &&
        (string)$settings['ttl_medium'] !== (string)$settings['ttl_meduium']) return false;
    // New experimental behavior must never be activated by legacy input.
    unset($settings['behavior_enabled'],$settings['behavior_enforce']);
    return $settings;
}

/**
 * Name the private migration input for the active site.
 * @param string $directory Private data directory
 * @param string $siteUrl Current site URL
 * @param string $prefix Database table prefix
 * @return string
 */
function BAN_legacySnapshotPath($directory,$siteUrl,$prefix)
{
    return rtrim($directory,'/\\') . '/ban-legacy-' . hash('sha256',$siteUrl.'|'.$prefix) . '.json';
}

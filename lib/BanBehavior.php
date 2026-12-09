<?php
/**
 * Ban 2.1 bounded local security observations.
 * SPDX-License-Identifier: GPL-2.0-or-later
 */
require_once __DIR__ . '/BanRules.php';

/**
 * Recognize only classified Core security events.
 * @param string $type Core event type
 * @return bool
 */
function BAN_behaviorEvent($type)
{
    return in_array($type, array('error-spam', 'error-speedlimit', 'error-403'), true);
}

/**
 * Record one security event under a nonblocking site-local lock.
 * No raw IP, URL, user agent or query data is persisted.
 * @param string $directory Existing private site directory
 * @param string $scope Active site identity
 * @param string $ip Validated client address
 * @param string $type Classified event
 * @param int $now Unix timestamp
 * @param int $window Fixed window in seconds
 * @param int $threshold Observation threshold
 * @return array|false Count and threshold crossing, or unavailable
 */
function BAN_recordBehavior($directory, $scope, $ip, $type, $now, $window, $threshold)
{
    $packed = BAN_packIP($ip);
    if ($packed === false || !BAN_behaviorEvent($type) || $window < 60 || $window > 3600 ||
        $threshold < 2 || $threshold > 100 || !is_dir($directory) || !is_writable($directory)) {
        return false;
    }
    $file = rtrim($directory, '/\\') . '/ban-behavior-' . hash('sha256', $scope) . '.json';
    $lock = @fopen($file . '.lock', 'c');
    if ($lock === false) {
        return false;
    }
    @chmod($file . '.lock', 0600);
    if (!flock($lock, LOCK_EX | LOCK_NB)) {
        fclose($lock);
        return false;
    }
    $result = false;
    try {
        $bucket = (int) floor($now / $window);
        $state = array('bucket'=>$bucket, 'window'=>$window, 'entries'=>array());
        if (is_file($file)) {
            $raw = @file_get_contents($file, false, null, 0, 262145);
            if ($raw === false || strlen($raw) > 262144) {
                return false;
            }
            $previous = json_decode($raw, true);
            if (!is_array($previous) || !isset($previous['bucket'], $previous['window'], $previous['entries']) ||
                !is_array($previous['entries'])) {
                return false;
            }
            if ($previous['bucket'] === $bucket && $previous['window'] === $window) {
                $state = $previous;
            }
        }
        // Keyed digest; scope should include the site's private authentication secret.
        $key = hash_hmac('sha256', $packed . ':' . $type, $scope);
        if (!isset($state['entries'][$key]) && count($state['entries']) >= 2048) {
            return false;
        }
        $old = isset($state['entries'][$key]) ? (int) $state['entries'][$key] : 0;
        $count = min(100, $old + 1);
        $state['entries'][$key] = $count;
        $encoded = json_encode($state);
        if ($encoded === false || strlen($encoded) > 262144) {
            return false;
        }
        $temp = @tempnam($directory, 'ban-event-');
        if ($temp === false) {
            return false;
        }
        @chmod($temp, 0600);
        if (@file_put_contents($temp, $encoded) === strlen($encoded) && @rename($temp, $file)) {
            $result = array('count'=>$count, 'crossed'=>$old < $threshold && $count >= $threshold);
        }
        if (is_file($temp)) {
            @unlink($temp);
        }
    } finally {
        flock($lock, LOCK_UN);
        fclose($lock);
    }
    return $result;
}

/**
 * Remove expired observation data without deleting the stable lock inode.
 * @param string $directory Site-private directory
 * @param string $scope Site identity
 * @param int $now Unix timestamp
 * @return void
 */
function BAN_cleanupBehavior($directory, $scope, $now)
{
    $file = rtrim($directory, '/\\') . '/ban-behavior-' . hash('sha256', $scope) . '.json';
    if (!is_file($file)) {
        return;
    }
    $lock = @fopen($file . '.lock', 'c');
    if ($lock === false) {
        return;
    }
    if (flock($lock, LOCK_EX | LOCK_NB)) {
        clearstatcache(true, $file);
        $mtime = @filemtime($file);
        if ($mtime !== false && $mtime < $now - 3600) {
            @unlink($file);
        }
        flock($lock, LOCK_UN);
    }
    fclose($lock);
}

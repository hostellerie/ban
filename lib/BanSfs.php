<?php
/**
 * Stop Forum Spam local storage and validated updates.
 * SPDX-License-Identifier: GPL-2.0-or-later
 */
require_once __DIR__ . '/BanRules.php';

/**
 * Return the site-local list filename, without creating storage on reads.
 * @param string $directory Private data directory
 * @param string $scope Site-specific identity
 * @return string
 */
function BAN_sfsPath($directory, $scope)
{
    return rtrim($directory, '/\\') . '/ban-sfs-' . hash('sha256', $scope) . '.csv';
}

/**
 * Validate a comma/whitespace-separated IP list or match an IP within it.
 * @param resource $stream Open readable stream
 * @param string|null $ip Optional client address
 * @param callable|null $consume Optional validated packed-address consumer
 * @return bool True on valid nonempty list or matching address
 */
function BAN_sfsScan($stream, $ip = null, $consume = null)
{
    $target = $ip === null ? null : BAN_packIP($ip);
    if ($ip !== null && $target === false) {
        return false;
    }
    $token = '';
    $count = 0;
    $bytes = 0;
    while (!feof($stream)) {
        $chunk = fread($stream, 65536);
        if ($chunk === false || ($chunk === '' && !feof($stream))) {
            return false;
        }
        $bytes += strlen($chunk);
        if ($bytes > 67108864) {
            return false;
        }
        $parts = preg_split('/[,\r\n\t ]+/', $token . $chunk);
        $token = array_pop($parts);
        if (strlen($token) > 45) {
            return false;
        }
        foreach ($parts as $part) {
            if ($part === '') {
                continue;
            }
            $packed = BAN_packIP($part);
            if ($packed === false) {
                return false;
            }
            ++$count;
            if ($consume !== null && !$consume($packed)) return false;
            if ($target !== null && $packed === $target) {
                return true;
            }
        }
    }
    if ($token !== '') {
        $packed = BAN_packIP($token);
        if ($packed === false) {
            return false;
        }
        ++$count;
        if ($consume !== null && !$consume($packed)) return false;
        if ($target !== null && $packed === $target) {
            return true;
        }
    }
    return $target === null && $count > 0;
}

/**
 * Validate and atomically publish a candidate plain IP list.
 * @param string $candidate Temporary file on the same filesystem
 * @param string $destination Active site list
 * @return bool
 */
function BAN_sfsPublish($candidate, $destination)
{
    $stream = @fopen($candidate, 'rb');
    if ($stream === false) {
        return false;
    }
    $valid = BAN_sfsScan($stream);
    fclose($stream);
    return $valid && @chmod($candidate, 0600) && @rename($candidate, $destination);
}

/**
 * Download only the official archive, extract one named entry and publish.
 * The caller holds the site lock and enforces retry limits.
 * @param string $destination Active list
 * @return bool
 */
function BAN_sfsFetch($destination)
{
    if (!function_exists('curl_init') || !class_exists('ZipArchive')) {
        return false;
    }
    $dir = dirname($destination);
    $archive = @tempnam($dir, 'ban-sfs-zip-');
    $candidate = @tempnam($dir, 'ban-sfs-csv-');
    try {
        if ($archive === false || $candidate === false) {
            return false;
        }
        @chmod($archive, 0600);
        @chmod($candidate, 0600);
        $fp = @fopen($archive, 'wb');
        if ($fp === false) {
            return false;
        }
        $ch = curl_init('https://www.stopforumspam.com/downloads/bannedips.zip');
        if ($ch === false) {
            fclose($fp);
            return false;
        }
        $bytes = 0;
        curl_setopt_array($ch, array(
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 90,
            CURLOPT_WRITEFUNCTION => function ($ch, $data) use ($fp, &$bytes) {
                $bytes += strlen($data);
                return $bytes <= 33554432 ? fwrite($fp, $data) : 0;
            }
        ));
        $ok = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        fclose($fp);
        if ($ok === false || $code !== 200 || $bytes === 0) {
            return false;
        }
        $zip = new ZipArchive();
        if ($zip->open($archive) !== true) {
            return false;
        }
        try {
            $entry = $zip->statName('bannedips.csv');
            if ($entry === false || $entry['size'] <= 0 || $entry['size'] > 67108864) {
                return false;
            }
            $input = $zip->getStream('bannedips.csv');
            $output = @fopen($candidate, 'wb');
            if ($input === false || $output === false) {
                if (is_resource($input)) fclose($input);
                if (is_resource($output)) fclose($output);
                return false;
            }
            $copied = stream_copy_to_stream($input, $output, 67108865);
            fclose($input);
            fclose($output);
            if ($copied !== $entry['size']) {
                return false;
            }
        } finally {
            $zip->close();
        }
        return BAN_sfsBuildIndex($candidate, $destination . '.idx');
    } finally {
        if ($archive !== false && is_file($archive)) @unlink($archive);
        if ($candidate !== false && is_file($candidate)) @unlink($candidate);
    }
}


/**
 * Generate a sorted fixed-width binary index from a validated list.
 * Work happens during an explicit update, never on a public lookup.
 * @param string $source Plain list
 * @param string $destination Binary index filename
 * @return bool
 */
function BAN_sfsBuildIndex($source, $destination)
{
    $stream = @fopen($source, 'rb');
    if ($stream === false) return false;
    $records = array();
    // Bound PHP array memory. Leave the previous list intact on capacity failure.
    $limit = 500000;
    $valid = BAN_sfsScan($stream, null, function ($packed) use (&$records, $limit) {
        if (count($records) >= $limit) return false;
        $records[] = strlen($packed) === 4 ? "\x04" . $packed . str_repeat("\0", 12) : "\x06" . $packed;
        return true;
    });
    fclose($stream);
    if (!$valid) return false;
    sort($records, SORT_STRING);
    $temp = @tempnam(dirname($destination), 'ban-sfs-index-');
    if ($temp === false) return false;
    try {
        if (!@chmod($temp, 0600)) return false;
        $fp = @fopen($temp, 'wb');
        if ($fp === false) return false;
        $ok = true;
        $previous = null;
        foreach ($records as $record) {
            if ($record === $previous) continue;
            if (fwrite($fp, $record) !== 17) {
                $ok = false;
                break;
            }
            $previous = $record;
        }
        $ok = fclose($fp) && $ok;
        return $ok && @rename($temp, $destination);
    } finally {
        if (is_file($temp)) @unlink($temp);
    }
}

/**
 * Search a sorted fixed-width index with logarithmic reads.
 * @param string $path Binary index
 * @param string $ip Client address
 * @return bool|null Null indicates an unavailable index
 */
function BAN_sfsIndexedMatch($path, $ip)
{
    $packed = BAN_packIP($ip);
    if ($packed === false) return false;
    $target = strlen($packed) === 4 ? "\x04" . $packed . str_repeat("\0", 12) : "\x06" . $packed;
    $fp = @fopen($path, 'rb');
    if ($fp === false) return null;
    try {
        $stat = fstat($fp);
        if ($stat === false || $stat['size'] <= 0 || $stat['size'] % 17 !== 0 || $stat['size'] > 8500000) return null;
        $lo = 0;
        $hi = (int) ($stat['size'] / 17) - 1;
        while ($lo <= $hi) {
            $mid = $lo + (int) floor(($hi - $lo) / 2);
            if (fseek($fp, $mid * 17) !== 0) return null;
            $value = fread($fp, 17);
            if ($value === false || strlen($value) !== 17) return null;
            $cmp = strcmp($value, $target);
            if ($cmp === 0) return true;
            if ($cmp < 0) $lo = $mid + 1;
            else $hi = $mid - 1;
        }
        return false;
    } finally {
        fclose($fp);
    }
}

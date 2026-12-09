<?php
/**
 * Ban 2.1 development — lib/BanRules.php
 * Portable rule validation and matching, independent of Geeklog bootstrap.
 * Based on the Ban plugin by Tom Willett and Geeklog contributors.
 * SPDX-License-Identifier: GPL-2.0-or-later
 */

/**
 * Return a packed valid IPv4/IPv6 address, or false.
 * @param string $ip Address
 * @return string|false
 */
function BAN_packIP($ip)
{
    if (!is_string($ip) || filter_var($ip, FILTER_VALIDATE_IP) === false) {
        return false;
    }
    return inet_pton($ip);
}

/**
 * Parse a CIDR network, including legacy abbreviated IPv4 network bases.
 * @param string $cidr Network/prefix
 * @return array|false Packed network and prefix, or false
 */
function BAN_parseCIDR($cidr)
{
    if (!is_string($cidr)) {
        return false;
    }
    $parts = explode('/', $cidr);
    if (count($parts) !== 2 || !preg_match('/^[0-9]{1,3}$/D', $parts[1])) {
        return false;
    }
    $base = $parts[0];
    if (preg_match('/^[0-9]{1,3}(?:\.[0-9]{1,3}){0,2}$/D', $base)) {
        $octets = explode('.', $base);
        foreach ($octets as $octet) {
            if ((int) $octet > 255) {
                return false;
            }
        }
        $base = implode('.', array_pad(array_map('intval', $octets), 4, 0));
    }
    $network = BAN_packIP($base);
    $prefix = (int) $parts[1];
    if ($network === false || $prefix > strlen($network) * 8) {
        return false;
    }
    return array($network, $prefix);
}

/**
 * Match an IPv4 or IPv6 CIDR without integer-width dependencies.
 * @param string $iptocheck Client address
 * @param string $CIDR Network/prefix
 * @return bool
 */
function BAN_matchCIDR($iptocheck, $CIDR)
{
    $ip = BAN_packIP($iptocheck);
    $network = BAN_parseCIDR($CIDR);
    if ($ip === false || $network === false || strlen($ip) !== strlen($network[0])) {
        return false;
    }
    $bytes = (int) floor($network[1] / 8);
    $bits = $network[1] % 8;
    if (substr($ip, 0, $bytes) !== substr($network[0], 0, $bytes)) {
        return false;
    }
    if ($bits === 0) {
        return true;
    }
    $mask = (255 << (8 - $bits)) & 255;
    return (ord($ip[$bytes]) & $mask) === (ord($network[0][$bytes]) & $mask);
}

/**
 * Parse an inclusive, ordered address range of one address family.
 * @param string $range Start-end
 * @return array|false
 */
function BAN_parseRange($range)
{
    if (!is_string($range)) {
        return false;
    }
    $parts = explode('-', $range);
    if (count($parts) !== 2) {
        return false;
    }
    $from = BAN_packIP(trim($parts[0]));
    $to = BAN_packIP(trim($parts[1]));
    if ($from === false || $to === false || strlen($from) !== strlen($to) || strcmp($from, $to) > 0) {
        return false;
    }
    return array($from, $to);
}

/**
 * Match an inclusive IPv4 or IPv6 address range.
 * @param string $ip Client address
 * @param string $range Start-end
 * @return bool
 */
function BAN_matchRange($ip, $range)
{
    $packed = BAN_packIP($ip);
    $bounds = BAN_parseRange($range);
    return $packed !== false && $bounds !== false &&
        strlen($packed) === strlen($bounds[0]) &&
        strcmp($packed, $bounds[0]) >= 0 && strcmp($packed, $bounds[1]) <= 0;
}

/**
 * Match a bounded legacy case-insensitive regex rule.
 * @param string $pattern Stored pattern without delimiters
 * @param string $subject Request value
 * @return bool Invalid or exhausted patterns never match
 */
function BAN_matchRegex($pattern, $subject)
{
    if (!is_string($pattern) || !is_string($subject) || strlen($pattern) > 1024 || strlen($subject) > 8192) {
        return false;
    }
    return @preg_match('#(*LIMIT_MATCH=100000)(*LIMIT_RECURSION=10000)' . $pattern . '#i', $subject) === 1;
}

/**
 * Check a rule before saving. Existing invalid rules are not rewritten.
 * @param string $type Rule type
 * @param string $data Rule value
 * @param int $status Rule status
 * @return bool
 */
function BAN_validRule($type, $data, $status)
{
    $types = array('REMOTE_ADDR', 'REMOTE_ADDR_RANGE', 'REMOTE_ADDR_CIDR', 'REMOTE_ADDR_REGEX',
        'HTTP_REFERER', 'HTTP_REFERER_REGEX', 'HTTP_USER_AGENT', 'HTTP_USER_AGENT_REGEX',
        'SCRIPT_NAME', 'SCRIPT_NAME_REGEX');
    if (!is_string($type) || !in_array($type, $types, true) ||
        !is_int($status) || $status < 0 || $status > 4 ||
        !is_string($data) || $data === '' || preg_match('/[\x00-\x1f\x7f]/', $data)) {
        return false;
    }
    // Limit UTF-8 character count to the existing database column size.
    if (preg_match_all('/./us', $data, $matches) === false || count($matches[0]) > 255) {
        return false;
    }
    if ($type === 'REMOTE_ADDR') {
        return BAN_packIP($data) !== false;
    }
    if ($type === 'REMOTE_ADDR_RANGE') {
        return BAN_parseRange($data) !== false;
    }
    if ($type === 'REMOTE_ADDR_CIDR') {
        return BAN_parseCIDR($data) !== false;
    }
    if (substr($type, -6) === '_REGEX') {
        return @preg_match('#(*LIMIT_MATCH=100000)(*LIMIT_RECURSION=10000)' . $data . '#i', '') !== false;
    }
    return true;
}

/**
 * Read a request server value without assuming presence or string type.
 * @param string $key Server variable name
 * @return string
 */
function BAN_serverValue($key)
{
    return isset($_SERVER[$key]) && is_string($_SERVER[$key]) ? $_SERVER[$key] : '';
}

/**
 * Escape text for HTML text or attribute context.
 * @param string $value Text
 * @return string
 */
function BAN_html($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}


/**
 * Parse a submitted rule status without coercing malformed values.
 * @param mixed $value Submitted value
 * @return int Invalid input returns -1
 */
function BAN_adminStatus($value)
{
    return (is_int($value) || is_string($value)) && in_array((string)$value,array('0','1','2','3','4'),true) ? (int)$value : -1;
}

/**
 * Parse a submitted record identifier without truncation.
 * @param mixed $value Submitted value
 * @return int Invalid input returns -1
 */
function BAN_adminId($value)
{
    if (!is_int($value) && !is_string($value)) return -1;
    $value=(string)$value;
    if (!preg_match('/^(0|[1-9][0-9]{0,9})$/D',$value) || (float)$value>2147483647) return -1;
    return (int)$value;
}

<?php
/**
 * Ban 2.1 development — lib/BanDecision.php
 * Rule decision, expiry and request-context matching.
 * SPDX-License-Identifier: GPL-2.0-or-later
 */
require_once __DIR__ . '/BanRules.php';

/**
 * Return whether a stored rule is currently effective.
 * @param array $rule Stored row
 * @param array $config Active site configuration
 * @param int $now Current Unix timestamp
 * @return bool
 */
function BAN_ruleActive($rule, $config, $now)
{
    if (!isset($rule['status']) || !in_array((string) $rule['status'], array('0','1','2','3','4'), true)) {
        return false;
    }
    $status = (int) $rule['status'];
    if ($status < 2) {
        return true;
    }
    $keys = array(2 => 'ttl_short', 3 => 'ttl_meduium', 4 => 'ttl_long');
    $key = $keys[$status];
    if (!isset($config[$key]) || !is_numeric($config[$key]) || (float) $config[$key] < 0 ||
        !isset($rule['created']) || !is_string($rule['created'])) {
        return false;
    }
    if ((float)$config[$key] === 0.0) return true;
    $created = strtotime($rule['created']);
    return $created !== false && $now < $created + (float) $config[$key] * 60;
}

/**
 * Match an active rule against the current request.
 * @param array $rule Stored row
 * @param array $request Request values keyed by rule type
 * @return bool
 */
function BAN_ruleMatches($rule, $request)
{
    if (!isset($rule['bantype'], $rule['data']) || !is_string($rule['data']) || $rule['data'] === '') {
        return false;
    }
    $type = $rule['bantype'];
    $data = $rule['data'];
    $ip = isset($request['REMOTE_ADDR']) ? $request['REMOTE_ADDR'] : '';
    if ($type === 'REMOTE_ADDR') {
        $packed = BAN_packIP($ip);
        return $packed !== false && $packed === BAN_packIP($data);
    }
    if ($type === 'REMOTE_ADDR_RANGE') {
        return BAN_matchRange($ip, $data);
    }
    if ($type === 'REMOTE_ADDR_CIDR') {
        return BAN_matchCIDR($ip, $data);
    }
    $types = array('HTTP_REFERER', 'HTTP_USER_AGENT', 'SCRIPT_NAME', 'REMOTE_ADDR');
    if (substr($type, -6) === '_REGEX') {
        $base = substr($type, 0, -6);
        return in_array($base, $types, true) && isset($request[$base]) &&
            $request[$base] !== '' && BAN_matchRegex($data, $request[$base]);
    }
    return in_array($type, $types, true) && isset($request[$type]) &&
        $request[$type] !== '' && strcasecmp($data, $request[$type]) === 0;
}

/**
 * Evaluate every candidate; allow rules override deny rules regardless of order.
 * @param array $rules Candidate rows
 * @param array $request Request values
 * @param array $config Site settings
 * @param int $now Current timestamp
 * @return int 0 no match, 1 deny, 3 allow (legacy decision values)
 */
function BAN_decideRules($rules, $request, $config, $now)
{
    $decision = 0;
    foreach ($rules as $rule) {
        if (!BAN_ruleActive($rule, $config, $now) || !BAN_ruleMatches($rule, $request)) {
            continue;
        }
        if ((int) $rule['status'] === 0) {
            return 3;
        }
        $decision = 1;
    }
    return $decision;
}

/**
 * Build a portable predicate for effective temporary rules.
 * @param array $config Site settings
 * @param int $now Current timestamp
 * @return string SQL condition using fixed identifiers and generated dates
 */
function BAN_activeRuleSQL($config, $now)
{
    $conditions = array('status IN (0,1)');
    foreach (array(2 => 'ttl_short', 3 => 'ttl_meduium', 4 => 'ttl_long') as $status => $key) {
        if (isset($config[$key]) && is_numeric($config[$key]) && (float)$config[$key] === 0.0) {
            $conditions[] = "status = $status";
        } elseif (isset($config[$key]) && is_numeric($config[$key]) && (float) $config[$key] > 0) {
            $seconds = min(3153600000, (float) $config[$key] * 60);
            $cutoff = date('Y-m-d H:i:s', $now - $seconds);
            $conditions[] = "(status = $status AND created > '$cutoff')";
        }
    }
    return '(' . implode(' OR ', $conditions) . ')';
}

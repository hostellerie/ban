<?php
/**
 * Ban 2.1 development — standalone synthetic rule checks.
 * SPDX-License-Identifier: GPL-2.0-or-later
 */
require __DIR__ . '/../lib/BanRules.php';

/**
 * Assert an expected boolean result.
 * @param bool $actual Actual
 * @param bool $expected Expected
 * @param string $label Test name
 * @return void
 */
function check($actual, $expected, $label)
{
    if ($actual !== $expected) {
        fwrite(STDERR, "Failed: $label\n");
        exit(1);
    }
}
check(BAN_matchCIDR('192.0.2.10', '192.0.2.0/24'), true, 'IPv4 network');
check(BAN_matchCIDR('192.0.2.10', '192.0.2/24'), true, 'legacy abbreviated IPv4');
check(BAN_matchCIDR('198.51.100.1', '192.0.2.0/24'), false, 'outside');
check(BAN_matchCIDR('2001:db8::1', '2001:db8::/32'), true, 'IPv6 network');
check(BAN_matchCIDR('2001:db9::1', '2001:db8::/32'), false, 'IPv6 outside');
check(BAN_matchCIDR('2001:db8::1', '::/0'), true, 'IPv6 zero');
check(BAN_matchCIDR('192.0.2.1', '0.0.0.0/0'), true, 'IPv4 zero');
check(BAN_matchCIDR('2001:db8::1', '2001:db8::1/128'), true, 'IPv6 exact');
check(BAN_matchCIDR('192.0.2.1', '192.0.2.1/32'), true, 'IPv4 exact');
check(BAN_matchCIDR('192.0.2.1', '192.0.2.0/33'), false, 'invalid prefix');
check(BAN_matchCIDR('2001:db8::1', '2001:db8::/129'), false, 'invalid v6 prefix');
check(BAN_matchCIDR('2001:db8::1', '0.0.0.0/0'), false, 'family mismatch');
check(BAN_matchCIDR('invalid', '0.0.0.0/0'), false, 'invalid IP');
check(BAN_matchRange('192.0.2.1', '192.0.2.1-192.0.2.10'), true, 'range inclusive');
check(BAN_matchRange('2001:db8::a', '2001:db8::1-2001:db8::f'), true, 'IPv6 range');
check(BAN_matchRange('192.0.2.1', '192.0.2.10-192.0.2.1'), false, 'reversed');
check(BAN_matchRange('192.0.2.1', 'invalid-192.0.2.10'), false, 'invalid range');
check(BAN_matchRegex('example', 'EXAMPLE'), true, 'case insensitive');
check(BAN_matchRegex('[', 'example'), false, 'invalid pattern');
check(BAN_matchRegex('a', str_repeat('a', 8193)), false, 'bounded input');
check(BAN_validRule('REMOTE_ADDR', '2001:db8::1', 1), true, 'IPv6 exact input');
check(BAN_validRule('REMOTE_ADDR', 'invalid', 1), false, 'invalid address');
check(BAN_validRule('UNKNOWN', 'x', 1), false, 'unknown type');
check(BAN_validRule('SCRIPT_NAME', 'x', 9), false, 'invalid status');
check(BAN_validRule('SCRIPT_NAME_REGEX', '[', 1), false, 'invalid regex save');
echo "Rule checks passed\n";

foreach (array('x','1.2',array(),null,'-1') as $value) {
    if (BAN_adminStatus($value)!==-1 || BAN_adminId($value)!==-1) throw new Exception('Malformed admin value accepted');
}
if (BAN_adminStatus('0')!==0 || BAN_adminId('12')!==12) throw new Exception('Valid admin value rejected');

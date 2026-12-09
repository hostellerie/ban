<?php
/**
 * Ban 2.1 development — synthetic decision tests.
 * SPDX-License-Identifier: GPL-2.0-or-later
 */
require __DIR__ . '/../lib/BanDecision.php';
date_default_timezone_set('UTC');

/**
 * Verify an expected decision.
 * @param mixed $actual Actual value
 * @param mixed $expected Expected value
 * @param string $label Test label
 * @return void
 */
function verify($actual, $expected, $label)
{
    if ($actual !== $expected) {
        fwrite(STDERR, "Failed: $label\n");
        exit(1);
    }
}
$now = strtotime('2030-01-01 12:00:00');
$config = array('ttl_short'=>60,'ttl_meduium'=>120,'ttl_long'=>180);
$request = array('REMOTE_ADDR'=>'192.0.2.9','HTTP_USER_AGENT'=>'Synthetic','HTTP_REFERER'=>'','SCRIPT_NAME'=>'/test');
$deny = array('bantype'=>'REMOTE_ADDR','data'=>'192.0.2.9','status'=>1);
$allow = array('bantype'=>'REMOTE_ADDR_CIDR','data'=>'192.0.2.0/24','status'=>0);
verify(BAN_decideRules(array($deny),$request,$config,$now),1,'deny');
verify(BAN_decideRules(array($deny,$allow),$request,$config,$now),3,'allow after deny');
verify(BAN_decideRules(array($allow,$deny),$request,$config,$now),3,'allow before deny');
$temporary = array('bantype'=>'REMOTE_ADDR','data'=>'192.0.2.9','status'=>2,'created'=>'2030-01-01 11:00:00');
verify(BAN_decideRules(array($temporary),$request,$config,$now-1),1,'active until expiry');
verify(BAN_decideRules(array($temporary),$request,$config,$now),0,'exact expiry');
verify(BAN_decideRules(array($temporary),$request,$config,$now+1),0,'expired');
$regex = array('bantype'=>'SCRIPT_NAME_REGEX','data'=>'^/test$','status'=>1);
verify(BAN_decideRules(array($regex),$request,$config,$now),1,'route match');
$request['SCRIPT_NAME']='/other';
verify(BAN_decideRules(array($regex),$request,$config,$now),0,'route change');
$request['REMOTE_ADDR']='2001:0db8:0:0:0:0:0:1';
$ipv6 = array('bantype'=>'REMOTE_ADDR','data'=>'2001:db8::1','status'=>1);
verify(BAN_decideRules(array($ipv6),$request,$config,$now),1,'equivalent IPv6');
verify(BAN_decideRules(array(),$request,$config,$now),0,'deleted rule');
$temporary['created']='invalid';
verify(BAN_ruleActive($temporary,$config,$now),false,'invalid timestamp');
verify(strpos(BAN_activeRuleSQL($config,$now),"2030-01-01 11:00:00")!==false,true,'SQL expiry boundary');
echo "Decision checks passed\n";

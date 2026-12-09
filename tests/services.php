<?php
/**
 * Synthetic service contract tests.
 * SPDX-License-Identifier: GPL-2.0-or-later
 */
define('PLG_RET_OK',0); define('PLG_RET_ERROR',-1); define('PLG_RET_PERMISSION_DENIED',-2);
$_PLUGINS=array('ban'); $_TABLES=array('ban'=>'test_ban'); $_BAN_CONF=array('stopforumspam'=>false);
$_CONF=array('site_admin_url'=>'https://example.invalid/admin');
$authorized=false; $fixture=array(); $queries=0;
/** Stub ACL. */
function SEC_hasRights($right){return $GLOBALS['authorized'];}
/** Stub group. */
function SEC_inGroup($group){return false;}
/** Stub escaping. */
function DB_escapeString($value){return str_replace("'","''",$value);}
/** Stub query. */
function DB_query($sql,$ignore=0){++$GLOBALS['queries']; return new ArrayIterator($GLOBALS['fixture']);}
/** Stub row iteration. */
function DB_fetchArray($result){if (!$result->valid()) return false; $r=$result->current();$result->next();return $r;}
/** Stub mutation. */
function BAN_storeTemporaryRule($ip,$status,$note){return true;}
require __DIR__.'/../lib/BanServices.php';
$o=array();$m=array();
if (service_dashboard_summary_ban(array(),$o,$m)!==PLG_RET_PERMISSION_DENIED || $queries!==0) throw new Exception('ACL failure');
$authorized=true;
if (service_dashboard_summary_ban(array('gl_svc'=>true),$o,$m)!==PLG_RET_ERROR || $queries!==0) throw new Exception('External invocation accepted');
$fixture=array(array('status'=>0,'total'=>2),array('status'=>2,'total'=>4));
if (service_dashboard_summary_ban(array(),$o,$m)!==0 || $o['metrics'][2]['value']!==4) throw new Exception('Dashboard contract');
$fixture=array(array('bantype'=>'REMOTE_ADDR','data'=>'192.0.2.1','status'=>1),array('bantype'=>'REMOTE_ADDR_CIDR','data'=>'192.0.2.0/24','status'=>0));
if (service_security_enforcement_status_ban(array('ip'=>'192.0.2.1'),$o,$m)!==0 || $o['decision']!=='allow') throw new Exception('Allowlist priority');
if (BAN_insertREMOT_ADDR('192.0.2.1',2,'test')) throw new Exception('Allowlist mutation');
if (BAN_for_plugins_ban_ip('192.0.2.1','ban',false)) throw new Exception('Unsafe removal');
if (service_security_enforcement_status_ban(array('ip'=>array()),$o,$m)!==PLG_RET_ERROR) throw new Exception('Invalid input');
$_PLUGINS=array();
if (service_dashboard_summary_ban(array(),$o,$m)!==PLG_RET_PERMISSION_DENIED) throw new Exception('Disabled provider');
echo "Service checks passed\n";

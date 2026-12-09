<?php
/**
 * Ban provider-owned services and legacy compatibility entry points.
 * SPDX-License-Identifier: GPL-2.0-or-later
 */
require_once __DIR__ . '/BanDecision.php';

/**
 * Advertise supported read-only capabilities.
 * @return array
 */
function plugin_getcapabilities_ban()
{
    return array('schema'=>1, 'roles'=>array('infrastructure','service'),
        'capabilities'=>array('security.enforcement.status','dashboard.summary'));
}

/**
 * Enable the native Geeklog service dispatcher.
 * @return bool
 */
function plugin_wsEnabled_ban()
{
    global $_PLUGINS;
    return is_array($_PLUGINS) && in_array('ban', $_PLUGINS, true);
}

/**
 * Check the current user's rights; a supplied plugin name is never authorization.
 * @return bool
 */
function BAN_for_plugins_check_access()
{
    return plugin_wsEnabled_ban() && (SEC_hasRights('ban.admin') || SEC_inGroup('Root'));
}

/**
 * Validate read service invocation and optional schema.
 * @param array $args Native service arguments
 * @return int
 */
function BAN_readServiceAccess($args)
{
    if (!BAN_for_plugins_check_access()) return PLG_RET_PERMISSION_DENIED;
    if (!is_array($args) || (!empty($args['gl_svc'])) ||
        (isset($args['schema']) && !in_array($args['schema'], array(1,'1'), true))) {
        return PLG_RET_ERROR;
    }
    return PLG_RET_OK;
}

/**
 * Report the effective local IP-rule decision, excluding contextual metadata and SFS.
 * No enforcement or other side effects.
 * @param string $ip Client IP
 * @return string|null allow, deny, unmatched, or null on invalid/unavailable input
 */
function BAN_localIpDecision($ip)
{
    global $_TABLES, $_BAN_CONF;
    $packed = BAN_packIP($ip);
    if ($packed === false || !isset($_TABLES['ban'])) return null;
    $now = time();
    $exact = strlen($packed) === 4 ?
        "data = '" . DB_escapeString(inet_ntop($packed)) . "'" : "data LIKE '%:%'";
    $where = "((bantype='REMOTE_ADDR' AND $exact) OR bantype IN ('REMOTE_ADDR_RANGE','REMOTE_ADDR_CIDR','REMOTE_ADDR_REGEX'))";
    $rows = DB_query("SELECT bantype,data,status,created FROM {$_TABLES['ban']} WHERE " .
        BAN_activeRuleSQL($_BAN_CONF,$now) . ' AND ' . $where, 1);
    if ($rows === false || $rows === null) return null;
    $decision = 0;
    while ($row = DB_fetchArray($rows)) {
        $current = BAN_decideRules(array($row),array('REMOTE_ADDR'=>$ip),$_BAN_CONF,$now);
        if ($current === 3) return 'allow';
        if ($current === 1) $decision = 1;
    }
    return $decision === 1 ? 'deny' : 'unmatched';
}

/**
 * Return permission-checked enforcement settings or one IP-only rule evaluation.
 * @param array $args Native service arguments
 * @param array $output Result
 * @param array $svc_msg Service messages
 * @return int
 */
function service_security_enforcement_status_ban($args, &$output, &$svc_msg)
{
    global $_BAN_CONF;
    $output = array();
    $svc_msg = array();
    $access = BAN_readServiceAccess($args);
    if ($access !== PLG_RET_OK) return $access;
    $output = array('schema'=>1,'status'=>'ok','updated'=>time(),
        'behavior_mode'=>empty($_BAN_CONF['behavior_enabled']) ? 'legacy_core' :
            (empty($_BAN_CONF['behavior_enforce']) ? 'observe' : 'enforce'),
        'sfs_enabled'=>!empty($_BAN_CONF['stopforumspam']));
    if (array_key_exists('ip',$args)) {
        if (!is_string($args['ip']) || BAN_packIP($args['ip']) === false) {
            $output = array();
            return PLG_RET_ERROR;
        }
        $decision = BAN_localIpDecision($args['ip']);
        $output['scope'] = 'local_ip_rules_only';
        $output['decision'] = $decision === null ? 'unknown' : $decision;
        if ($decision === null) $output['status'] = 'unknown';
    }
    return PLG_RET_OK;
}

/**
 * Return a bounded dashboard summary without exposing IPs or rule contents.
 * @param array $args Native service arguments
 * @param array $output Result
 * @param array $svc_msg Service messages
 * @return int
 */
function service_dashboard_summary_ban($args, &$output, &$svc_msg)
{
    global $_TABLES, $_BAN_CONF, $_CONF;
    $output = array();
    $svc_msg = array();
    $access = BAN_readServiceAccess($args);
    if ($access !== PLG_RET_OK) return $access;
    $output = array('schema'=>1,'status'=>'ok','metrics'=>array(),'alerts'=>array(),
        'links'=>array(array('label'=>'Manage Ban','url'=>$_CONF['site_admin_url'].'/plugins/ban/index.php')),
        'updated'=>time());
    $rows = DB_query("SELECT status,COUNT(*) AS total FROM {$_TABLES['ban']} WHERE " .
        BAN_activeRuleSQL($_BAN_CONF,time()) . ' GROUP BY status',1);
    if ($rows === false || $rows === null) {
        $output['status']='unknown';
        $output['alerts'][]=array('id'=>'rules_unavailable','status'=>'warning','message'=>'Rule counts unavailable.');
        return PLG_RET_OK;
    }
    $allow=0; $permanent=0; $temporary=0;
    while ($row=DB_fetchArray($rows)) {
        $status=(int)$row['status'];
        if ($status===0) $allow+=(int)$row['total'];
        elseif ($status===1) $permanent+=(int)$row['total'];
        elseif ($status>=2 && $status<=4) $temporary+=(int)$row['total'];
    }
    $output['metrics']=array(
        array('id'=>'allow_rules','label'=>'Active allow rules','value'=>$allow),
        array('id'=>'permanent_rules','label'=>'Permanent deny rules','value'=>$permanent),
        array('id'=>'temporary_rules','label'=>'Active temporary deny rules','value'=>$temporary));
    if (!empty($_BAN_CONF['stopforumspam']) && !is_file(BAN_sfsActivePath())) {
        $output['status']='warning';
        $output['alerts'][]=array('id'=>'sfs_unavailable','status'=>'warning','message'=>'Local SFS list unavailable.');
    }
    return PLG_RET_OK;
}

/**
 * Compatibility query: effective IP-only denial, with allowlist precedence and expiry.
 * @param string $ip Client address
 * @return bool
 */
function BAN_for_plugins_ban_found($ip)
{
    return BAN_for_plugins_check_access() && BAN_localIpDecision($ip)==='deny';
}

/**
 * Compatibility entry point for authorized, explicit temporary ban requests.
 * HTTP callers must pass their own CSRF checks before invoking this PHP API.
 * @param string $data Client address
 * @param int $status Temporary duration category
 * @param string $note Reason
 * @return bool
 */
function BAN_insertREMOT_ADDR($data, $status, $note = '')
{
    if (!BAN_for_plugins_check_access() || BAN_localIpDecision($data)!=='unmatched') return false;
    return BAN_storeTemporaryRule($data,$status,$note);
}

/**
 * Legacy permission-checked plugin request.
 * Removal is restricted to the administrative rule editor to avoid deleting another owner's rule.
 * @param string $ip Client address
 * @param string $plugin Optional active plugin identifier (not an identity credential)
 * @param bool $ban True for an explicit temporary ban request
 * @param string $note Reason
 * @return bool
 */
function BAN_for_plugins_ban_ip($ip,$plugin,$ban=true,$note='')
{
    global $_PLUGINS,$_BAN_CONF;
    if (!BAN_for_plugins_check_access() || $ban !== true || !is_string($plugin) ||
        !is_string($note) || ($plugin!=='' && !in_array($plugin,$_PLUGINS,true))) return false;
    return BAN_insertREMOT_ADDR($ip,$_BAN_CONF['plugins_ban_ip_status'],$note);
}

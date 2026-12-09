<?php
/**
 * Synthetic native configuration merge tests.
 * SPDX-License-Identifier: GPL-2.0-or-later
 */
require __DIR__ . '/../lib/BanConfig.php';
$legacy = array('ttl_meduium'=>123,'logging'=>false,'gus_hits_num'=>44);
$values = BAN_mergeConfig($legacy, array('gus_hits_num'=>'55'));
if ($values['ttl_medium'] !== 123 || $values['ttl_meduium'] !== 123 || $values['logging'] !== false || $values['gus_hits_num'] !== 55) {
    throw new Exception('Legacy/native merge failed');
}
$values = BAN_mergeConfig(array(), array('error_limit_status'=>1,'ttl_short'=>-1,'logging'=>'0'));
if ($values['error_limit_status'] !== 2 || $values['ttl_short'] !== 1440 || $values['logging'] !== false) {
    throw new Exception('Validation failed');
}
echo "Configuration checks passed\n";

// An upgrade without an import file uses defaults for missing native rows.
$values = BAN_mergeConfig(array(),array('ttl_medium'=>0,'logging'=>false));
if ($values['ttl_medium']!==0 || $values['logging']!==false ||
    $values['behavior_enabled']!==false || $values['behavior_enforce']!==false) {
    throw new Exception('Native values or safe defaults lost');
}
echo "Upgrade default checks passed\n";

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


$path = tempnam(sys_get_temp_dir(),'ban-config-test-');
try {
    $settings = BAN_mergeConfig(array(),array());
    unset($settings['ttl_medium'],$settings['behavior_enabled'],$settings['behavior_enforce']);
    $settings['ttl_meduium']=0;
    $settings['logging']=false;
    $snapshot=array('schema'=>1,'source_version'=>'2.0.5','settings'=>$settings);
    file_put_contents($path,json_encode($snapshot));
    $legacy=BAN_readLegacySettings($path);
    if ($legacy===false || BAN_mergeConfig($legacy,array())['ttl_medium']!==0) throw new Exception('Valid snapshot rejected');
    if (BAN_mergeConfig($legacy,array('logging'=>true))['logging']!==true) throw new Exception('Native override lost');
    $invalid=$snapshot;
    unset($invalid['settings']['logging']);
    file_put_contents($path,json_encode($invalid));
    if (BAN_readLegacySettings($path)!==false) throw new Exception('Incomplete snapshot accepted');
    $invalid=$snapshot;
    $invalid['settings']['error_limit_status']=1;
    file_put_contents($path,json_encode($invalid));
    if (BAN_readLegacySettings($path)!==false) throw new Exception('Unsafe legacy duration accepted');
    file_put_contents($path,'<?php return array();');
    if (BAN_readLegacySettings($path)!==false) throw new Exception('Executable input accepted');
    if (BAN_legacySnapshotPath('/tmp','https://example.invalid','a_')===BAN_legacySnapshotPath('/tmp','https://example.invalid','b_')) throw new Exception('Site collision');
} finally {
    unlink($path);
}
echo "Migration snapshot checks passed\n";

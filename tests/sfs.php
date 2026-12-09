<?php
/**
 * Synthetic SFS list validation and replacement tests.
 * SPDX-License-Identifier: GPL-2.0-or-later
 */
require __DIR__ . '/../lib/BanSfs.php';
$dir = sys_get_temp_dir() . '/ban-sfs-test-' . uniqid('', true);
mkdir($dir, 0700);
try {
    $path = BAN_sfsPath($dir, 'synthetic-site');
    $candidate = $dir . '/candidate';
    file_put_contents($candidate, "192.0.2.1,2001:db8::1\n192.0.2.9");
    if (!BAN_sfsPublish($candidate, $path)) throw new Exception('Valid list rejected');
    foreach (array('192.0.2.1','192.0.2.9','2001:0db8::1') as $ip) {
        $stream = fopen($path,'rb');
        $match = BAN_sfsScan($stream,$ip);
        fclose($stream);
        if (!$match) throw new Exception('Address missing');
    }
    $index = $path . '.idx';
    if (!BAN_sfsBuildIndex($path, $index)) throw new Exception('Index generation failed');
    foreach (array('192.0.2.1','192.0.2.9','2001:0db8::1') as $ip) {
        if (BAN_sfsIndexedMatch($index,$ip) !== true) throw new Exception('Indexed address missing');
    }
    if (BAN_sfsIndexedMatch($index,'192.0.2.2') !== false) throw new Exception('False positive');
    $oldIndex = file_get_contents($index);
    $old = file_get_contents($path);
    file_put_contents($candidate, 'not an IP');
    if (BAN_sfsPublish($candidate,$path) || file_get_contents($path) !== $old) {
        throw new Exception('Invalid candidate replaced active list');
    }
    if (BAN_sfsBuildIndex($candidate,$index) || file_get_contents($index) !== $oldIndex) throw new Exception('Invalid index replaced active index');
    // More than the former capacity, multiple runs, duplicates and mixed families.
    $fp = fopen($candidate,'wb');
    for ($i=0; $i<510000; ++$i) {
        fwrite($fp, '10.' . (($i >> 16) & 255) . '.' . (($i >> 8) & 255) . '.' . ($i & 255) . ',');
    }
    fwrite($fp,'2001:db8::1,10.0.0.0');
    fclose($fp);
    if (!BAN_sfsBuildIndex($candidate,$index)) throw new Exception('Large multi-run build failed');
    foreach (array('10.0.0.0','10.7.200.47','2001:db8::1') as $ip) {
        if (BAN_sfsIndexedMatch($index,$ip)!==true) throw new Exception('Large index missing '.$ip);
    }
    if (BAN_sfsIndexedMatch($index,'10.7.200.48')!==false) throw new Exception('Large index false positive');
    if (filesize($index)!==8+510001*17) throw new Exception('Deduplication failed');
    if ($path === BAN_sfsPath($dir,'other-site')) throw new Exception('Site isolation failed');
} finally {
    foreach (glob($dir . '/*') as $file) unlink($file);
    rmdir($dir);
}
echo "SFS checks passed\n";

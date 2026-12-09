<?php
/**
 * Synthetic bounded security-counter tests.
 * SPDX-License-Identifier: GPL-2.0-or-later
 */
require __DIR__ . '/../lib/BanBehavior.php';
$directory = sys_get_temp_dir() . '/ban-test-' . uniqid('', true);
mkdir($directory, 0700);
try {
    $scope = 'synthetic-private-test-key';
    $ip = '192.0.2.8';
    if (BAN_recordBehavior($directory,$scope,$ip,'error-404',1200,600,3) !== false) {
        throw new Exception('Ordinary 404 was counted');
    }
    for ($i=1; $i<=4; $i++) {
        $row = BAN_recordBehavior($directory,$scope,$ip,'error-spam',1200,600,3);
        if ($row === false || $row['count'] !== $i || $row['crossed'] !== ($i===3)) {
            throw new Exception('Threshold crossing mismatch');
        }
    }
    $row = BAN_recordBehavior($directory,$scope,$ip,'error-spam',1800,600,3);
    if ($row['count'] !== 1 || $row['crossed']) {
        throw new Exception('Window reset failed');
    }
    $row = BAN_recordBehavior($directory,'other-site',$ip,'error-spam',1800,600,3);
    if ($row['count'] !== 1) {
        throw new Exception('Site isolation failed');
    }
    $file = $directory . '/ban-behavior-' . hash('sha256',$scope) . '.json';
    if (strpos(file_get_contents($file),$ip) !== false) {
        throw new Exception('Raw IP persisted');
    }
    touch($file, time()-7200);
    BAN_cleanupBehavior($directory,$scope,time());
    if (is_file($file)) {
        throw new Exception('Expired data retained');
    }
} finally {
    foreach (glob($directory . '/*') as $file) {
        unlink($file);
    }
    rmdir($directory);
}
echo "Behavior checks passed\n";

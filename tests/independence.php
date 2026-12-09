<?php
/**
 * Static guard for independent Ban runtime.
 * SPDX-License-Identifier: GPL-2.0-or-later
 */
foreach (array('functions.inc', 'config.php') as $file) {
    $source = file_get_contents(__DIR__ . '/../' . $file);
    if (preg_match('/gus_userstats|GUS_get|DATE_ADD\(/i', $source)) {
        // Historical helper names in comments are not runtime dependencies.
        $tokens = token_get_all($source);
        $code = '';
        foreach ($tokens as $token) {
            if (!is_array($token)) {
                $code .= $token;
            } elseif ($token[0] !== T_COMMENT && $token[0] !== T_DOC_COMMENT) {
                $code .= $token[1];
            }
        }
        if (preg_match('/gus_userstats|GUS_get|DATE_ADD\(/i', $code)) {
            throw new Exception('External storage dependency in ' . $file);
        }
    }
}
echo "Independence checks passed\n";

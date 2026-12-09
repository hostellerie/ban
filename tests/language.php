<?php
/**
 * Ban 2.1 development — standalone locale and fallback checks.
 * SPDX-License-Identifier: GPL-2.0-or-later
 */
require __DIR__ . '/../lib/BanLanguage.php';

/**
 * Capture messages from a function scope.
 * @param string $locale Locale
 * @return array
 */
function snapshot($locale)
{
    global $LANG_BAN00, $PLG_ban_MESSAGE1, $PLG_ban_MESSAGE2, $PLG_ban_MESSAGE3,
        $PLG_ban_MESSAGE4, $PLG_ban_MESSAGE5;
    BAN_loadLanguage($locale);
    return array($LANG_BAN00, $PLG_ban_MESSAGE1, $PLG_ban_MESSAGE2, $PLG_ban_MESSAGE3,
        $PLG_ban_MESSAGE4, $PLG_ban_MESSAGE5);
}
set_error_handler(function ($severity, $message) {
    throw new Exception($message);
});
$locales = array('english', 'japanese_utf-8', 'persian_utf-8', 'unknown');
$english = snapshot('english');
foreach ($locales as $locale) {
    unset($GLOBALS['_CONF'], $GLOBALS['_BAN_CONF'], $GLOBALS['LANG32']);
    $without = snapshot($locale);
    $GLOBALS['_CONF'] = array('site_admin_url' => 'https://example.invalid/admin');
    $GLOBALS['_BAN_CONF'] = array('gus_hits_num' => 123);
    $GLOBALS['LANG32'] = array('sentinel');
    $with = snapshot($locale);
    if ($without !== $with || $GLOBALS['LANG32'] !== array('sentinel') ||
        array_diff_key($english[0], $with[0]) || ($locale === 'unknown' && $english !== $with)) {
        throw new Exception('Locale independence or fallback failed: ' . $locale);
    }
    if (strpos(BAN_message('instructions', array('admin_url' => 'https://example.invalid/admin')), '{admin_url}') !== false) {
        throw new Exception('Runtime substitution failed: ' . $locale);
    }
}
echo "Language checks passed\n";

<?php
/**
 * Ban 2.1 development — lib/BanLanguage.php
 * Plugin-owned translations and contextual substitution.
 * SPDX-License-Identifier: GPL-2.0-or-later
 */

/**
 * Load the local English fallback and supported translation.
 * @param string $locale Language file name (without extension)
 * @return void
 */
function BAN_loadLanguage($locale)
{
    global $LANG_BAN00, $PLG_ban_MESSAGE1, $PLG_ban_MESSAGE2, $PLG_ban_MESSAGE3,
        $PLG_ban_MESSAGE4, $PLG_ban_MESSAGE5;

    include __DIR__ . '/../language/english.php';
    $fallback = $LANG_BAN00;
    if (is_string($locale) && in_array($locale, array('japanese_utf-8', 'persian_utf-8'), true)) {
        include __DIR__ . '/../language/' . $locale . '.php';
        $LANG_BAN00 += $fallback;
    }
}

/**
 * Substitute named message parameters at the point of use.
 * @param string $key Plugin translation key
 * @param array $values Named parameters (pre-escaped for HTML when needed)
 * @return string
 */
function BAN_message($key, $values = array())
{
    global $LANG_BAN00;
    $map = array();
    foreach ($values as $name => $value) {
        $map['{' . $name . '}'] = (string) $value;
    }
    return isset($LANG_BAN00[$key]) ? strtr($LANG_BAN00[$key], $map) : '';
}

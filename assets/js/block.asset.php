<?php
/**
 * Script metadata for block.js.
 */

$drpepper_ipsum_version = defined('DRPEPPER_IPSUM_VERSION') ? DRPEPPER_IPSUM_VERSION : '1.0.0';

if (defined('SCRIPT_DEBUG') && SCRIPT_DEBUG) {
    $drpepper_ipsum_mtime = @filemtime(__DIR__ . '/block.js');

    if ($drpepper_ipsum_mtime) {
        $drpepper_ipsum_version = (string) $drpepper_ipsum_mtime;
    }
}

return array(
    'dependencies' => array(
        'wp-api-fetch',
        'wp-block-editor',
        'wp-blocks',
        'wp-components',
        'wp-data',
        'wp-element',
        'wp-i18n',
    ),
    'version' => $drpepper_ipsum_version,
);

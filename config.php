<?php
// Serene Beauty - configuration loader (restoration helper).
// Real values live in config.local.php (ignored by Git) or in environment variables.
if (!defined('SB_CONFIG_LOADED')) {
    define('SB_CONFIG_LOADED', true);
    $sb_cfg = is_file(__DIR__ . '/config.local.php') ? (require __DIR__ . '/config.local.php') : array();
    $sb_get = function ($key, $default = '') use ($sb_cfg) {
        if (isset($sb_cfg[$key])) {
            return $sb_cfg[$key];
        }
        $env = getenv($key);
        return $env !== false ? $env : $default;
    };
    define('SB_DB_HOST', $sb_get('SB_DB_HOST', 'localhost'));
    define('SB_DB_USER', $sb_get('SB_DB_USER'));
    define('SB_DB_PASS', $sb_get('SB_DB_PASS'));
    define('SB_DB_NAME', $sb_get('SB_DB_NAME'));
    define('SB_DB_PORT', (int) $sb_get('SB_DB_PORT', 3306));
    define('SB_TWILIO_SID', $sb_get('SB_TWILIO_SID'));
    define('SB_TWILIO_TOKEN', $sb_get('SB_TWILIO_TOKEN'));
    unset($sb_cfg, $sb_get);
}

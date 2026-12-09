<?php
// Serene Beauty - one-time hosting pre-flight check.
//
// HOW TO USE (see DEPLOYMENT.md):
//   1. Add 'SB_PREFLIGHT_KEY' => '<any long random word>' to config.local.php on the server.
//   2. Upload this file into htdocs next to config.local.php.
//   3. Open https://<your-site>/sb-preflight.php?key=<that word> in your browser.
//   4. DELETE this file from the server afterwards.
//
// It shows no passwords, keys or customer data. It only reads from the database
// (row counts and highest ids) and never sends an SMS.

ob_start();
header('Content-Type: text/plain; charset=utf-8');
$cfg = is_file(__DIR__ . '/config.local.php') ? (require __DIR__ . '/config.local.php') : array();
if (empty($cfg['SB_PREFLIGHT_KEY']) || !isset($_GET['key']) || !hash_equals((string) $cfg['SB_PREFLIGHT_KEY'], (string) $_GET['key'])) {
    http_response_code(404);
    exit("Not found\n");
}

function line($label, $value, $ok = null)
{
    $flag = $ok === null ? '    ' : ($ok ? '[OK]' : '[!!]');
    echo str_pad($flag . ' ' . $label, 46) . ' ' . $value . "\n";
}

echo "== Serene Beauty pre-flight ==\n\n-- PHP\n";
line('PHP version', PHP_VERSION . ' (' . PHP_SAPI . ')', version_compare(PHP_VERSION, '8.0', '>='));
foreach (array('mysqli', 'session', 'json', 'curl', 'openssl', 'mbstring') as $ext) {
    line("extension $ext", extension_loaded($ext) ? 'loaded' : 'MISSING', extension_loaded($ext));
}
line('output_buffering (ini)', var_export(ini_get('output_buffering'), true) . ' (pages also call ob_start(), so any value works)');
line('display_errors', var_export(ini_get('display_errors'), true) . ' (should be off / 0 / empty)', !filter_var(ini_get('display_errors'), FILTER_VALIDATE_BOOLEAN) && ini_get('display_errors') !== 'stderr');
line('file_uploads', ini_get('file_uploads') ? 'on' : 'off', (bool) ini_get('file_uploads'));
line('upload_max_filesize / post_max_size', ini_get('upload_max_filesize') . ' / ' . ini_get('post_max_size'));
$sessOk = @session_start();
line('sessions', $sessOk ? 'working' : 'FAILED', $sessOk);

echo "\n-- Database\n";
$conn = (require __DIR__ . '/db.php');
if ($conn->connect_errno) {
    line('connection', 'FAILED (check SB_DB_* in config.local.php): ' . $conn->connect_error, false);
} else {
    line('connection', 'OK', true);
    $r = $conn->query('SELECT VERSION() v, @@SESSION.sql_mode m')->fetch_assoc();
    line('server version', $r['v']);
    line('connection sql_mode', $r['m'] === '' ? "''" : $r['m']);
    // Baseline = serenebeauty.sql (July 2023 backup)
    $baseline = array(
        'customer' => array('id', 5, 7),
        'bookings' => array('b_id', 4, 21),
        'service'  => array('s_id', 12, 76),
        'blogs'    => array('bl_id', 7, 23),
    );
    $newer = false;
    foreach ($baseline as $table => $b) {
        $res = $conn->query("SELECT COUNT(*) c, MAX({$b[0]}) m FROM `$table`");
        if (!$res) {
            line("table $table", 'MISSING - import serenebeauty.sql', false);
            continue;
        }
        $row = $res->fetch_assoc();
        $diff = ((int) $row['c'] !== $b[1]) || ((int) $row['m'] !== $b[2]);
        $newer = $newer || ((int) $row['m'] > $b[2]);
        line("table $table", "rows {$row['c']} (backup: {$b[1]}), max id {$row['m']} (backup: {$b[2]})" . ($diff ? '  <-- differs from backup' : ''), true);
    }
    $res = $conn->query('SELECT MAX(date) d FROM bookings');
    if ($res) {
        line('latest booking date', $res->fetch_assoc()['d'] . ' (backup: 2023-07-25)');
    }
    echo $newer
        ? "\n  >> This database has records NEWER than the July 2023 backup. Export it before changing anything.\n"
        : "\n  >> No records newer than the July 2023 backup were detected.\n";
}

echo "\n-- Twilio (contact form SMS)\n";
require_once __DIR__ . '/config.php';
$haveCreds = SB_TWILIO_SID !== '' && SB_TWILIO_TOKEN !== '';
line('credentials configured', $haveCreds ? 'yes' : 'no', $haveCreds);
if (function_exists('curl_init')) {
    $url = $haveCreds
        ? 'https://api.twilio.com/2010-04-01/Accounts/' . rawurlencode(SB_TWILIO_SID) . '.json'
        : 'https://api.twilio.com/2010-04-01.json';
    $ch = curl_init($url);
    curl_setopt_array($ch, array(CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15, CURLOPT_CONNECTTIMEOUT => 10));
    if ($haveCreds) {
        curl_setopt($ch, CURLOPT_USERPWD, SB_TWILIO_SID . ':' . SB_TWILIO_TOKEN);
    }
    $body = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);
    if ($code === 0) {
        line('outbound HTTPS to api.twilio.com', 'BLOCKED / FAILED: ' . $err, false);
    } else {
        line('outbound HTTPS to api.twilio.com', "reachable (HTTP $code)", true);
        if ($haveCreds) {
            $acct = json_decode((string) $body, true);
            line('credentials valid', $code === 200 ? 'yes (account status: ' . ($acct['status'] ?? '?') . ', type: ' . ($acct['type'] ?? '?') . ')' : "NO (HTTP $code)", $code === 200);
        }
    }
}

echo "\nDone. DELETE sb-preflight.php from the server now.\n";

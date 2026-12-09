<?php
// Serene Beauty - database connection (restoration helper).
//
// Replaces the credentials that used to be hard-coded in every page.
// Each page still does:  $conn = (require __DIR__ . '/db.php') or die(...);
// and receives a mysqli object exactly like `new mysqli(...)` returned before.
//
// Credentials are read from config.local.php (NOT committed to Git, see
// config.local.php.example) or from environment variables.

require_once __DIR__ . '/config.php';

// PHP 8.1+ throws exceptions from mysqli by default. The site was written for
// PHP 8.0 behaviour (errors return false), so restore that behaviour.
mysqli_report(MYSQLI_REPORT_OFF);

$sb_conn = mysqli_init();
// The original site ran on MySQL/MariaDB without strict mode (XAMPP / InfinityFree).
// Several INSERTs rely on that (e.g. bookings.status, service.img, blogs images),
// so use the same non-strict mode for this connection only.
$sb_conn->options(MYSQLI_INIT_COMMAND, "SET SESSION sql_mode = 'NO_ENGINE_SUBSTITUTION'");
@$sb_conn->real_connect(SB_DB_HOST, SB_DB_USER, SB_DB_PASS, SB_DB_NAME, SB_DB_PORT);
if ($sb_conn->connect_errno) {
    error_log('Serene Beauty: database connection failed: ' . $sb_conn->connect_error);
}
return $sb_conn;

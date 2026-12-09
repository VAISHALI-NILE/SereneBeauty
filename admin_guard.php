<?php
// Serene Beauty - admin access check (added with owner approval).
// Admin = the logged-in customer with id 3, exactly as the original navigation decides
// who sees the ADMIN link. Runs before any admin form handling (add/delete).
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
$sb_is_logged_in = !empty($_SESSION['flag']) && isset($_SESSION['id']);
if (!$sb_is_logged_in || (string) $_SESSION['id'] !== '3') {
    header('Location: ' . ($sb_is_logged_in ? 'index2.php' : 'login.html'));
    exit();
}
unset($sb_is_logged_in);

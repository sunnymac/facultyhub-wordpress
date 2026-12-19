<?php
// Disposable CLI fixture only. Never install this test suite on a public site.
if (PHP_SAPI !== 'cli' || getenv('FH_DISPOSABLE') !== 'yes') {
    exit(2);
}
$_SERVER['HTTP_HOST'] = '127.0.0.1:8172';
$_SERVER['REQUEST_URI'] = '/';
$_SERVER['SERVER_PROTOCOL'] = 'HTTP/1.1';
require getenv('WP_ROOT') . '/wp-load.php';
if (home_url() !== 'http://127.0.0.1:8172') {
    exit(2);
}
require_once ABSPATH . 'wp-admin/includes/plugin.php';
wp_set_current_user(1);

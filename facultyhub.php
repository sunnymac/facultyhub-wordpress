<?php

/**
 * Plugin Name: FacultyHub
 * Description: Faculty management, academic portfolios and responsive directories.
 * Update URI: https://github.com/sunnymac/facultyhub-wordpress
 * Version: 0.9.7-beta
 * Requires at least: 6.6.2
 * Requires PHP: 7.4.33
 * Author: Sanjay Makwana
 * Author URI: https://github.com/sunnymac
 * License: GPL-2.0-or-later
 * Text Domain: facultyhub
 */

namespace FacultyHub;

if (!defined('ABSPATH')) {
    exit;
}
const VERSION = '0.9.7-beta';
define('FACULTYHUB_FILE', __FILE__);
foreach (['includes/Core','modules/Experience','modules/Faculty','modules/Visibility','modules/Research','modules/Design','modules/PublicView','modules/Admin','modules/Workbook','modules/Data','modules/Review','modules/Directory','modules/DirectoryDesign','modules/VisibilityAdmin','integrations/Editor'] as $file) {
    require_once __DIR__."/$file.php";
}
add_action('init', __NAMESPACE__.'\\register_types');
add_action('admin_menu', __NAMESPACE__.'\\admin_menu');
add_action('add_meta_boxes', __NAMESPACE__.'\\add_boxes');
add_action('save_post_fh_faculty', __NAMESPACE__.'\\save_faculty', 10, 2);
add_action('save_post_fh_work', __NAMESPACE__.'\\save_work', 10, 2);
add_action('admin_post_fh_action', __NAMESPACE__.'\\admin_action');
add_action('admin_enqueue_scripts', __NAMESPACE__.'\\admin_assets');
register_activation_hook(__FILE__, __NAMESPACE__.'\\activate');

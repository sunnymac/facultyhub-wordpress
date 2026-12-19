<?php

namespace FacultyHub;

if (!defined('ABSPATH')) {
    exit;
}
function elementor_widget($manager)
{
    if (!class_exists('\\Elementor\\Widget_Base')) {
        return;
    }require_once __DIR__.'/ElementorWidget.php';
    $manager->register(new DirectoryWidget());
}

<?php

namespace FacultyHub;

if (!defined('ABSPATH')) {
    exit;
}
class DirectoryWidget extends \Elementor\Widget_Base
{
    public function get_name()
    {
        return 'facultyhub_directory';
    } public function get_title()
    {
        return 'FacultyHub Directory';
    } public function get_icon()
    {
        return 'eicon-person';
    } public function get_categories()
    {
        return ['general'];
    }
    protected function register_controls()
    {
        $this->start_controls_section('fh_settings', ['label' => 'Faculty directory']);
        $this->add_control('department', ['label' => 'Department slug','type' => \Elementor\Controls_Manager::TEXT]);
        $this->add_control('group', ['label' => 'Group slug','type' => \Elementor\Controls_Manager::TEXT]);
        $p = [];
        foreach (config()['presets'] as $k => $v) {
            $p[$k] = $v['title'];
        }
        $this->add_control('preset', ['label' => 'Design preset','type' => \Elementor\Controls_Manager::SELECT,'options' => $p,'default' => 'standard']);
        $this->end_controls_section();
    }
    protected function render()
    {
        echo directory_shortcode($this->get_settings_for_display());
    }
}

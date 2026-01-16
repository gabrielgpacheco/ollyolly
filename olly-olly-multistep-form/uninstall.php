<?php
/**
 * Uninstall Olly Olly Multi-step Form
 * 
 * @package OllyOllyMultiStepForm
 */

// Prevent direct access
if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

// Load WordPress environment
if (!defined('ABSPATH')) {
    /** Set up WordPress environment */
    require_once dirname(__FILE__) . '/../../../wp-load.php';
}

// Load the database class
require_once plugin_dir_path(__FILE__) . 'includes/class-database.php';

// Perform uninstallation
OOMP_Database::uninstall();
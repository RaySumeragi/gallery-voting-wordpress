<?php
/**
 * Plugin Name: Gallery Voting WordPress
 * Plugin URI: https://github.com/RaySumeragi/gallery-voting-wordpress
 * Description: Ein WordPress Gallery Plugin mit Like/Love Voting System, Views und Download-Tracking für Paint-by-Numbers Bilder
 * Version: 1.0.0
 * Author: RaySumeragi
 * Author URI: https://github.com/RaySumeragi
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: gallery-voting-wp
 * Domain Path: /languages
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('GVW_VERSION', '1.0.0');
define('GVW_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('GVW_PLUGIN_URL', plugin_dir_url(__FILE__));
define('GVW_PLUGIN_BASENAME', plugin_basename(__FILE__));

/**
 * Main Gallery Voting WordPress Class
 */
class Gallery_Voting_WordPress {

    /**
     * The single instance of the class
     */
    protected static $_instance = null;

    /**
     * Main Instance
     */
    public static function instance() {
        if (is_null(self::$_instance)) {
            self::$_instance = new self();
        }
        return self::$_instance;
    }

    /**
     * Constructor
     */
    public function __construct() {
        $this->includes();
        $this->init_hooks();
    }

    /**
     * Include required core files
     */
    public function includes() {
        // Core includes
        require_once GVW_PLUGIN_DIR . 'includes/class-gallery-database.php';
        require_once GVW_PLUGIN_DIR . 'includes/class-gallery-post-type.php';
        require_once GVW_PLUGIN_DIR . 'includes/class-gallery-ajax.php';
        require_once GVW_PLUGIN_DIR . 'includes/class-gallery-shortcode.php';

        // Admin includes
        if (is_admin()) {
            require_once GVW_PLUGIN_DIR . 'admin/class-gallery-admin.php';
        }

        // Public includes
        if (!is_admin()) {
            require_once GVW_PLUGIN_DIR . 'public/class-gallery-public.php';
        }
    }

    /**
     * Hook into actions and filters
     */
    private function init_hooks() {
        register_activation_hook(__FILE__, array($this, 'activate'));
        register_deactivation_hook(__FILE__, array($this, 'deactivate'));

        add_action('plugins_loaded', array($this, 'init'), 0);
    }

    /**
     * Initialize the plugin
     */
    public function init() {
        // Initialize classes
        GVW_Database::instance();
        GVW_Post_Type::instance();
        GVW_AJAX::instance();
        GVW_Shortcode::instance();

        if (is_admin()) {
            GVW_Admin::instance();
        } else {
            GVW_Public::instance();
        }

        // Load plugin textdomain
        load_plugin_textdomain('gallery-voting-wp', false, dirname(GVW_PLUGIN_BASENAME) . '/languages');
    }

    /**
     * Plugin activation
     */
    public function activate() {
        // Create database tables
        GVW_Database::create_tables();

        // Register post type
        GVW_Post_Type::register_post_type();

        // Flush rewrite rules
        flush_rewrite_rules();
    }

    /**
     * Plugin deactivation
     */
    public function deactivate() {
        // Flush rewrite rules
        flush_rewrite_rules();
    }
}

/**
 * Returns the main instance of Gallery Voting WordPress
 */
function GVW() {
    return Gallery_Voting_WordPress::instance();
}

// Initialize the plugin
GVW();

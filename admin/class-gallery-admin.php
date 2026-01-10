<?php
/**
 * Admin Handler
 *
 * Handles admin functionality and enqueues admin assets
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

class GVW_Admin {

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
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_assets'));
    }

    /**
     * Enqueue admin scripts and styles
     */
    public function enqueue_admin_assets($hook) {
        // Only load on gallery edit pages
        global $post, $post_type;

        // Check if we're on the right page
        if (!in_array($hook, array('post.php', 'post-new.php'))) {
            return;
        }

        // Check post type
        if (isset($post) && $post->post_type !== 'gvw_gallery') {
            return;
        }

        if (!isset($post) && $post_type !== 'gvw_gallery') {
            return;
        }

        // Enqueue WordPress media uploader
        wp_enqueue_media();

        // Enqueue admin CSS
        wp_enqueue_style(
            'gvw-admin-css',
            GVW_PLUGIN_URL . 'assets/css/admin.css',
            array(),
            GVW_VERSION
        );

        // Enqueue admin JS
        wp_enqueue_script(
            'gvw-admin-js',
            GVW_PLUGIN_URL . 'assets/js/admin.js',
            array('jquery', 'jquery-ui-sortable'),
            GVW_VERSION,
            true
        );

        // Localize script
        wp_localize_script('gvw-admin-js', 'gvwAdmin', array(
            'selectImages' => __('Bilder auswählen', 'gallery-voting-wp'),
            'useImages' => __('Bilder verwenden', 'gallery-voting-wp'),
        ));
    }
}

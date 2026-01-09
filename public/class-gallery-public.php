<?php
/**
 * Public/Frontend Handler
 *
 * Handles frontend functionality and enqueues public assets
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

class GVW_Public {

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
        add_action('wp_enqueue_scripts', array($this, 'enqueue_public_assets'));
    }

    /**
     * Enqueue public scripts and styles
     */
    public function enqueue_public_assets() {
        // Only load if shortcode is present or on gallery pages
        if (!is_singular('gvw_gallery') && !$this->has_shortcode()) {
            return;
        }

        // Enqueue public CSS
        wp_enqueue_style(
            'gvw-public-css',
            GVW_PLUGIN_URL . 'assets/css/public.css',
            array(),
            GVW_VERSION
        );

        // Enqueue Masonry (built into WordPress)
        wp_enqueue_script('masonry');

        // Enqueue public JS
        wp_enqueue_script(
            'gvw-public-js',
            GVW_PLUGIN_URL . 'assets/js/public.js',
            array('jquery', 'masonry'),
            GVW_VERSION,
            true
        );

        // Localize script with AJAX URL and nonce
        wp_localize_script('gvw-public-js', 'gvwPublic', array(
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('gvw_ajax_nonce'),
            'strings' => array(
                'alreadyVoted' => __('Sie haben bereits abgestimmt', 'gallery-voting-wp'),
                'voteThanks' => __('Vielen Dank für Ihre Stimme!', 'gallery-voting-wp'),
                'error' => __('Ein Fehler ist aufgetreten', 'gallery-voting-wp'),
            )
        ));
    }

    /**
     * Check if current page has gallery shortcode
     */
    private function has_shortcode() {
        global $post;
        if (is_a($post, 'WP_Post') && has_shortcode($post->post_content, 'gallery_voting')) {
            return true;
        }
        return false;
    }
}

<?php
/**
 * AJAX Handler
 *
 * Handles all AJAX requests for voting, views, and downloads
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

class GVW_AJAX {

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
        // AJAX actions for logged in and non-logged in users
        add_action('wp_ajax_gvw_vote', array($this, 'handle_vote'));
        add_action('wp_ajax_nopriv_gvw_vote', array($this, 'handle_vote'));

        add_action('wp_ajax_gvw_track_view', array($this, 'handle_view'));
        add_action('wp_ajax_nopriv_gvw_track_view', array($this, 'handle_view'));

        add_action('wp_ajax_gvw_track_download', array($this, 'handle_download'));
        add_action('wp_ajax_nopriv_gvw_track_download', array($this, 'handle_download'));

        add_action('wp_ajax_gvw_get_stats', array($this, 'handle_get_stats'));
        add_action('wp_ajax_nopriv_gvw_get_stats', array($this, 'handle_get_stats'));
    }

    /**
     * Generate user hash for tracking
     */
    private function get_user_hash() {
        $user_id = get_current_user_id();
        $ip = $this->get_client_ip();

        // Create unique hash from user ID (if logged in) or IP + User Agent
        if ($user_id) {
            return hash('sha256', 'user_' . $user_id);
        } else {
            $user_agent = isset($_SERVER['HTTP_USER_AGENT']) ? $_SERVER['HTTP_USER_AGENT'] : '';
            return hash('sha256', $ip . $user_agent);
        }
    }

    /**
     * Get client IP address
     */
    private function get_client_ip() {
        $ip = '';

        if (isset($_SERVER['HTTP_CLIENT_IP'])) {
            $ip = $_SERVER['HTTP_CLIENT_IP'];
        } elseif (isset($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $ip = $_SERVER['HTTP_X_FORWARDED_FOR'];
        } elseif (isset($_SERVER['HTTP_X_FORWARDED'])) {
            $ip = $_SERVER['HTTP_X_FORWARDED'];
        } elseif (isset($_SERVER['HTTP_FORWARDED_FOR'])) {
            $ip = $_SERVER['HTTP_FORWARDED_FOR'];
        } elseif (isset($_SERVER['HTTP_FORWARDED'])) {
            $ip = $_SERVER['HTTP_FORWARDED'];
        } elseif (isset($_SERVER['REMOTE_ADDR'])) {
            $ip = $_SERVER['REMOTE_ADDR'];
        }

        return sanitize_text_field($ip);
    }

    /**
     * Handle vote AJAX request
     */
    public function handle_vote() {
        // Verify nonce
        if (!check_ajax_referer('gvw_ajax_nonce', 'nonce', false)) {
            wp_send_json_error(array('message' => __('Sicherheitsprüfung fehlgeschlagen', 'gallery-voting-wp')));
            return;
        }

        $image_id = intval($_POST['image_id']);
        $gallery_id = intval($_POST['gallery_id']);
        $vote_type = sanitize_text_field($_POST['vote_type']);

        // Validate vote type
        if (!in_array($vote_type, array('like', 'love'))) {
            wp_send_json_error(array('message' => __('Ungültiger Vote-Typ', 'gallery-voting-wp')));
            return;
        }

        $user_hash = $this->get_user_hash();
        $ip_address = $this->get_client_ip();

        // Check if already voted
        if (GVW_Database::has_voted($image_id, $vote_type, $user_hash)) {
            wp_send_json_error(array(
                'message' => __('Sie haben bereits abgestimmt', 'gallery-voting-wp'),
                'already_voted' => true
            ));
            return;
        }

        // Add vote
        $result = GVW_Database::add_vote($image_id, $gallery_id, $vote_type, $user_hash, $ip_address);

        if ($result) {
            $new_count = GVW_Database::get_vote_count($image_id, $vote_type);
            wp_send_json_success(array(
                'message' => __('Vielen Dank für Ihre Stimme!', 'gallery-voting-wp'),
                'count' => $new_count
            ));
        } else {
            wp_send_json_error(array('message' => __('Fehler beim Speichern der Stimme', 'gallery-voting-wp')));
        }
    }

    /**
     * Handle view tracking
     */
    public function handle_view() {
        // Verify nonce
        if (!check_ajax_referer('gvw_ajax_nonce', 'nonce', false)) {
            wp_send_json_error(array('message' => __('Sicherheitsprüfung fehlgeschlagen', 'gallery-voting-wp')));
            return;
        }

        $image_id = intval($_POST['image_id']);
        $gallery_id = intval($_POST['gallery_id']);

        $user_hash = $this->get_user_hash();
        $ip_address = $this->get_client_ip();

        // Add view stat
        $result = GVW_Database::add_stat($image_id, $gallery_id, 'view', $user_hash, $ip_address);

        if ($result) {
            $new_count = GVW_Database::get_stat_count($image_id, 'view');
            wp_send_json_success(array(
                'count' => $new_count
            ));
        } else {
            wp_send_json_error(array('message' => __('Fehler beim Tracking', 'gallery-voting-wp')));
        }
    }

    /**
     * Handle download tracking
     */
    public function handle_download() {
        // Verify nonce
        if (!check_ajax_referer('gvw_ajax_nonce', 'nonce', false)) {
            wp_send_json_error(array('message' => __('Sicherheitsprüfung fehlgeschlagen', 'gallery-voting-wp')));
            return;
        }

        $image_id = intval($_POST['image_id']);
        $gallery_id = intval($_POST['gallery_id']);

        $user_hash = $this->get_user_hash();
        $ip_address = $this->get_client_ip();

        // Add download stat
        $result = GVW_Database::add_stat($image_id, $gallery_id, 'download', $user_hash, $ip_address);

        if ($result) {
            $new_count = GVW_Database::get_stat_count($image_id, 'download');
            wp_send_json_success(array(
                'count' => $new_count
            ));
        } else {
            wp_send_json_error(array('message' => __('Fehler beim Tracking', 'gallery-voting-wp')));
        }
    }

    /**
     * Get statistics for an image
     */
    public function handle_get_stats() {
        $image_id = intval($_POST['image_id']);

        $stats = GVW_Database::get_image_stats($image_id);
        $user_hash = $this->get_user_hash();

        // Check if user has voted
        $has_liked = GVW_Database::has_voted($image_id, 'like', $user_hash);
        $has_loved = GVW_Database::has_voted($image_id, 'love', $user_hash);

        wp_send_json_success(array(
            'stats' => $stats,
            'has_liked' => $has_liked,
            'has_loved' => $has_loved
        ));
    }
}

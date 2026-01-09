<?php
/**
 * Database Handler
 *
 * Creates and manages database tables for gallery votes and statistics
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

class GVW_Database {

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
        // Database version for upgrades
        $this->db_version = '1.0.0';
    }

    /**
     * Create database tables on plugin activation
     */
    public static function create_tables() {
        global $wpdb;

        $charset_collate = $wpdb->get_charset_collate();

        // Votes table (likes and loves)
        $votes_table = $wpdb->prefix . 'gvw_votes';
        $votes_sql = "CREATE TABLE IF NOT EXISTS {$votes_table} (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            image_id bigint(20) NOT NULL,
            gallery_id bigint(20) NOT NULL,
            vote_type varchar(10) NOT NULL,
            user_hash varchar(64) NOT NULL,
            ip_address varchar(100) NOT NULL,
            voted_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY unique_vote (image_id, vote_type, user_hash),
            KEY image_id (image_id),
            KEY gallery_id (gallery_id),
            KEY vote_type (vote_type)
        ) {$charset_collate};";

        // Statistics table (views and downloads)
        $stats_table = $wpdb->prefix . 'gvw_stats';
        $stats_sql = "CREATE TABLE IF NOT EXISTS {$stats_table} (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            image_id bigint(20) NOT NULL,
            gallery_id bigint(20) NOT NULL,
            stat_type varchar(10) NOT NULL,
            user_hash varchar(64) NOT NULL,
            ip_address varchar(100) NOT NULL,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY image_id (image_id),
            KEY gallery_id (gallery_id),
            KEY stat_type (stat_type),
            KEY created_at (created_at)
        ) {$charset_collate};";

        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($votes_sql);
        dbDelta($stats_sql);

        // Save database version
        update_option('gvw_db_version', '1.0.0');
    }

    /**
     * Get vote count for an image
     */
    public static function get_vote_count($image_id, $vote_type = 'like') {
        global $wpdb;
        $table = $wpdb->prefix . 'gvw_votes';

        $count = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$table} WHERE image_id = %d AND vote_type = %s",
            $image_id,
            $vote_type
        ));

        return intval($count);
    }

    /**
     * Get statistic count for an image
     */
    public static function get_stat_count($image_id, $stat_type = 'view') {
        global $wpdb;
        $table = $wpdb->prefix . 'gvw_stats';

        $count = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$table} WHERE image_id = %d AND stat_type = %s",
            $image_id,
            $stat_type
        ));

        return intval($count);
    }

    /**
     * Add a vote (like or love)
     */
    public static function add_vote($image_id, $gallery_id, $vote_type, $user_hash, $ip_address) {
        global $wpdb;
        $table = $wpdb->prefix . 'gvw_votes';

        // Check if user already voted
        $existing = $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM {$table} WHERE image_id = %d AND vote_type = %s AND user_hash = %s",
            $image_id,
            $vote_type,
            $user_hash
        ));

        if ($existing) {
            return false; // Already voted
        }

        $result = $wpdb->insert(
            $table,
            array(
                'image_id' => $image_id,
                'gallery_id' => $gallery_id,
                'vote_type' => $vote_type,
                'user_hash' => $user_hash,
                'ip_address' => $ip_address
            ),
            array('%d', '%d', '%s', '%s', '%s')
        );

        return $result !== false;
    }

    /**
     * Add a statistic (view or download)
     */
    public static function add_stat($image_id, $gallery_id, $stat_type, $user_hash, $ip_address) {
        global $wpdb;
        $table = $wpdb->prefix . 'gvw_stats';

        $result = $wpdb->insert(
            $table,
            array(
                'image_id' => $image_id,
                'gallery_id' => $gallery_id,
                'stat_type' => $stat_type,
                'user_hash' => $user_hash,
                'ip_address' => $ip_address
            ),
            array('%d', '%d', '%s', '%s', '%s')
        );

        return $result !== false;
    }

    /**
     * Check if user has already voted
     */
    public static function has_voted($image_id, $vote_type, $user_hash) {
        global $wpdb;
        $table = $wpdb->prefix . 'gvw_votes';

        $count = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$table} WHERE image_id = %d AND vote_type = %s AND user_hash = %s",
            $image_id,
            $vote_type,
            $user_hash
        ));

        return intval($count) > 0;
    }

    /**
     * Get all stats for an image
     */
    public static function get_image_stats($image_id) {
        return array(
            'likes' => self::get_vote_count($image_id, 'like'),
            'loves' => self::get_vote_count($image_id, 'love'),
            'views' => self::get_stat_count($image_id, 'view'),
            'downloads' => self::get_stat_count($image_id, 'download')
        );
    }

    /**
     * Get images sorted by filter
     */
    public static function get_sorted_images($gallery_id, $filter = 'newest', $limit = -1) {
        global $wpdb;

        $votes_table = $wpdb->prefix . 'gvw_votes';
        $stats_table = $wpdb->prefix . 'gvw_stats';

        switch ($filter) {
            case 'most_liked':
                $sql = $wpdb->prepare(
                    "SELECT image_id, COUNT(*) as count
                    FROM {$votes_table}
                    WHERE gallery_id = %d AND vote_type = 'like'
                    GROUP BY image_id
                    ORDER BY count DESC",
                    $gallery_id
                );
                break;

            case 'most_loved':
                $sql = $wpdb->prepare(
                    "SELECT image_id, COUNT(*) as count
                    FROM {$votes_table}
                    WHERE gallery_id = %d AND vote_type = 'love'
                    GROUP BY image_id
                    ORDER BY count DESC",
                    $gallery_id
                );
                break;

            case 'most_viewed':
                $sql = $wpdb->prepare(
                    "SELECT image_id, COUNT(*) as count
                    FROM {$stats_table}
                    WHERE gallery_id = %d AND stat_type = 'view'
                    GROUP BY image_id
                    ORDER BY count DESC",
                    $gallery_id
                );
                break;

            case 'most_downloaded':
                $sql = $wpdb->prepare(
                    "SELECT image_id, COUNT(*) as count
                    FROM {$stats_table}
                    WHERE gallery_id = %d AND stat_type = 'download'
                    GROUP BY image_id
                    ORDER BY count DESC",
                    $gallery_id
                );
                break;

            default:
                return null;
        }

        if ($limit > 0) {
            $sql .= " LIMIT " . intval($limit);
        }

        return $wpdb->get_results($sql);
    }
}

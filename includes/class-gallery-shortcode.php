<?php
/**
 * Shortcode Handler
 *
 * Handles the [gallery_voting] shortcode
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

class GVW_Shortcode {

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
        add_shortcode('gallery_voting', array($this, 'render_shortcode'));
    }

    /**
     * Render the gallery shortcode
     *
     * Usage: [gallery_voting id="123" filter="most_liked" layout="masonry" columns="3"]
     */
    public function render_shortcode($atts) {
        $atts = shortcode_atts(array(
            'id' => 0,
            'filter' => '',
            'layout' => '',
            'columns' => '',
        ), $atts, 'gallery_voting');

        $gallery_id = intval($atts['id']);

        if (!$gallery_id || get_post_type($gallery_id) !== 'gvw_gallery') {
            return '<p>' . __('Ungültige Galerie ID', 'gallery-voting-wp') . '</p>';
        }

        // Get gallery meta
        $images = get_post_meta($gallery_id, '_gvw_gallery_images', true);
        $layout = $atts['layout'] ?: get_post_meta($gallery_id, '_gvw_gallery_layout', true) ?: 'masonry';
        $columns = $atts['columns'] ?: get_post_meta($gallery_id, '_gvw_gallery_columns', true) ?: '3';

        if (empty($images)) {
            return '<p>' . __('Keine Bilder in dieser Galerie', 'gallery-voting-wp') . '</p>';
        }

        $image_ids = explode(',', $images);
        $image_ids = array_filter($image_ids);

        if (empty($image_ids)) {
            return '<p>' . __('Keine Bilder in dieser Galerie', 'gallery-voting-wp') . '</p>';
        }

        // Apply filter if specified
        if (!empty($atts['filter'])) {
            $sorted = GVW_Database::get_sorted_images($gallery_id, $atts['filter']);
            if ($sorted) {
                $sorted_ids = array();
                foreach ($sorted as $item) {
                    if (in_array($item->image_id, $image_ids)) {
                        $sorted_ids[] = $item->image_id;
                    }
                }
                // Add remaining images that aren't in the sorted list
                foreach ($image_ids as $img_id) {
                    if (!in_array($img_id, $sorted_ids)) {
                        $sorted_ids[] = $img_id;
                    }
                }
                $image_ids = $sorted_ids;
            }
        }

        // Start output buffering
        ob_start();

        // Render gallery
        include GVW_PLUGIN_DIR . 'public/templates/gallery-grid.php';

        return ob_get_clean();
    }
}

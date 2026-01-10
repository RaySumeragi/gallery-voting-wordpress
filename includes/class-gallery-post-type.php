<?php
/**
 * Custom Post Type for Galleries
 *
 * Registers the gallery custom post type
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

class GVW_Post_Type {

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
        add_action('init', array($this, 'register_post_type'));
        add_action('add_meta_boxes', array($this, 'add_meta_boxes'));
        add_action('save_post_gvw_gallery', array($this, 'save_gallery_meta'), 10, 2);

        // Also hook into generic save_post as fallback
        add_action('save_post', array($this, 'save_gallery_meta_fallback'), 10, 2);

        // Add admin notices
        add_action('admin_notices', array($this, 'show_save_notices'));
    }

    /**
     * Register Gallery Post Type
     */
    public static function register_post_type() {
        $labels = array(
            'name'                  => __('Galerien', 'gallery-voting-wp'),
            'singular_name'         => __('Galerie', 'gallery-voting-wp'),
            'menu_name'             => __('Galerien', 'gallery-voting-wp'),
            'add_new'               => __('Neue hinzufügen', 'gallery-voting-wp'),
            'add_new_item'          => __('Neue Galerie hinzufügen', 'gallery-voting-wp'),
            'edit_item'             => __('Galerie bearbeiten', 'gallery-voting-wp'),
            'new_item'              => __('Neue Galerie', 'gallery-voting-wp'),
            'view_item'             => __('Galerie ansehen', 'gallery-voting-wp'),
            'search_items'          => __('Galerien durchsuchen', 'gallery-voting-wp'),
            'not_found'             => __('Keine Galerien gefunden', 'gallery-voting-wp'),
            'not_found_in_trash'    => __('Keine Galerien im Papierkorb gefunden', 'gallery-voting-wp'),
            'all_items'             => __('Alle Galerien', 'gallery-voting-wp'),
        );

        $args = array(
            'labels'                => $labels,
            'public'                => true,
            'publicly_queryable'    => true,
            'show_ui'               => true,
            'show_in_menu'          => true,
            'query_var'             => true,
            'rewrite'               => array('slug' => 'galerie'),
            'capability_type'       => 'post',
            'has_archive'           => true,
            'hierarchical'          => false,
            'menu_position'         => 20,
            'menu_icon'             => 'dashicons-images-alt2',
            'supports'              => array('title', 'editor'),
            'show_in_rest'          => true,
        );

        register_post_type('gvw_gallery', $args);
    }

    /**
     * Add meta boxes
     */
    public function add_meta_boxes() {
        add_meta_box(
            'gvw_gallery_images',
            __('Galerie Bilder', 'gallery-voting-wp'),
            array($this, 'render_gallery_images_metabox'),
            'gvw_gallery',
            'normal',
            'high'
        );

        add_meta_box(
            'gvw_gallery_settings',
            __('Galerie Einstellungen', 'gallery-voting-wp'),
            array($this, 'render_gallery_settings_metabox'),
            'gvw_gallery',
            'side',
            'default'
        );

        add_meta_box(
            'gvw_gallery_shortcode',
            __('Shortcode', 'gallery-voting-wp'),
            array($this, 'render_shortcode_metabox'),
            'gvw_gallery',
            'side',
            'default'
        );
    }

    /**
     * Render gallery images metabox
     */
    public function render_gallery_images_metabox($post) {
        wp_nonce_field('gvw_gallery_meta', 'gvw_gallery_meta_nonce');

        $images = get_post_meta($post->ID, '_gvw_gallery_images', true);
        $image_ids = $images ? explode(',', $images) : array();

        // Debug output
        echo '<!-- DEBUG: Post ID: ' . $post->ID . ' -->';
        echo '<!-- DEBUG: Saved images meta: ' . esc_attr($images) . ' -->';
        ?>
        <div class="gvw-gallery-images-container">
            <p style="background: #f0f0f1; padding: 10px; border-left: 4px solid #2271b1; margin-bottom: 15px;">
                <strong>Debug Info:</strong><br>
                Post ID: <?php echo $post->ID; ?><br>
                Gespeicherte Bilder: <code><?php echo $images ? $images : '(leer)'; ?></code><br>
                Anzahl Bilder: <?php echo count(array_filter($image_ids)); ?>
            </p>
            <div class="gvw-gallery-images-list">
                <?php
                if (!empty($image_ids)) {
                    foreach ($image_ids as $image_id) {
                        if (empty($image_id)) continue;
                        $image_url = wp_get_attachment_image_src($image_id, 'thumbnail');
                        if ($image_url) {
                            echo '<div class="gvw-gallery-image" data-id="' . esc_attr($image_id) . '">';
                            echo '<img src="' . esc_url($image_url[0]) . '" />';
                            echo '<button type="button" class="gvw-remove-image" title="Entfernen">&times;</button>';
                            echo '</div>';
                        }
                    }
                }
                ?>
            </div>
            <p style="margin-top: 10px; font-size: 11px; color: #666;">
                Hidden Input Wert: <code id="gvw_debug_value"><?php echo esc_attr($images); ?></code>
            </p>
            <input type="hidden" id="gvw_gallery_images" name="gvw_gallery_images" value="<?php echo esc_attr($images); ?>" />
            <button type="button" class="button button-primary gvw-add-images">
                <?php _e('Bilder hinzufügen', 'gallery-voting-wp'); ?>
            </button>
        </div>
        <style>
            .gvw-gallery-images-list {
                display: grid;
                grid-template-columns: repeat(auto-fill, minmax(120px, 1fr));
                gap: 10px;
                margin-bottom: 15px;
                min-height: 60px;
                border: 2px dashed #ddd;
                padding: 10px;
                border-radius: 4px;
            }
            .gvw-gallery-image {
                position: relative;
                cursor: move;
                border: 2px solid #ddd;
                border-radius: 4px;
                overflow: hidden;
                aspect-ratio: 1;
            }
            .gvw-gallery-image img {
                width: 100%;
                height: 100%;
                object-fit: cover;
            }
            .gvw-remove-image {
                position: absolute;
                top: 5px;
                right: 5px;
                background: rgba(255, 0, 0, 0.8);
                color: white;
                border: none;
                border-radius: 50%;
                width: 25px;
                height: 25px;
                cursor: pointer;
                font-size: 18px;
                line-height: 1;
                padding: 0;
            }
            .gvw-remove-image:hover {
                background: rgba(255, 0, 0, 1);
            }
        </style>
        <?php
    }

    /**
     * Render gallery settings metabox
     */
    public function render_gallery_settings_metabox($post) {
        $layout = get_post_meta($post->ID, '_gvw_gallery_layout', true) ?: '3x3';
        $columns = get_post_meta($post->ID, '_gvw_gallery_columns', true) ?: '3';
        ?>
        <p>
            <label for="gvw_gallery_layout"><strong><?php _e('Layout', 'gallery-voting-wp'); ?></strong></label><br>
            <select id="gvw_gallery_layout" name="gvw_gallery_layout" style="width: 100%;">
                <option value="masonry" <?php selected($layout, 'masonry'); ?>><?php _e('Masonry (Responsive)', 'gallery-voting-wp'); ?></option>
                <option value="grid" <?php selected($layout, 'grid'); ?>><?php _e('Grid (Gleichmäßig)', 'gallery-voting-wp'); ?></option>
            </select>
        </p>
        <p>
            <label for="gvw_gallery_columns"><strong><?php _e('Spalten', 'gallery-voting-wp'); ?></strong></label><br>
            <select id="gvw_gallery_columns" name="gvw_gallery_columns" style="width: 100%;">
                <option value="2" <?php selected($columns, '2'); ?>>2</option>
                <option value="3" <?php selected($columns, '3'); ?>>3</option>
                <option value="4" <?php selected($columns, '4'); ?>>4</option>
                <option value="5" <?php selected($columns, '5'); ?>>5</option>
                <option value="6" <?php selected($columns, '6'); ?>>6</option>
            </select>
        </p>
        <?php
    }

    /**
     * Render shortcode metabox
     */
    public function render_shortcode_metabox($post) {
        if ($post->post_status === 'publish') {
            ?>
            <p><strong><?php _e('Standard Shortcode:', 'gallery-voting-wp'); ?></strong></p>
            <input type="text" readonly value='[gallery_voting id="<?php echo $post->ID; ?>"]' onclick="this.select();" style="width: 100%; font-family: monospace;" />

            <p style="margin-top: 15px;"><strong><?php _e('Mit Filter:', 'gallery-voting-wp'); ?></strong></p>
            <input type="text" readonly value='[gallery_voting id="<?php echo $post->ID; ?>" filter="most_liked"]' onclick="this.select();" style="width: 100%; font-family: monospace; font-size: 11px;" />

            <p style="margin-top: 10px; font-size: 12px; color: #666;">
                <?php _e('Filter: most_liked, most_loved, most_viewed, most_downloaded', 'gallery-voting-wp'); ?>
            </p>
            <?php
        } else {
            echo '<p>' . __('Veröffentlichen Sie die Galerie, um den Shortcode zu erhalten.', 'gallery-voting-wp') . '</p>';
        }
    }

    /**
     * Save gallery meta
     */
    public function save_gallery_meta($post_id, $post) {
        // Debug logging (can be removed in production)
        error_log('GVW: save_gallery_meta called for post_id: ' . $post_id);

        // Verify nonce
        if (!isset($_POST['gvw_gallery_meta_nonce'])) {
            error_log('GVW: Nonce not set');
            return;
        }

        if (!wp_verify_nonce($_POST['gvw_gallery_meta_nonce'], 'gvw_gallery_meta')) {
            error_log('GVW: Nonce verification failed');
            return;
        }

        // Check autosave
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            error_log('GVW: Autosave, skipping');
            return;
        }

        // Check permissions
        if (!current_user_can('edit_post', $post_id)) {
            error_log('GVW: User cannot edit post');
            return;
        }

        // Check if this is a revision
        if (wp_is_post_revision($post_id)) {
            error_log('GVW: Post is revision, skipping');
            return;
        }

        // Save gallery images (allow empty values)
        if (isset($_POST['gvw_gallery_images'])) {
            $images = sanitize_text_field($_POST['gvw_gallery_images']);
            update_post_meta($post_id, '_gvw_gallery_images', $images);
            error_log('GVW: Saved images: ' . $images);
        } else {
            error_log('GVW: No images field in POST');
        }

        // Save layout
        if (isset($_POST['gvw_gallery_layout'])) {
            $layout = sanitize_text_field($_POST['gvw_gallery_layout']);
            update_post_meta($post_id, '_gvw_gallery_layout', $layout);
            error_log('GVW: Saved layout: ' . $layout);
        }

        // Save columns
        if (isset($_POST['gvw_gallery_columns'])) {
            $columns = sanitize_text_field($_POST['gvw_gallery_columns']);
            update_post_meta($post_id, '_gvw_gallery_columns', $columns);
            error_log('GVW: Saved columns: ' . $columns);
        }

        error_log('GVW: save_gallery_meta completed successfully');
    }

    /**
     * Fallback save function
     */
    public function save_gallery_meta_fallback($post_id, $post) {
        // Only process for gvw_gallery post type
        if (!isset($post->post_type) || $post->post_type !== 'gvw_gallery') {
            return;
        }

        error_log('GVW: save_gallery_meta_fallback called for post_id: ' . $post_id);

        // Call the main save function
        $this->save_gallery_meta($post_id, $post);
    }

    /**
     * Show admin notices
     */
    public function show_save_notices() {
        global $post, $pagenow;

        if ($pagenow !== 'post.php' || !isset($post) || $post->post_type !== 'gvw_gallery') {
            return;
        }

        if (isset($_GET['message']) && $_GET['message'] == 1) {
            $images = get_post_meta($post->ID, '_gvw_gallery_images', true);
            $count = $images ? count(array_filter(explode(',', $images))) : 0;

            echo '<div class="notice notice-info is-dismissible">';
            echo '<p><strong>Gallery Voting Info:</strong> ' . $count . ' Bilder gespeichert.</p>';
            echo '</div>';
        }
    }
}

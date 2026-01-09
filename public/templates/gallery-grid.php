<?php
/**
 * Gallery Grid Template
 *
 * Displays the gallery grid with voting and interaction buttons
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}
?>

<div class="gvw-gallery-container" data-gallery-id="<?php echo esc_attr($gallery_id); ?>" data-layout="<?php echo esc_attr($layout); ?>" data-columns="<?php echo esc_attr($columns); ?>">

    <div class="gvw-gallery-grid gvw-layout-<?php echo esc_attr($layout); ?>" data-columns="<?php echo esc_attr($columns); ?>">

        <?php foreach ($image_ids as $image_id):
            $image_id = intval($image_id);
            if (!$image_id) continue;

            $image_url = wp_get_attachment_image_url($image_id, 'large');
            $image_full_url = wp_get_attachment_image_url($image_id, 'full');
            $image_thumb_url = wp_get_attachment_image_url($image_id, 'medium');

            if (!$image_url) continue;

            $image_meta = wp_get_attachment_metadata($image_id);
            $width = isset($image_meta['width']) ? $image_meta['width'] : 1;
            $height = isset($image_meta['height']) ? $image_meta['height'] : 1;
            $aspect_ratio = $height / $width;

            // Get statistics
            $stats = GVW_Database::get_image_stats($image_id);
        ?>

        <div class="gvw-gallery-item" data-image-id="<?php echo esc_attr($image_id); ?>" style="aspect-ratio: <?php echo esc_attr($width . '/' . $height); ?>">

            <!-- Image -->
            <div class="gvw-image-wrapper">
                <img src="<?php echo esc_url($image_thumb_url); ?>"
                     data-full="<?php echo esc_url($image_full_url); ?>"
                     alt="<?php echo esc_attr(get_the_title($image_id)); ?>"
                     loading="lazy">
            </div>

            <!-- Overlay with buttons -->
            <div class="gvw-overlay">

                <!-- Top left: SPLASH badge (paint by numbers category) -->
                <div class="gvw-badge">
                    <span class="gvw-badge-text">SPLASH</span>
                </div>

                <!-- Top right: Like and Love buttons -->
                <div class="gvw-vote-buttons">
                    <button class="gvw-vote-btn gvw-vote-like"
                            data-vote-type="like"
                            data-image-id="<?php echo esc_attr($image_id); ?>"
                            data-gallery-id="<?php echo esc_attr($gallery_id); ?>"
                            title="<?php _e('Like', 'gallery-voting-wp'); ?>">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M14 9V5a3 3 0 0 0-3-3l-4 9v11h11.28a2 2 0 0 0 2-1.7l1.38-9a2 2 0 0 0-2-2.3zM7 22H4a2 2 0 0 1-2-2v-7a2 2 0 0 1 2-2h3"/>
                        </svg>
                        <span class="gvw-vote-count"><?php echo intval($stats['likes']); ?></span>
                    </button>

                    <button class="gvw-vote-btn gvw-vote-love"
                            data-vote-type="love"
                            data-image-id="<?php echo esc_attr($image_id); ?>"
                            data-gallery-id="<?php echo esc_attr($gallery_id); ?>"
                            title="<?php _e('Love', 'gallery-voting-wp'); ?>">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="currentColor">
                            <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/>
                        </svg>
                        <span class="gvw-vote-count"><?php echo intval($stats['loves']); ?></span>
                    </button>
                </div>

                <!-- Bottom right: View and Download buttons -->
                <div class="gvw-action-buttons">
                    <button class="gvw-action-btn gvw-btn-view"
                            data-image-id="<?php echo esc_attr($image_id); ?>"
                            data-gallery-id="<?php echo esc_attr($gallery_id); ?>"
                            data-image-url="<?php echo esc_url($image_full_url); ?>"
                            title="<?php _e('Ansehen', 'gallery-voting-wp'); ?>">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                            <circle cx="12" cy="12" r="3"/>
                        </svg>
                    </button>

                    <button class="gvw-action-btn gvw-btn-download"
                            data-image-id="<?php echo esc_attr($image_id); ?>"
                            data-gallery-id="<?php echo esc_attr($gallery_id); ?>"
                            data-image-url="<?php echo esc_url($image_full_url); ?>"
                            title="<?php _e('Download', 'gallery-voting-wp'); ?>">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                            <polyline points="7 10 12 15 17 10"/>
                            <line x1="12" y1="15" x2="12" y2="3"/>
                        </svg>
                    </button>
                </div>

                <!-- Paint by numbers color palette (decorative) -->
                <div class="gvw-color-palette">
                    <?php
                    // Generate random colors for paint by numbers effect
                    $palette_colors = array('#FF6B6B', '#4ECDC4', '#45B7D1', '#FFA07A', '#98D8C8', '#F7DC6F', '#BB8FCE', '#85C1E2', '#F8B739', '#52B788', '#E74C3C', '#3498DB');
                    $num_colors = rand(8, 12);
                    for ($i = 1; $i <= $num_colors; $i++):
                        $color = $palette_colors[array_rand($palette_colors)];
                    ?>
                        <div class="gvw-palette-color" style="background-color: <?php echo $color; ?>">
                            <span><?php echo $i; ?></span>
                        </div>
                    <?php endfor; ?>
                </div>

            </div>

        </div>

        <?php endforeach; ?>

    </div>

</div>

<!-- Lightbox -->
<div class="gvw-lightbox" id="gvw-lightbox">
    <div class="gvw-lightbox-overlay"></div>
    <div class="gvw-lightbox-content">
        <button class="gvw-lightbox-close">&times;</button>
        <img src="" alt="" class="gvw-lightbox-image">
        <div class="gvw-lightbox-controls">
            <button class="gvw-lightbox-download">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                    <polyline points="7 10 12 15 17 10"/>
                    <line x1="12" y1="15" x2="12" y2="3"/>
                </svg>
                <?php _e('Download', 'gallery-voting-wp'); ?>
            </button>
        </div>
    </div>
</div>

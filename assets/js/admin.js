/**
 * Gallery Voting WordPress - Admin JavaScript
 */

(function($) {
    'use strict';

    $(document).ready(function() {

        // WordPress Media Uploader
        let mediaUploader;

        $('.gvw-add-images').on('click', function(e) {
            e.preventDefault();

            // If the uploader object has already been created, reopen the dialog
            if (mediaUploader) {
                mediaUploader.open();
                return;
            }

            // Create the media uploader
            mediaUploader = wp.media({
                title: gvwAdmin.selectImages,
                button: {
                    text: gvwAdmin.useImages
                },
                multiple: true,
                library: {
                    type: 'image'
                }
            });

            // When images are selected
            mediaUploader.on('select', function() {
                const selection = mediaUploader.state().get('selection');
                const imageIds = [];
                const $imagesList = $('.gvw-gallery-images-list');

                selection.map(function(attachment) {
                    attachment = attachment.toJSON();
                    imageIds.push(attachment.id);

                    // Add image to the list
                    const imageHtml = `
                        <div class="gvw-gallery-image" data-id="${attachment.id}">
                            <img src="${attachment.sizes.thumbnail ? attachment.sizes.thumbnail.url : attachment.url}" />
                            <button type="button" class="gvw-remove-image" title="Entfernen">&times;</button>
                        </div>
                    `;
                    $imagesList.append(imageHtml);
                });

                // Update hidden input
                updateImageIds();
            });

            // Open the uploader dialog
            mediaUploader.open();
        });

        // Remove image
        $(document).on('click', '.gvw-remove-image', function(e) {
            e.preventDefault();
            $(this).closest('.gvw-gallery-image').fadeOut(300, function() {
                $(this).remove();
                updateImageIds();
            });
        });

        // Make images sortable
        $('.gvw-gallery-images-list').sortable({
            items: '.gvw-gallery-image',
            cursor: 'move',
            placeholder: 'ui-sortable-placeholder',
            update: function() {
                updateImageIds();
            }
        });

        // Update hidden input with image IDs
        function updateImageIds() {
            const imageIds = [];
            $('.gvw-gallery-image').each(function() {
                imageIds.push($(this).data('id'));
            });
            $('#gvw_gallery_images').val(imageIds.join(','));
        }

        // Shortcode copy functionality
        $('#gvw_gallery_shortcode input[type="text"]').on('click', function() {
            $(this).select();

            // Try to copy to clipboard
            try {
                document.execCommand('copy');
                showNotice('Shortcode in Zwischenablage kopiert!', 'success');
            } catch (err) {
                console.log('Copy failed:', err);
            }
        });

        // Show admin notice
        function showNotice(message, type) {
            const noticeClass = type === 'success' ? 'notice-success' : 'notice-error';
            const $notice = $('<div class="notice ' + noticeClass + ' is-dismissible"><p>' + message + '</p></div>');

            $('.wrap h1').after($notice);

            setTimeout(function() {
                $notice.fadeOut(300, function() {
                    $(this).remove();
                });
            }, 3000);
        }

    });

})(jQuery);

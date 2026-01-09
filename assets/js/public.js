/**
 * Gallery Voting WordPress - Public JavaScript
 */

(function($) {
    'use strict';

    $(document).ready(function() {

        // Initialize Masonry layout
        function initMasonry() {
            $('.gvw-gallery-grid[data-layout="masonry"]').each(function() {
                const $grid = $(this);

                // Wait for images to load
                $grid.imagesLoaded(function() {
                    $grid.masonry({
                        itemSelector: '.gvw-gallery-item',
                        columnWidth: '.gvw-gallery-item',
                        percentPosition: true,
                        gutter: 20
                    });
                });
            });
        }

        // Initialize masonry if using that layout
        if (typeof $.fn.imagesLoaded !== 'undefined' && typeof $.fn.masonry !== 'undefined') {
            initMasonry();
        } else {
            // Fallback: just use CSS grid (already defined in CSS)
            console.log('Masonry or imagesLoaded not available, using CSS Grid');
        }

        // Cookie functions for tracking votes
        function setCookie(name, value, days) {
            const expires = new Date();
            expires.setTime(expires.getTime() + (days * 24 * 60 * 60 * 1000));
            document.cookie = name + '=' + value + ';expires=' + expires.toUTCString() + ';path=/';
        }

        function getCookie(name) {
            const nameEQ = name + '=';
            const ca = document.cookie.split(';');
            for (let i = 0; i < ca.length; i++) {
                let c = ca[i];
                while (c.charAt(0) === ' ') c = c.substring(1, c.length);
                if (c.indexOf(nameEQ) === 0) return c.substring(nameEQ.length, c.length);
            }
            return null;
        }

        function hasVoted(imageId, voteType) {
            const cookieName = 'gvw_vote_' + imageId + '_' + voteType;
            return getCookie(cookieName) !== null;
        }

        function markAsVoted(imageId, voteType) {
            const cookieName = 'gvw_vote_' + imageId + '_' + voteType;
            setCookie(cookieName, '1', 365);
        }

        // Check voted status on page load
        $('.gvw-vote-btn').each(function() {
            const $btn = $(this);
            const imageId = $btn.data('image-id');
            const voteType = $btn.data('vote-type');

            if (hasVoted(imageId, voteType)) {
                $btn.addClass('voted').prop('disabled', true);
            }
        });

        // Handle vote button clicks
        $('.gvw-vote-btn').on('click', function(e) {
            e.stopPropagation();
            const $btn = $(this);
            const imageId = $btn.data('image-id');
            const galleryId = $btn.data('gallery-id');
            const voteType = $btn.data('vote-type');

            // Check if already voted
            if (hasVoted(imageId, voteType)) {
                showMessage($btn, gvwPublic.strings.alreadyVoted, 'error');
                return;
            }

            // Disable button
            $btn.prop('disabled', true).addClass('gvw-loading');

            // Send AJAX request
            $.ajax({
                url: gvwPublic.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'gvw_vote',
                    nonce: gvwPublic.nonce,
                    image_id: imageId,
                    gallery_id: galleryId,
                    vote_type: voteType
                },
                success: function(response) {
                    if (response.success) {
                        // Update count
                        $btn.find('.gvw-vote-count').text(response.data.count);

                        // Mark as voted
                        $btn.addClass('voted success');
                        markAsVoted(imageId, voteType);

                        // Show success message
                        showMessage($btn, gvwPublic.strings.voteThanks, 'success');

                        // Remove success animation class after animation
                        setTimeout(function() {
                            $btn.removeClass('success');
                        }, 500);
                    } else {
                        $btn.prop('disabled', false);
                        showMessage($btn, response.data.message || gvwPublic.strings.error, 'error');
                    }
                },
                error: function() {
                    $btn.prop('disabled', false);
                    showMessage($btn, gvwPublic.strings.error, 'error');
                },
                complete: function() {
                    $btn.removeClass('gvw-loading');
                }
            });
        });

        // Handle view button clicks (opens lightbox)
        $('.gvw-btn-view').on('click', function(e) {
            e.stopPropagation();
            const $btn = $(this);
            const imageId = $btn.data('image-id');
            const galleryId = $btn.data('gallery-id');
            const imageUrl = $btn.data('image-url');

            // Open lightbox
            openLightbox(imageUrl, imageId, galleryId);

            // Track view
            trackStat(imageId, galleryId, 'view');
        });

        // Handle download button clicks
        $(document).on('click', '.gvw-btn-download, .gvw-lightbox-download', function(e) {
            e.stopPropagation();
            const $btn = $(this);
            let imageId, galleryId, imageUrl;

            if ($btn.hasClass('gvw-lightbox-download')) {
                imageId = $('#gvw-lightbox').data('image-id');
                galleryId = $('#gvw-lightbox').data('gallery-id');
                imageUrl = $('.gvw-lightbox-image').attr('src');
            } else {
                imageId = $btn.data('image-id');
                galleryId = $btn.data('gallery-id');
                imageUrl = $btn.data('image-url');
            }

            // Download image
            downloadImage(imageUrl);

            // Track download
            trackStat(imageId, galleryId, 'download');
        });

        // Track statistics (views/downloads)
        function trackStat(imageId, galleryId, statType) {
            $.ajax({
                url: gvwPublic.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'gvw_track_' + statType,
                    nonce: gvwPublic.nonce,
                    image_id: imageId,
                    gallery_id: galleryId
                },
                success: function(response) {
                    console.log(statType + ' tracked:', response);
                },
                error: function(xhr, status, error) {
                    console.error('Tracking error:', error);
                }
            });
        }

        // Download image function
        function downloadImage(url) {
            const link = document.createElement('a');
            link.href = url;
            link.download = url.substring(url.lastIndexOf('/') + 1);
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
        }

        // Lightbox functions
        function openLightbox(imageUrl, imageId, galleryId) {
            const $lightbox = $('#gvw-lightbox');
            $lightbox.find('.gvw-lightbox-image').attr('src', imageUrl);
            $lightbox.data('image-id', imageId);
            $lightbox.data('gallery-id', galleryId);
            $lightbox.addClass('active');
            $('body').css('overflow', 'hidden');
        }

        function closeLightbox() {
            const $lightbox = $('#gvw-lightbox');
            $lightbox.removeClass('active');
            $('body').css('overflow', '');
        }

        // Close lightbox on click
        $('.gvw-lightbox-close, .gvw-lightbox-overlay').on('click', function() {
            closeLightbox();
        });

        // Close lightbox on ESC key
        $(document).on('keydown', function(e) {
            if (e.key === 'Escape' && $('#gvw-lightbox').hasClass('active')) {
                closeLightbox();
            }
        });

        // Prevent lightbox content click from closing
        $('.gvw-lightbox-content').on('click', function(e) {
            e.stopPropagation();
        });

        // Show message tooltip
        function showMessage($element, message, type) {
            const $message = $('<div class="gvw-message gvw-message-' + type + '">' + message + '</div>');

            $message.css({
                position: 'absolute',
                top: '-40px',
                left: '50%',
                transform: 'translateX(-50%)',
                background: type === 'success' ? '#16a34a' : '#dc2626',
                color: 'white',
                padding: '8px 12px',
                borderRadius: '4px',
                fontSize: '12px',
                whiteSpace: 'nowrap',
                zIndex: 1000,
                boxShadow: '0 2px 4px rgba(0,0,0,0.2)',
                opacity: 0,
                transition: 'opacity 0.3s ease'
            });

            $element.css('position', 'relative').append($message);

            setTimeout(function() {
                $message.css('opacity', 1);
            }, 10);

            setTimeout(function() {
                $message.css('opacity', 0);
                setTimeout(function() {
                    $message.remove();
                }, 300);
            }, 2000);
        }

        // Make gallery item clickable (opens lightbox)
        $('.gvw-gallery-item').on('click', function(e) {
            // Don't trigger if clicking on buttons
            if ($(e.target).closest('.gvw-vote-btn, .gvw-action-btn').length) {
                return;
            }

            $(this).find('.gvw-btn-view').trigger('click');
        });

    });

    // Load imagesLoaded plugin if not available
    if (typeof $.fn.imagesLoaded === 'undefined') {
        // Simple fallback for imagesLoaded
        $.fn.imagesLoaded = function(callback) {
            const $images = this.find('img');
            let loadedCount = 0;
            const totalImages = $images.length;

            if (totalImages === 0) {
                callback.call(this);
                return this;
            }

            $images.each(function() {
                const img = this;
                if (img.complete) {
                    loadedCount++;
                    if (loadedCount === totalImages) {
                        callback.call(this);
                    }
                } else {
                    $(img).on('load error', function() {
                        loadedCount++;
                        if (loadedCount === totalImages) {
                            callback.call(this);
                        }
                    });
                }
            });

            return this;
        };
    }

})(jQuery);

( function( $, window ) {
    'use strict';

    function mediaAvailable( $button ) {
        var $row = $button.closest( '.form-row, .form-field' );
        $row.find( '.masvideos-media-error' ).remove();

        if ( window.wp && typeof window.wp.media === 'function' ) {
            return true;
        }

        var params = window.masvideos_edit_video_params || {};
        $( '<span class="masvideos-media-error" role="alert"></span>' )
            .text( params.media_unavailable || 'The media uploader is unavailable. Refresh the page and try again.' )
            .insertAfter( $button );
        return false;
    }

    $( document ).ready( function() {
        /*===================================================================================*/
        /*  MasVideos Select2
        /*===================================================================================*/
        if ( $.fn.selectWoo ) {
            $( '.masvideos-select2' ).selectWoo();
            $( '.masvideos-select2-tags' ).selectWoo( { tags: true } );
        }
    } );

    // Uploading Image
    if ( ! $('.upload_image_id').val() ) {
        $('.masvideos_remove_image_button').hide();
    }

    $(document).on( 'click', '.masvideos_upload_image_button', function( event ){
        var $this = $(this);
        var $container = $this.closest('.form-row, .form-field');
        var file_frame;

        event.preventDefault();

        if ( ! mediaAvailable( $this ) ) {
            return;
        }

        // Create the media frame.
        file_frame = wp.media({
            title: 'Choose an image',
            button: {
                text: 'Use image',
            },
            library: {
                type: [ 'image' ],
            },
            multiple: false
        });

        // When an image is selected, run a callback.
        file_frame.on( 'select', function() {
            var attachment = file_frame.state().get('selection').first().toJSON();

            $container.find('.upload_image_id').val( attachment.id );
            $container.find('img.upload_image_preview').attr('src', attachment.url );
            $container.find('.masvideos_remove_image_button').show();
            $this.closest( '.widget-inside' ).find( '.widget-control-save' ).prop( 'disabled', false );
        });

        // Finally, open the modal.
        file_frame.open();
    });

    //Remove Image
    $(document).on( 'click', '.masvideos_remove_image_button', function( event ){
        var $this = $(this);
        var $container = $this.closest('.form-row, .form-field');

        $container.find('img.upload_image_preview').attr('src', $container.find('img.upload_image_preview').data('placeholder-src'));
        $container.find('.upload_image_id').val('');
        $container.find('.masvideos_remove_image_button').hide();
        $this.closest( '.widget-inside' ).find( '.widget-control-save' ).prop( 'disabled', false );

        return false;
    });

    // Video Gallery file uploads.
    var video_gallery_frame;
    var $image_gallery_ids = $( '#video_image_gallery' );
    var $video_images    = $( '.video_images_container' ).find( 'ul.video_images' );

    $( '.add_video_images' ).on( 'click', 'a', function( event ) {
        var $el = $( this );

        event.preventDefault();

        if ( ! mediaAvailable( $el ) ) {
            return;
        }

        // If the media frame already exists, reopen it.
        if ( video_gallery_frame ) {
            video_gallery_frame.open();
            return;
        }

        // Create the media frame.
        video_gallery_frame = wp.media({
            // Set the title of the modal.
            title: $el.data( 'choose' ),
            button: {
                text: $el.data( 'update' )
            },
            library: {
                type: [ 'image' ],
            },
            multiple: true
        });

        // When an image is selected, run a callback.
        video_gallery_frame.on( 'select', function() {
            var selection = video_gallery_frame.state().get( 'selection' );
            var attachment_ids = $image_gallery_ids.val();

            selection.map( function( attachment ) {
                var attachment = attachment.toJSON();

                if ( attachment.id ) {
                    attachment_ids   = attachment_ids ? attachment_ids + ',' + attachment.id : attachment.id;
                    var attachment_image = attachment.sizes && attachment.sizes.thumbnail ? attachment.sizes.thumbnail.url : attachment.url;

                    $video_images.append( '<li class="image" data-attachment_id="' + attachment.id + '"><img src="' + attachment_image + '" /><ul class="actions"><li><a href="#" class="delete" title="' + $el.data('delete') + '">' + $el.data('text') + '</a></li></ul></li>' );
                }
            });

            $image_gallery_ids.val( attachment_ids );
        });

        // Finally, open the modal.
        video_gallery_frame.open();
    });

    // Video Gallery Image ordering.
    if ( $video_images.length && $.fn.sortable ) {
        $video_images.sortable({
            items: 'li.image',
            cursor: 'move',
            scrollSensitivity: 40,
            forcePlaceholderSize: true,
            forceHelperSize: false,
            helper: 'clone',
            opacity: 0.65,
            placeholder: 'masvideos-metabox-sortable-placeholder',
            start: function( event, ui ) {
                ui.item.css( 'background-color', '#f6f6f6' );
            },
            stop: function( event, ui ) {
                ui.item.removeAttr( 'style' );
            },
            update: function() {
                var attachment_ids = '';

                $( '.video_images_container' ).find( 'ul li.image' ).css( 'cursor', 'default' ).each( function() {
                    var attachment_id = $( this ).attr( 'data-attachment_id' );
                    attachment_ids = attachment_ids + attachment_id + ',';
                });

                $image_gallery_ids.val( attachment_ids );
            }
        });
    }

    // Remove Video Gallery Images.
    $( '.video_images_container' ).on( 'click', 'a.delete', function() {
        $( this ).closest( 'li.image' ).remove();

        var attachment_ids = '';

        $( '.video_images_container' ).find( 'ul li.image' ).css( 'cursor', 'default' ).each( function() {
            var attachment_id = $( this ).attr( 'data-attachment_id' );
            attachment_ids = attachment_ids + attachment_id + ',';
        });

        $image_gallery_ids.val( attachment_ids );

        // Remove any lingering tooltips.
        $( '#tiptip_holder' ).removeAttr( 'style' );
        $( '#tiptip_arrow' ).removeAttr( 'style' );

        return false;
    });

    // Uploading Video
    if ( ! $('.upload_video_id').val() ) {
        $('.masvideos_remove_video_button').hide();
    }

    $(document).on( 'click', '.masvideos_upload_video_button', function( event ){
        var $this = $(this);
        var $container = $this.closest('.form-row, .form-field');
        var file_frame;

        event.preventDefault();

        if ( ! mediaAvailable( $this ) ) {
            return;
        }

        // Create the media frame.
        file_frame = wp.media({
            title: 'Choose a video',
            button: {
                text: 'Use video',
            },
            library: {
                type: [ 'video' ],
            },
            multiple: false
        });

        // When a video is selected, run a callback.
        file_frame.on( 'select', function() {
            var attachment = file_frame.state().get('selection').first().toJSON();
            var $uploadInput = $container.find('.upload_video_id');

            $uploadInput.val( attachment.id );
            $container.find('div.wp-video').remove();
            if ( attachment.url ) {
                var $preview = $('<div class="wp-video"></div>').append(
                    $('<video controls="controls" preload="metadata" style="max-width:100%;"></video>').append(
                        $('<source>').attr('src', attachment.url)
                    )
                );
                $preview.insertBefore( $uploadInput );
            }
            $container.find('.masvideos_remove_video_button').show();
            $this.closest( '.widget-inside' ).find( '.widget-control-save' ).prop( 'disabled', false );
        });

        // Finally, open the modal.
        file_frame.open();
    });

    // Remove Video
    $(document).on( 'click', '.masvideos_remove_video_button', function( event ){
        var $this = $(this);
        var $container = $this.closest('.form-row, .form-field');

        $container.find('div.wp-video').remove();
        $container.find('.upload_video_id').val('');
        $container.find('.masvideos_remove_video_button').hide();
        $this.closest( '.widget-inside' ).find( '.widget-control-save' ).prop( 'disabled', false );

        return false;
    });

    // Upload Video Choice
    $( '.edit-video-form #video_choice' ).on( 'change', function() {
        var shortcode_select = $(this).val(),
            $masvideos_wp_shortcode = $(this).parents( '.edit-video-form' );

        $masvideos_wp_shortcode.find( '.form-field.hide, .form-field[class*="show_if_"]' ).hide();
        $masvideos_wp_shortcode.find( '.show_if_' + shortcode_select ).show();
    }).change();

} ) ( jQuery, window ) ;
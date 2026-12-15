<?php
/**
 * Admin View: Fetch YouTube data
 *
 * @package MasVideos/Admin
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
?>
<div class="wrap">
    <form class="masvideos-youtube-form-content masvideos-youtube-fetch-data" enctype="multipart/form-data" method="post">
        <header>
            <h2><?php esc_html_e( 'Fetch YouTube Data API', 'masvideos' ); ?></h2>
            <p><?php esc_html_e( 'This tool allows you to fetch video data from YouTube and import it into MAS Videos.', 'masvideos' ); ?></p>
        </header>
        <?php if ( empty( $api_key ) ) : ?>
            <div class="notice notice-warning inline">
                <p>
                    <?php
                    echo wp_kses_post(
                        sprintf(
                            /* translators: %s: Customizer URL */
                            __( 'YouTube API Key is not configured. Please add it under <a href="%s">Appearance &rarr; Customize &rarr; MAS Videos &rarr; General</a>.', 'masvideos' ),
                            esc_url( admin_url( 'customize.php' ) )
                        )
                    );
                    ?>
                </p>
            </div>
        <?php endif; ?>
        <?php $this->output_errors(); ?>
        <section>
            <div class="options_group">
                <p class="form-field masvideos-youtube-type_field">
                    <label for="masvideos-youtube-type"><?php esc_html_e( 'Type:', 'masvideos' ); ?></label>
                    <?php if ( ! empty( $type_options ) ) : ?>
                        <select id="masvideos-youtube-type" name="masvideos-youtube-type" class="show_hide_select">
                            <?php foreach ( $type_options as $key => $value ) : ?>
                                <option value="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $value ); ?></option>
                            <?php endforeach; ?>
                        </select>
                    <?php endif; ?>
                </p>
                <p class="form-field masvideos-youtube-search-keyword_field show_if_search-videos hide">
                    <label for="masvideos-youtube-search-keyword"><?php esc_html_e( 'Keyword:', 'masvideos' ); ?></label>
                    <input type="text" class="regular-text" name="masvideos-youtube-search-keyword" id="masvideos-youtube-search-keyword" value="" placeholder="<?php esc_attr_e( 'e.g. WordPress tutorial', 'masvideos' ); ?>">
                </p>
                <p class="form-field masvideos-youtube-video-id_field show_if_video-by-id hide" style="display: none;">
                    <label for="masvideos-youtube-video-id"><?php esc_html_e( 'Video ID or URL:', 'masvideos' ); ?></label>
                    <input type="text" class="regular-text" name="masvideos-youtube-video-id" id="masvideos-youtube-video-id" value="" placeholder="<?php esc_attr_e( 'e.g. dQw4w9WgXcQ or https://www.youtube.com/watch?v=...', 'masvideos' ); ?>">
                </p>
                <p class="form-field masvideos-youtube-channel-id_field show_if_channel-videos hide" style="display: none;">
                    <label for="masvideos-youtube-channel-id"><?php esc_html_e( 'Channel ID, Handle, or URL:', 'masvideos' ); ?></label>
                    <input type="text" class="regular-text" name="masvideos-youtube-channel-id" id="masvideos-youtube-channel-id" value="" placeholder="<?php esc_attr_e( 'e.g. @GoogleDevelopers or UC_x5XG1OV2P6uZZ5FSM9Ttw', 'masvideos' ); ?>">
                </p>
                <p class="form-field masvideos-youtube-playlist-id_field show_if_playlist-videos hide" style="display: none;">
                    <label for="masvideos-youtube-playlist-id"><?php esc_html_e( 'Playlist ID or URL:', 'masvideos' ); ?></label>
                    <input type="text" class="regular-text" name="masvideos-youtube-playlist-id" id="masvideos-youtube-playlist-id" value="" placeholder="<?php esc_attr_e( 'e.g. PL... or https://www.youtube.com/playlist?list=...', 'masvideos' ); ?>">
                </p>
                <p class="form-field masvideos-youtube-order_field show_if_search-videos hide">
                    <label for="masvideos-youtube-order"><?php esc_html_e( 'Order:', 'masvideos' ); ?></label>
                    <select id="masvideos-youtube-order" name="masvideos-youtube-order">
                        <option value="relevance"><?php esc_html_e( 'Relevance', 'masvideos' ); ?></option>
                        <option value="date"><?php esc_html_e( 'Date', 'masvideos' ); ?></option>
                        <option value="viewCount"><?php esc_html_e( 'View Count', 'masvideos' ); ?></option>
                        <option value="rating"><?php esc_html_e( 'Rating', 'masvideos' ); ?></option>
                        <option value="title"><?php esc_html_e( 'Title', 'masvideos' ); ?></option>
                    </select>
                </p>
                <p class="form-field masvideos-youtube-region-code_field show_if_search-videos show_if_popular-videos hide">
                    <label for="masvideos-youtube-region-code"><?php esc_html_e( 'Region Code:', 'masvideos' ); ?></label>
                    <input type="text" class="short" name="masvideos-youtube-region-code" id="masvideos-youtube-region-code" value="US" maxlength="2" style="width: 80px;">
                </p>
                <p class="form-field masvideos-youtube-max-results_field show_if_search-videos show_if_channel-videos show_if_playlist-videos show_if_popular-videos hide">
                    <label for="masvideos-youtube-max-results"><?php esc_html_e( 'Max Results (1-50):', 'masvideos' ); ?></label>
                    <input type="number" class="short" name="masvideos-youtube-max-results" id="masvideos-youtube-max-results" value="20" min="1" max="50" style="width: 80px;">
                </p>
                <p class="form-field masvideos-youtube-page-token_field show_if_search-videos show_if_channel-videos show_if_playlist-videos show_if_popular-videos hide">
                    <label for="masvideos-youtube-page-token"><?php esc_html_e( 'Page Token (optional):', 'masvideos' ); ?></label>
                    <input type="text" class="short" name="masvideos-youtube-page-token" id="masvideos-youtube-page-token" value="" style="width: auto;">
                </p>
            </div>
        </section>
        <div class="masvideos-actions">
            <button type="submit" class="button button-primary button-next" value="<?php esc_attr_e( 'Continue', 'masvideos' ); ?>" name="save_step"><?php esc_html_e( 'Continue', 'masvideos' ); ?></button>
            <?php wp_nonce_field( 'masvideos-youtube-fetch-data' ); ?>
        </div>
    </form>
</div>
<script type="text/javascript">
jQuery( function( $ ) {
    $( '.masvideos-youtube-fetch-data .show_hide_select' ).on( 'change', function() {
        var val = $( this ).val();
        var group = $( this ).closest( '.options_group' );
        group.find( '.hide' ).hide();
        group.find( '.show_if_' + val ).show();
    } ).change();
} );
</script>

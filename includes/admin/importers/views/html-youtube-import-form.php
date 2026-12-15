<?php
/**
 * Admin View: Import YouTube data
 *
 * @package MasVideos/Admin
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
?>
<div class="wrap">
    <form class="masvideos-youtube-form-content masvideos-youtube-import-data" enctype="multipart/form-data" action="<?php echo esc_url( $action ); ?>" method="post">
        <header>
            <h2><?php esc_html_e( 'Import YouTube Videos', 'masvideos' ); ?></h2>
            <p><?php esc_html_e( 'This tool allows you to import fetched YouTube video data into MAS Videos.', 'masvideos' ); ?></p>
            <p><?php echo sprintf( '%d %s', absint( $this->results_csv_data_count ), esc_html__( 'Videos found.', 'masvideos' ) ); ?></p>
            <?php if ( ! empty( $this->next_page_token ) ) : ?>
                <p>
                    <?php
                    echo sprintf(
                        /* translators: %s: YouTube API nextPageToken */
                        esc_html__( 'Next Page Token: %s', 'masvideos' ),
                        '<code>' . esc_html( $this->next_page_token ) . '</code>'
                    );
                    ?>
                </p>
            <?php endif; ?>
        </header>
        <section>
            <input type="hidden" name="file_url" value="<?php echo esc_attr( $file_url ); ?>" />
            <input type="hidden" name="update_existing" value="1" />
        </section>
        <div class="masvideos-actions">
            <button type="submit" class="button button-primary button-next" value="<?php esc_attr_e( 'Continue', 'masvideos' ); ?>" name="save_step"><?php esc_html_e( 'Continue', 'masvideos' ); ?></button>
            <?php wp_nonce_field( 'masvideos-csv-importer' ); ?>
        </div>
    </form>
</div>

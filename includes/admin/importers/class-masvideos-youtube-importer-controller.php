<?php
/**
 * Class MasVideos_YouTube_Importer_Controller file.
 *
 * @package MasVideos\Admin\Importers
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! class_exists( 'WP_Importer' ) ) {
    return;
}

/**
 * Video importer controller - handles YouTube Data API v3 in admin.
 *
 * @package MasVideos/Admin/Importers
 */
class MasVideos_YouTube_Importer_Controller {

    /**
     * API results.
     *
     * @var array
     */
    protected $results = array();

    /**
     * API results CSV column headers.
     *
     * @var array
     */
    protected $results_csv_data_key = array();

    /**
     * API results CSV rows.
     *
     * @var array
     */
    protected $results_csv_data = array();

    /**
     * API results data count.
     *
     * @var int|string
     */
    protected $results_csv_data_count = '';

    /**
     * Next page token returned by YouTube API.
     *
     * @var string
     */
    protected $next_page_token = '';

    /**
     * Generated CSV file path.
     *
     * @var string
     */
    protected $file = '';

    /**
     * The current import step.
     *
     * @var string
     */
    protected $step = '';

    /**
     * Progress steps.
     *
     * @var array
     */
    protected $steps = array();

    /**
     * Errors.
     *
     * @var array
     */
    protected $errors = array();

    /**
     * Constructor.
     */
    public function __construct() {
        $default_steps = array(
            'fetch'   => array(
                'name'    => __( 'Fetch YouTube API', 'masvideos' ),
                'view'    => array( $this, 'fetch_form' ),
                'handler' => array( $this, 'fetch_form_handler' ),
            ),
            'results' => array(
                'name'    => __( 'Import', 'masvideos' ),
                'view'    => array( $this, 'import_form' ),
                'handler' => '',
            ),
        );

        $this->steps = apply_filters( 'masvideos_youtube_importer_steps', $default_steps );

        // phpcs:disable WordPress.CSRF.NonceVerification.NoNonceVerification
        $this->step                   = isset( $_REQUEST['step'] ) ? sanitize_key( $_REQUEST['step'] ) : current( array_keys( $this->steps ) );
        $this->file                   = isset( $_REQUEST['file'] ) ? masvideos_clean( wp_unslash( $_REQUEST['file'] ) ) : '';
        $this->results_csv_data_count = ! empty( $_REQUEST['result_count'] ) ? absint( $_REQUEST['result_count'] ) : 0;
        $this->next_page_token        = ! empty( $_REQUEST['next_page_token'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['next_page_token'] ) ) : '';
        // phpcs:enable
    }

    /**
     * Get the URL for the next step's screen.
     *
     * @param string $step Slug (default: current step).
     * @return string URL for next step, or admin URL if last step, or empty string on failure.
     */
    public function get_next_step_link( $step = '' ) {
        if ( ! $step ) {
            $step = $this->step;
        }

        $keys = array_keys( $this->steps );

        if ( end( $keys ) === $step ) {
            return admin_url();
        }

        $step_index = array_search( $step, $keys, true );

        if ( false === $step_index ) {
            return '';
        }

        $params = array(
            'step'            => $keys[ $step_index + 1 ],
            'file'            => str_replace( DIRECTORY_SEPARATOR, '/', $this->file ),
            'result_count'    => $this->results_csv_data_count,
            'next_page_token' => $this->next_page_token,
            '_wpnonce'        => wp_create_nonce( 'masvideos-youtube-fetch-data' ),
        );

        return add_query_arg( $params );
    }

    /**
     * Dispatch the output of API page.
     */
    public function dispatch() {
        // phpcs:ignore WordPress.CSRF.NonceVerification.NoNonceVerification
        if ( ! empty( $_POST['save_step'] ) && ! empty( $this->steps[ $this->step ]['handler'] ) ) {
            call_user_func( $this->steps[ $this->step ]['handler'], $this );
        }

        if ( isset( $this->steps[ $this->step ]['view'] ) ) {
            call_user_func( $this->steps[ $this->step ]['view'], $this );
        }
    }

    /**
     * Add an error message.
     *
     * @param string $message Error message.
     */
    protected function add_error( $message ) {
        $this->errors[] = $message;
    }

    /**
     * Output error messages.
     */
    protected function output_errors() {
        if ( ! empty( $this->errors ) ) {
            echo '<div class="error inline">';
            foreach ( $this->errors as $error ) {
                echo '<p>' . esc_html( $error ) . '</p>';
            }
            echo '</div>';
        }
    }

    /**
     * Output information about the fetch process.
     */
    protected function fetch_form() {
        $type_options = apply_filters(
            'masvideos_youtube_importer_type_options',
            array(
                'search-videos'   => __( 'Search Videos', 'masvideos' ),
                'video-by-id'     => __( 'Video By ID / URL', 'masvideos' ),
                'channel-videos'  => __( 'Channel Videos', 'masvideos' ),
                'playlist-videos' => __( 'Playlist Videos', 'masvideos' ),
                'popular-videos'  => __( 'Popular Videos', 'masvideos' ),
            )
        );

        $api_key = get_option( 'masvideos_youtube_api', '' );

        include dirname( __FILE__ ) . '/views/html-youtube-import-fetch-form.php';
    }

    /**
     * Handle the fetch form and store results in a temporary CSV.
     */
    public function fetch_form_handler() {
        check_admin_referer( 'masvideos-youtube-fetch-data' );

        if ( ! masvideos_is_post_type_enabled( 'video' ) || ! current_user_can( 'import' ) ) {
            $this->add_error( __( 'You do not have permission to import videos.', 'masvideos' ) );
            return;
        }

        $api_key = get_option( 'masvideos_youtube_api', '' );
        if ( empty( $api_key ) ) {
            $this->add_error( __( 'Please configure your YouTube API Key in Appearance > Customize > MAS Videos > General before importing.', 'masvideos' ) );
            return;
        }

        $type        = isset( $_POST['masvideos-youtube-type'] ) ? masvideos_clean( wp_unslash( $_POST['masvideos-youtube-type'] ) ) : '';
        $keyword     = isset( $_POST['masvideos-youtube-search-keyword'] ) ? masvideos_clean( wp_unslash( $_POST['masvideos-youtube-search-keyword'] ) ) : '';
        $video_id    = isset( $_POST['masvideos-youtube-video-id'] ) ? masvideos_clean( wp_unslash( $_POST['masvideos-youtube-video-id'] ) ) : '';
        $channel_id  = isset( $_POST['masvideos-youtube-channel-id'] ) ? masvideos_clean( wp_unslash( $_POST['masvideos-youtube-channel-id'] ) ) : '';
        $playlist_id = isset( $_POST['masvideos-youtube-playlist-id'] ) ? masvideos_clean( wp_unslash( $_POST['masvideos-youtube-playlist-id'] ) ) : '';
        $region_code = isset( $_POST['masvideos-youtube-region-code'] ) ? strtoupper( masvideos_clean( wp_unslash( $_POST['masvideos-youtube-region-code'] ) ) ) : 'US';
        $order       = isset( $_POST['masvideos-youtube-order'] ) ? masvideos_clean( wp_unslash( $_POST['masvideos-youtube-order'] ) ) : 'relevance';
        $max_results = isset( $_POST['masvideos-youtube-max-results'] ) ? absint( $_POST['masvideos-youtube-max-results'] ) : 20;
        $page_token  = isset( $_POST['masvideos-youtube-page-token'] ) ? sanitize_text_field( wp_unslash( $_POST['masvideos-youtube-page-token'] ) ) : '';

        if ( empty( $type ) ) {
            $this->add_error( __( 'Please select an import type.', 'masvideos' ) );
            return;
        }

        include_once MASVIDEOS_ABSPATH . 'includes/integrations/youtube/class-masvideos-youtube.php';

        $this->results                = array();
        $this->results_csv_data       = array();
        $this->results_csv_data_key   = array();
        $this->results_csv_data_count = 0;
        $this->next_page_token        = '';

        $youtube = new MasVideos_YouTube( array( 'apikey' => $api_key ) );

        $args = array(
            'maxResults' => $max_results > 0 ? min( $max_results, 50 ) : 20,
            'pageToken'  => $page_token,
            'regionCode' => preg_match( '/^[A-Z]{2}$/', $region_code ) ? $region_code : 'US',
            'order'      => $order,
        );

        switch ( $type ) {
            case 'search-videos':
                $response              = $youtube->search_videos( $keyword, $args );
                $this->results         = $response['items'];
                $this->next_page_token = $response['nextPageToken'];
                break;

            case 'video-by-id':
                $video = $youtube->get_video( $video_id );
                if ( ! empty( $video ) ) {
                    $this->results = array( $video );
                }
                break;

            case 'channel-videos':
                $response              = $youtube->get_channel_videos( $channel_id, $args );
                $this->results         = $response['items'];
                $this->next_page_token = $response['nextPageToken'];
                break;

            case 'playlist-videos':
                $response              = $youtube->get_playlist_videos( $playlist_id, $args );
                $this->results         = $response['items'];
                $this->next_page_token = $response['nextPageToken'];
                break;

            case 'popular-videos':
                $response              = $youtube->get_popular_videos( $args );
                $this->results         = $response['items'];
                $this->next_page_token = $response['nextPageToken'];
                break;

            default:
                $this->add_error( __( 'Unsupported YouTube import type.', 'masvideos' ) );
                return;
        }

        $api_error = $youtube->get_last_error();
        if ( ! empty( $api_error ) ) {
            $this->add_error( $api_error );
            return;
        }

        if ( empty( $this->results ) ) {
            $this->add_error( __( 'No YouTube videos found for the specified criteria.', 'masvideos' ) );
            return;
        }

        $categories_map = $youtube->get_video_categories( $args['regionCode'] );

        foreach ( $this->results as $video_item ) {
            if ( empty( $video_item['id'] ) ) {
                continue;
            }

            $video_row = apply_filters(
                'masvideos_youtube_importer_handle_video_data',
                $this->handle_video_data( $video_item, $categories_map ),
                $youtube,
                $video_item
            );

            if ( is_array( $video_row ) && ! empty( $video_row ) ) {
                $this->results_csv_data[] = $video_row;

                if ( count( $this->results_csv_data_key ) < count( $video_row ) ) {
                    $this->results_csv_data_key = array_keys( $video_row );
                }
            }
        }

        $this->results_csv_data_count = count( $this->results_csv_data );

        if ( empty( $this->results_csv_data ) ) {
            $this->add_error( __( 'No YouTube videos could be prepared for import.', 'masvideos' ) );
            return;
        }

        $file = $this->handle_upload();
        if ( is_wp_error( $file ) ) {
            $this->add_error( $file->get_error_message() );
            return;
        }

        $this->file = $file;

        wp_safe_redirect( esc_url_raw( $this->get_next_step_link() ) );
        exit;
    }

    /**
     * Map a YouTube API video resource to Video CSV importer columns.
     *
     * @param array $data           YouTube video resource array.
     * @param array $categories_map Optional YouTube category ID => title map.
     * @return array CSV row keyed by Video CSV importer column headers.
     */
    protected function handle_video_data( $data, $categories_map = array() ) {
        $video_id       = ! empty( $data['id'] ) ? (string) $data['id'] : '';
        $snippet        = ! empty( $data['snippet'] ) && is_array( $data['snippet'] ) ? $data['snippet'] : array();
        $content_detail = ! empty( $data['contentDetails'] ) && is_array( $data['contentDetails'] ) ? $data['contentDetails'] : array();

        if ( '' === $video_id ) {
            return array();
        }

        $title       = isset( $snippet['title'] ) ? (string) $snippet['title'] : '';
        $description = isset( $snippet['description'] ) ? (string) $snippet['description'] : '';
        $short_desc  = '' !== $description ? wp_trim_words( wp_strip_all_tags( $description ), 30, '...' ) : '';

        $category = '';
        if ( ! empty( $snippet['categoryId'] ) && isset( $categories_map[ (string) $snippet['categoryId'] ] ) ) {
            $category = str_replace( ',', '\,', (string) $categories_map[ (string) $snippet['categoryId'] ] );
        }

        $tags = '';
        if ( ! empty( $snippet['tags'] ) && is_array( $snippet['tags'] ) ) {
            $escaped_tags = array_filter(
                array_map(
                    static function ( $tag ) {
                        $tag = trim( (string) $tag );
                        return '' !== $tag ? str_replace( ',', '\,', $tag ) : '';
                    },
                    $snippet['tags']
                ),
                'strlen'
            );
            $tags = implode( ',', $escaped_tags );
        }

        $thumbnail_url = $this->get_best_thumbnail_url( isset( $snippet['thumbnails'] ) ? $snippet['thumbnails'] : array() );
        $channel_id    = isset( $snippet['channelId'] ) ? (string) $snippet['channelId'] : '';
        $channel_title = isset( $snippet['channelTitle'] ) ? (string) $snippet['channelTitle'] : '';
        $published_at  = isset( $snippet['publishedAt'] ) ? (string) $snippet['publishedAt'] : '';
        $duration      = isset( $content_detail['duration'] ) ? (string) $content_detail['duration'] : '';

        $existing_id = $this->get_existing_video_id( $video_id );

        $embed_url = 'https://www.youtube.com/embed/' . rawurlencode( $video_id );
        $watch_url = 'https://www.youtube.com/watch?v=' . rawurlencode( $video_id );
        $embed     = '<iframe width="560" height="315" src="' . esc_url( $embed_url ) . '" frameborder="0" allow="accelerometer; autoplay; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>';

        $row = array(
            'ID'                            => $existing_id ? $existing_id : '',
            'Name'                          => $title,
            'Published'                     => 1,
            'Is featured?'                  => 0,
            'Visibility in catalog'         => 'visible',
            'Short description'             => $short_desc,
            'Description'                   => $description,
            'Categories'                    => $category,
            'Tags'                          => $tags,
            'Images'                        => $thumbnail_url,
            'Video Choice'                  => 'video_embed',
            'Video Embed Content'           => $embed,
            'Video Link'                    => $watch_url,
            'Attribute 1 name'              => '' !== $channel_title ? __( 'Channel', 'masvideos' ) : '',
            'Attribute 1 value(s)'          => '' !== $channel_title ? str_replace( ',', '\,', $channel_title ) : '',
            'Attribute 1 visible'           => '' !== $channel_title ? 1 : '',
            'Attribute 1 global'            => '' !== $channel_title ? 0 : '',
            'Meta: _youtube_video_id'       => $video_id,
            'Meta: _youtube_channel_id'     => $channel_id,
            'Meta: _youtube_channel_title'  => $channel_title,
            'Meta: _youtube_published_at'   => $published_at,
            'Meta: _youtube_duration'       => $duration,
        );

        return $row;
    }

    /**
     * Select the highest-resolution thumbnail URL available from YouTube snippet thumbnails.
     *
     * @param array $thumbnails YouTube snippet.thumbnails array.
     * @return string Thumbnail URL or empty string.
     */
    protected function get_best_thumbnail_url( $thumbnails ) {
        if ( ! is_array( $thumbnails ) ) {
            return '';
        }

        foreach ( array( 'maxres', 'standard', 'high', 'medium', 'default' ) as $size ) {
            if ( ! empty( $thumbnails[ $size ]['url'] ) ) {
                return esc_url_raw( $thumbnails[ $size ]['url'] );
            }
        }

        return '';
    }

    /**
     * Find an existing video post ID by its stored _youtube_video_id meta.
     *
     * @param string $youtube_video_id YouTube video ID.
     * @return int Existing post ID, or 0 if not found.
     */
    protected function get_existing_video_id( $youtube_video_id ) {
        $posts = get_posts(
            array(
                'post_type'      => 'video',
                'post_status'    => array( 'publish', 'pending', 'draft', 'private' ),
                'posts_per_page' => 1,
                'fields'         => 'ids',
                'no_found_rows'  => true,
                'meta_key'       => '_youtube_video_id',
                'meta_value'     => $youtube_video_id,
            )
        );

        return ! empty( $posts[0] ) ? absint( $posts[0] ) : 0;
    }

    /**
     * Store results in a temporary CSV file.
     *
     * @return string|WP_Error File path on success, WP_Error on failure.
     */
    protected function handle_upload() {
        $upload_dir = wp_upload_dir( null, false );

        $file_name = 'masvideos-youtube-csv-output-' . time() . '-' . wp_generate_password( 12, false ) . '.csv';
        $file      = trailingslashit( $upload_dir['path'] ) . $file_name;

        $buffer = fopen( 'php://temp', 'r+' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- in-memory PHP stream used for fputcsv() formatting.
        fputcsv( $buffer, $this->results_csv_data_key );
        $line_keys = array_fill_keys( $this->results_csv_data_key, '' );
        foreach ( $this->results_csv_data as $line ) {
            fputcsv( $buffer, array_merge( $line_keys, $line ) );
        }
        rewind( $buffer );
        $csv = stream_get_contents( $buffer );
        fclose( $buffer ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose

        $wp_filesystem = masvideos_wp_filesystem();
        if ( ! $wp_filesystem || false === $wp_filesystem->put_contents( $file, $csv, FS_CHMOD_FILE ) ) {
            return new WP_Error( 'masvideos_youtube_csv_write_failed', __( 'Could not create the temporary CSV file for YouTube import.', 'masvideos' ) );
        }

        $object = array(
            'post_title'     => basename( $file ),
            'post_content'   => $upload_dir['url'] . '/' . $file_name,
            'post_mime_type' => 'text/csv',
            'guid'           => $upload_dir['url'] . '/' . $file_name,
            'context'        => 'import',
            'post_status'    => 'private',
        );

        $id = wp_insert_attachment( $object, $file );

        wp_schedule_single_event( time() + DAY_IN_SECONDS, 'importer_scheduled_cleanup', array( $id ) );

        return $file;
    }

    /**
     * Display the results and hand off to the Video CSV importer.
     */
    protected function import_form() {
        if ( ! masvideos_is_post_type_enabled( 'video' ) ) {
            return;
        }

        $action   = admin_url( 'edit.php?post_type=video&page=video_importer' );
        $file_url = str_replace( ABSPATH, '', $this->file );
        if ( isset( $_SERVER['DOCUMENT_ROOT'] ) ) {
            $file_url = str_replace( wp_unslash( $_SERVER['DOCUMENT_ROOT'] ) . '/', '', $this->file ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
        }

        include dirname( __FILE__ ) . '/views/html-youtube-import-form.php';
    }
}

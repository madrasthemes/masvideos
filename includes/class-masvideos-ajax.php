<?php
/**
 * MasVideos MasVideos_AJAX. AJAX Event Handlers.
 *
 * @class    MasVideos_AJAX
 * @package  MasVideos/Classes
 */

defined( 'ABSPATH' ) || exit;

/**
 * MasVideos_Ajax class.
 */
class MasVideos_AJAX {

    /**
     * Hook in ajax handlers.
     */
    public static function init() {
        add_action( 'init', array( __CLASS__, 'define_ajax' ), 0 );
        add_action( 'template_redirect', array( __CLASS__, 'do_masvideos_ajax' ), 0 );
        add_action( 'init', array( __CLASS__, 'add_ajax_events' ), 6 );
    }

    /**
     * Get MasVideos Ajax Endpoint.
     *
     * @param  string $request Optional.
     * @return string
     */
    public static function get_endpoint( $request = '' ) {
        return esc_url_raw( apply_filters( 'masvideos_ajax_get_endpoint', add_query_arg( 'masvideos-ajax', $request, remove_query_arg( array( 'remove_item', 'add-to-cart', 'added-to-cart', 'order_again', '_wpnonce' ), home_url( '/', 'relative' ) ) ), $request ) );
    }

    /**
     * Set MasVideos AJAX constant and headers.
     */
    public static function define_ajax() {
        if ( ! empty( $_GET['masvideos-ajax'] ) ) {
            masvideos_maybe_define_constant( 'DOING_AJAX', true );
            masvideos_maybe_define_constant( 'MasVideos_DOING_AJAX', true );
            if ( ! WP_DEBUG || ( WP_DEBUG && ! WP_DEBUG_DISPLAY ) ) {
                @ini_set( 'display_errors', 0 ); // Turn off display_errors during AJAX events to prevent malformed JSON.
            }
            $GLOBALS['wpdb']->hide_errors();
        }
    }

    /**
     * Send headers for MasVideos Ajax Requests.
     *
     * @since 1.0.0
     */
    private static function masvideos_ajax_headers() {
        send_origin_headers();
        @header( 'Content-Type: text/html; charset=' . get_option( 'blog_charset' ) );
        @header( 'X-Robots-Tag: noindex' );
        send_nosniff_header();
        masvideos_nocache_headers();
        status_header( 200 );
    }

    /**
     * Check for MasVideos Ajax request and fire action.
     */
    public static function do_masvideos_ajax() {
        global $wp_query;

        if ( ! empty( $_GET['masvideos-ajax'] ) ) {
            $wp_query->set( 'masvideos-ajax', sanitize_text_field( wp_unslash( $_GET['masvideos-ajax'] ) ) );
        }

        $action = $wp_query->get( 'masvideos-ajax' );

        if ( $action ) {
            self::masvideos_ajax_headers();
            $action = sanitize_text_field( $action );
            do_action( 'masvideos_ajax_' . $action );
            wp_die();
        }
    }

    /**
     * Hook in methods - uses WordPress ajax handlers (admin-ajax).
     */
    public static function add_ajax_events() {
        // Group the handlers by the content they operate on. Credits need both types.
        $groups = array(
            'person' => array(
                'add_attribute_person',
                'add_new_attribute_person',
                'save_attributes_person',
                'json_search_persons',
            ),
            'episode' => array(
                'add_source_episode',
                'save_sources_episode',
                'add_attribute_episode',
                'add_new_attribute_episode',
                'save_attributes_episode',
                'json_search_episodes',
            ),
            'tv_show' => array(
                'add_person_tv_show_cast',
                'save_persons_tv_show_cast',
                'add_person_tv_show_crew',
                'save_persons_tv_show_crew',
                'add_season_tv_show',
                'save_seasons_tv_show',
                'add_attribute_tv_show',
                'add_new_attribute_tv_show',
                'save_attributes_tv_show',
                'json_search_tv_shows',
            ),
            'movie' => array(
                'add_person_movie_cast',
                'save_persons_movie_cast',
                'add_person_movie_crew',
                'save_persons_movie_crew',
                'add_source_movie',
                'save_sources_movie',
                'add_attribute_movie',
                'add_new_attribute_movie',
                'save_attributes_movie',
                'json_search_movies',
            ),
            'video' => array(
                'add_attribute_video',
                'add_new_attribute_video',
                'save_attributes_video',
                'json_search_videos',
            ),
            'tv_show_playlist' => array(
                'toggle_tv_show_playlist',
            ),
            'video_playlist' => array(
                'toggle_video_playlist',
            ),
            'movie_playlist' => array(
                'toggle_movie_playlist',
            ),
        );

        $ajax_events = array();
        foreach ( $groups as $type => $events ) {
            if ( ! masvideos_is_post_type_enabled( $type ) ) {
                continue;
            }
            foreach ( $events as $event ) {
                if ( false !== strpos( $event, '_person' ) && ! masvideos_is_post_type_enabled( 'person' ) ) {
                    continue;
                }
                $ajax_events[ $event ] = 0 === strpos( $event, 'toggle_' );
            }
        }

        foreach ( $ajax_events as $ajax_event => $nopriv ) {
            add_action( 'wp_ajax_masvideos_' . $ajax_event, array( __CLASS__, $ajax_event ) );

            if ( $nopriv ) {
                add_action( 'wp_ajax_nopriv_masvideos_' . $ajax_event, array( __CLASS__, $ajax_event ) );

                // MasVideos AJAX can be used for frontend ajax requests.
                add_action( 'masvideos_ajax_' . $ajax_event, array( __CLASS__, $ajax_event ) );
            }
        }
    }

    /**
     * Resolve and authorize the post a "save" AJAX handler is about to modify.
     *
     * The admin metabox save endpoints (attributes, sources, cast/crew, seasons) historically
     * trusted only a plural capability (e.g. `edit_videos`) and then instantiated the data object
     * from `absint( $_POST['post_id'] )`. That allowed two problems addressed here (MV-07 / S-02):
     *
     *  1. Implicit creation: a missing/zero/invalid `post_id` became `new <Object>( 0 )` which,
     *     on save, inserted a brand new (often published) post. A save endpoint must never create.
     *  2. Missing object-level authorization: a user with the plural capability could modify any
     *     object of that type — including other users' and published posts — and even cause type
     *     confusion by posting an id of a different post type.
     *
     * This helper requires an existing post of the expected type that the current user may edit.
     *
     * @param string $expected_post_type Post type the handler manages (e.g. 'video').
     * @return int Authorized post ID, or 0 when the request must be rejected.
     */
    private static function get_authorized_save_post_id( $expected_post_type ) {
        if ( ! masvideos_is_post_type_enabled( $expected_post_type ) ) {
            return 0;
        }

        $post_id = isset( $_POST['post_id'] ) && is_scalar( $_POST['post_id'] ) ? absint( wp_unslash( $_POST['post_id'] ) ) : 0;

        if ( $post_id <= 0 ) {
            return 0;
        }

        if ( get_post_type( $post_id ) !== $expected_post_type ) {
            return 0;
        }

        if ( ! current_user_can( 'edit_post', $post_id ) ) {
            return 0;
        }

        return $post_id;
    }

    /**
     * Shared, hardened implementation of the `add_new_attribute_*` endpoints (MV-08).
     *
     * The previous implementation inserted a term into whatever `$_POST['taxonomy']` named, gated
     * only by a plural `manage_*_terms` capability and `taxonomy_exists()`. That let an authorized
     * user create terms in unrelated WordPress or third-party taxonomies (e.g. `category`). Here the
     * taxonomy is restricted to the given content type's own registered attribute taxonomies and the
     * request is authorized with that taxonomy's actual `edit_terms` capability mapping.
     *
     * @param string $post_type Content type whose attribute taxonomies are permitted (e.g. 'video').
     */
    private static function ajax_add_new_attribute( $post_type ) {
        $taxonomy = isset( $_POST['taxonomy'] ) && is_scalar( $_POST['taxonomy'] ) ? sanitize_text_field( wp_unslash( $_POST['taxonomy'] ) ) : '';
        $term     = isset( $_POST['term'] ) && is_scalar( $_POST['term'] ) ? masvideos_clean( wp_unslash( $_POST['term'] ) ) : '';

        // The taxonomy must be one of THIS content type's attribute taxonomies, never an arbitrary one.
        if ( '' === $taxonomy || '' === $term || ! in_array( $taxonomy, masvideos_get_attribute_taxonomy_names( $post_type ), true ) ) {
            wp_die( -1 );
        }

        $taxonomy_object = get_taxonomy( $taxonomy );

        // Authorize with the taxonomy's real term-editing capability (not a blanket plural cap).
        if ( ! $taxonomy_object || ! current_user_can( $taxonomy_object->cap->edit_terms ) ) {
            wp_die( -1 );
        }

        $result = wp_insert_term( $term, $taxonomy );

        if ( is_wp_error( $result ) ) {
            wp_send_json(
                array(
                    'error' => $result->get_error_message(),
                )
            );
        }

        $new_term = get_term_by( 'id', $result['term_id'], $taxonomy );

        if ( ! $new_term ) {
            wp_die( -1 );
        }

        wp_send_json(
            array(
                'term_id' => $new_term->term_id,
                'name'    => $new_term->name,
                'slug'    => $new_term->slug,
            )
        );
    }

    /**
     * Shared validation for the three playlist-toggle endpoints (MV-12).
     *
     * These endpoints are reachable by any logged-in user and were protected by an ownership check
     * alone. This adds CSRF protection (an action nonce), verifies that the playlist and the item
     * are the expected post types, and verifies the current user may read the item — so a playlist
     * cannot be used to pull another user's private/unpublished content into view. On any failure
     * it emits a consistent JSON error and terminates the request (wp_send_json() calls wp_die()).
     *
     * @param string $playlist_post_type Expected playlist post type (e.g. 'video_playlist').
     * @param string $item_post_type     Expected item post type (e.g. 'video').
     * @param string $item_key           POST key carrying the item id (e.g. 'video_id').
     * @return array Numeric array: array( int $playlist_id, int $item_id ).
     */
    private static function validate_playlist_toggle_request( $playlist_post_type, $item_post_type, $item_key ) {
        if ( ! masvideos_is_post_type_enabled( $playlist_post_type ) || ! masvideos_is_post_type_enabled( $item_post_type ) ) {
            wp_send_json_error( array( 'message' => __( 'This playlist is disabled.', 'masvideos' ) ), 403 );
        }

        if ( ! is_user_logged_in() ) {
            wp_send_json(
                array(
                    'error'   => true,
                    'message' => __( 'You must be logged in to modify playlists.', 'masvideos' ),
                )
            );
        }

        if ( false === check_ajax_referer( 'masvideos-playlist', 'security', false ) ) {
            wp_send_json(
                array(
                    'error'   => true,
                    'message' => __( 'Your session has expired. Please refresh the page and try again.', 'masvideos' ),
                )
            );
        }

        $playlist_id = isset( $_POST['playlist_id'] ) && is_scalar( $_POST['playlist_id'] ) ? absint( wp_unslash( $_POST['playlist_id'] ) ) : 0;
        $item_id     = isset( $_POST[ $item_key ] ) && is_scalar( $_POST[ $item_key ] ) ? absint( wp_unslash( $_POST[ $item_key ] ) ) : 0;

        // Reject a playlist that is not the expected type, or that is in the Trash: a trashed
        // playlist keeps its post type, so a stale AJAX request could otherwise still modify it.
        if ( ! $playlist_id || get_post_type( $playlist_id ) !== $playlist_post_type || 'trash' === get_post_status( $playlist_id ) ) {
            wp_send_json(
                array(
                    'error'   => true,
                    'message' => __( 'Invalid playlist.', 'masvideos' ),
                )
            );
        }

        $playlist_author_id = (int) get_post_field( 'post_author', $playlist_id );

        if ( ! $playlist_author_id || get_current_user_id() !== $playlist_author_id ) {
            wp_send_json(
                array(
                    'error'   => true,
                    'message' => __( 'You are not allowed to modify this playlist.', 'masvideos' ),
                )
            );
        }

        if ( ! $item_id || get_post_type( $item_id ) !== $item_post_type ) {
            wp_send_json(
                array(
                    'error'   => true,
                    'message' => __( 'Invalid item.', 'masvideos' ),
                )
            );
        }

        // Only allow items the current user may actually read. current_user_can( 'read_post' )
        // covers published public content and the user's own / otherwise-readable private content;
        // a password-protected item is additionally refused unless the user can edit it, so the
        // "published" status alone never exposes non-public content.
        $item_post = get_post( $item_id );

        if ( ! $item_post
            || ! current_user_can( 'read_post', $item_id )
            || ( '' !== $item_post->post_password && ! current_user_can( 'edit_post', $item_id ) )
        ) {
            wp_send_json(
                array(
                    'error'   => true,
                    'message' => __( 'You are not allowed to add this item.', 'masvideos' ),
                )
            );
        }

        return array( $playlist_id, $item_id );
    }

    /**
     * Add an attribute row.
     */
    public static function add_attribute_person() {
        ob_start();

        check_ajax_referer( 'add-attribute-person', 'security' );

        if ( ! current_user_can( 'edit_persons' ) ) {
            wp_die( -1 );
        }

        $i             = absint( $_POST['i'] );
        $metabox_class = array();
        $attribute     = new MasVideos_Person_Attribute();

        $attribute->set_id( masvideos_attribute_taxonomy_id_by_name( 'person', sanitize_text_field( $_POST['taxonomy'] ) ) );
        $attribute->set_name( sanitize_text_field( $_POST['taxonomy'] ) );
        $attribute->set_visible( apply_filters( 'masvideos_attribute_default_visibility', 1 ) );

        if ( $attribute->is_taxonomy() ) {
            $metabox_class[] = 'taxonomy';
            $metabox_class[] = $attribute->get_name();
        }

        include 'admin/meta-boxes/views/html-person-attribute.php';
        wp_die();
    }

    /**
     * Add a new attribute via ajax function.
     */
    public static function add_new_attribute_person() {
        check_ajax_referer( 'add-attribute-person', 'security' );
        self::ajax_add_new_attribute( 'person' );
    }

    /**
     * Save attributes via ajax.
     */
    public static function save_attributes_person() {
        check_ajax_referer( 'save-attributes-person', 'security' );

        if ( ! current_user_can( 'edit_persons' ) ) {
            wp_die( -1 );
        }

        $person_id = self::get_authorized_save_post_id( 'person' );

        if ( ! $person_id ) {
            wp_die( -1 );
        }

        try {
            parse_str( wp_unslash( $_POST['data'] ), $data );

            $attributes   = MasVideos_Meta_Box_Person_Data::prepare_attributes( $data );
            $classname    = MasVideos_Person_Factory::get_person_classname( $person_id );
            $person        = new $classname( $person_id );

            $person->set_attributes( $attributes );
            $person->save();

            $response = array();

            ob_start();
            $attributes = $person->get_attributes( 'edit' );
            $i          = -1;

            foreach ( $data['attribute_names'] as $attribute_name ) {
                $attribute = isset( $attributes[ sanitize_title( $attribute_name ) ] ) ? $attributes[ sanitize_title( $attribute_name ) ] : false;
                if ( ! $attribute ) {
                    continue;
                }
                $i++;
                $metabox_class = array();

                if ( $attribute->is_taxonomy() ) {
                    $metabox_class[] = 'taxonomy';
                    $metabox_class[] = $attribute->get_name();
                }

                include( 'admin/meta-boxes/views/html-person-attribute.php' );
            }

            $response['html'] = ob_get_clean();

            wp_send_json_success( $response );
        } catch ( Exception $e ) {
            wp_send_json_error( array( 'error' => $e->getMessage() ) );
        }
        wp_die();
    }

    /**
     * Search for persons and echo json.
     *
     * @param string $term (default: '')
     * @param bool   $include_variations in search or not
     */
    public static function json_search_persons( $term = '' ) {
        check_ajax_referer( 'search-persons', 'security' );

        $term = masvideos_clean( empty( $term ) ? wp_unslash( $_GET['term'] ) : $term );

        if ( empty( $term ) ) {
            wp_die();
        }

        if ( ! empty( $_GET['limit'] ) ) {
            $limit = absint( $_GET['limit'] );
        } else {
            $limit = absint( apply_filters( 'masvideos_json_search_limit', 30 ) );
        }

        // Bound the requested limit so a crafted request cannot force an unbounded, expensive query (S-06).
        $max_limit = absint( apply_filters( 'masvideos_json_search_max_limit', 100 ) );
        if ( $max_limit > 0 ) {
            $limit = min( $limit, $max_limit );
        }

        $data_store = MasVideos_Data_Store::load( 'person' );
        $ids        = $data_store->search_persons( $term, false, $limit );

        if ( ! empty( $_GET['exclude'] ) ) {
            $ids = array_diff( $ids, (array) $_GET['exclude'] );
        }

        if ( ! empty( $_GET['include'] ) ) {
            $ids = array_intersect( $ids, (array) $_GET['include'] );
        }

        $person_objects = array_filter( array_map( 'masvideos_get_person', $ids ), 'masvideos_persons_array_filter_readable' );
        $persons        = array();

        foreach ( $person_objects as $person_object ) {
            $name = $person_object->get_name();
            $persons[ $person_object->get_id() ] = rawurldecode( $name );
        }

        wp_send_json( apply_filters( 'masvideos_json_search_found_persons', $persons ) );
    }

    /**
     * Add an source row.
     */
    public static function add_source_episode() {
        ob_start();

        check_ajax_referer( 'add-source-episode', 'security' );

        if ( ! current_user_can( 'edit_episodes' ) ) {
            wp_die( -1 );
        }

        $i             = absint( $_POST['i'] );
        $metabox_class = array();
        $source        = array(
            /* translators: %d: source number */
            'name'          => sprintf( __( 'Source %d', 'masvideos' ), $i+1 ),
            'choice'        => '',
            'embed_content' => '',
            'link'          => '',
            'quality'       => '',
            'language'      => '',
            'player'        => '',
            'date_added'    => '',
            'position'      => $i,
        );

        include 'admin/meta-boxes/views/html-episode-source.php';
        wp_die();
    }

    /**
     * Save sources via ajax.
     */
    public static function save_sources_episode() {
        check_ajax_referer( 'save-sources-episode', 'security' );

        if ( ! current_user_can( 'edit_episodes' ) ) {
            wp_die( -1 );
        }

        $episode_id = self::get_authorized_save_post_id( 'episode' );

        if ( ! $episode_id ) {
            wp_die( -1 );
        }

        try {
            parse_str( wp_unslash( $_POST['data'] ), $data );

            $sources      = MasVideos_Meta_Box_Episode_Data::prepare_sources( $data );
            $classname    = MasVideos_Episode_Factory::get_episode_classname( $episode_id );
            $episode      = new $classname( $episode_id );

            $episode->set_sources( $sources );
            $episode->save();

            $response = array();

            ob_start();
            $sources    = $episode->get_sources( 'edit' );
            $i          = -1;

            foreach ( $data['source_names'] as $source_name ) {
                $source = isset( $sources[ sanitize_title( $source_name ) ] ) ? $sources[ sanitize_title( $source_name ) ] : false;
                if ( ! $source ) {
                    continue;
                }
                $i++;
                $metabox_class = array();

                include( 'admin/meta-boxes/views/html-episode-source.php' );
            }

            $response['html'] = ob_get_clean();

            wp_send_json_success( $response );
        } catch ( Exception $e ) {
            wp_send_json_error( array( 'error' => $e->getMessage() ) );
        }
        wp_die();
    }

    /**
     * Add an attribute row.
     */
    public static function add_attribute_episode() {
        ob_start();

        check_ajax_referer( 'add-attribute-episode', 'security' );

        if ( ! current_user_can( 'edit_episodes' ) ) {
            wp_die( -1 );
        }

        $i             = absint( $_POST['i'] );
        $metabox_class = array();
        $attribute     = new MasVideos_Episode_Attribute();

        $attribute->set_id( masvideos_attribute_taxonomy_id_by_name( 'episode', sanitize_text_field( $_POST['taxonomy'] ) ) );
        $attribute->set_name( sanitize_text_field( $_POST['taxonomy'] ) );
        $attribute->set_visible( apply_filters( 'masvideos_attribute_default_visibility', 1 ) );

        if ( $attribute->is_taxonomy() ) {
            $metabox_class[] = 'taxonomy';
            $metabox_class[] = $attribute->get_name();
        }

        include 'admin/meta-boxes/views/html-episode-attribute.php';
        wp_die();
    }

    /**
     * Add a new attribute via ajax function.
     */
    public static function add_new_attribute_episode() {
        check_ajax_referer( 'add-attribute-episode', 'security' );
        self::ajax_add_new_attribute( 'episode' );
    }

    /**
     * Save attributes via ajax.
     */
    public static function save_attributes_episode() {
        check_ajax_referer( 'save-attributes-episode', 'security' );

        if ( ! current_user_can( 'edit_episodes' ) ) {
            wp_die( -1 );
        }

        $episode_id = self::get_authorized_save_post_id( 'episode' );

        if ( ! $episode_id ) {
            wp_die( -1 );
        }

        try {
            parse_str( wp_unslash( $_POST['data'] ), $data );

            $attributes   = MasVideos_Meta_Box_Episode_Data::prepare_attributes( $data );
            $classname    = MasVideos_Episode_Factory::get_episode_classname( $episode_id );
            $episode      = new $classname( $episode_id );

            $episode->set_attributes( $attributes );
            $episode->save();

            $response = array();

            ob_start();
            $attributes = $episode->get_attributes( 'edit' );
            $i          = -1;

            foreach ( $data['attribute_names'] as $attribute_name ) {
                $attribute = isset( $attributes[ sanitize_title( $attribute_name ) ] ) ? $attributes[ sanitize_title( $attribute_name ) ] : false;
                if ( ! $attribute ) {
                    continue;
                }
                $i++;
                $metabox_class = array();

                if ( $attribute->is_taxonomy() ) {
                    $metabox_class[] = 'taxonomy';
                    $metabox_class[] = $attribute->get_name();
                }

                include( 'admin/meta-boxes/views/html-episode-attribute.php' );
            }

            $response['html'] = ob_get_clean();

            wp_send_json_success( $response );
        } catch ( Exception $e ) {
            wp_send_json_error( array( 'error' => $e->getMessage() ) );
        }
        wp_die();
    }

    /**
     * Search for episodes and echo json.
     *
     * @param string $term (default: '')
     * @param bool   $include_variations in search or not
     */
    public static function json_search_episodes( $term = '' ) {
        check_ajax_referer( 'search-episodes', 'security' );

        $term = masvideos_clean( empty( $term ) ? wp_unslash( $_GET['term'] ) : $term );

        if ( empty( $term ) ) {
            wp_die();
        }

        if ( ! empty( $_GET['limit'] ) ) {
            $limit = absint( $_GET['limit'] );
        } else {
            $limit = absint( apply_filters( 'masvideos_json_search_limit', 30 ) );
        }

        // Bound the requested limit so a crafted request cannot force an unbounded, expensive query (S-06).
        $max_limit = absint( apply_filters( 'masvideos_json_search_max_limit', 100 ) );
        if ( $max_limit > 0 ) {
            $limit = min( $limit, $max_limit );
        }

        $data_store = MasVideos_Data_Store::load( 'episode' );
        $ids        = $data_store->search_episodes( $term, false, $limit );

        if ( ! empty( $_GET['exclude'] ) ) {
            $ids = array_diff( $ids, (array) $_GET['exclude'] );
        }

        if ( ! empty( $_GET['include'] ) ) {
            $ids = array_intersect( $ids, (array) $_GET['include'] );
        }

        $episode_objects = array_filter( array_map( 'masvideos_get_episode', $ids ), 'masvideos_episodes_array_filter_readable' );
        $episodes        = array();

        foreach ( $episode_objects as $episode_object ) {
            $name = $episode_object->get_name();
            $episodes[ $episode_object->get_id() ] = rawurldecode( $name );
        }

        wp_send_json( apply_filters( 'masvideos_json_search_found_episodes', $episodes ) );
    }

    /**
     * Add tv show cast person row.
     */
    public static function add_person_tv_show_cast() {
        ob_start();

        check_ajax_referer( 'add-person-tv_show', 'security' );

        if ( ! current_user_can( 'edit_tv_shows' ) ) {
            wp_die( -1 );
        }

        $i             = absint( $_POST['i'] );
        $metabox_class = array();
        $person        = array(
            'id'            => absint( $_POST['person_id'] ),
            'character'     => '',
            'position'      => $i
        );

        include 'admin/meta-boxes/views/html-tv-show-cast-person.php';
        wp_die();
    }

    /**
     * Save tv show cast persons via ajax.
     */
    public static function save_persons_tv_show_cast() {
        check_ajax_referer( 'save-persons-tv_show', 'security' );

        if ( ! current_user_can( 'edit_tv_shows' ) ) {
            wp_die( -1 );
        }

        $tv_show_id = self::get_authorized_save_post_id( 'tv_show' );

        if ( ! $tv_show_id ) {
            wp_die( -1 );
        }

        try {
            parse_str( wp_unslash( $_POST['data'] ), $data );

            $cast           = MasVideos_Meta_Box_TV_Show_Data::prepare_cast( $data );
            $classname      = MasVideos_TV_Show_Factory::get_tv_show_classname( $tv_show_id );
            $tv_show        = new $classname( $tv_show_id );

            $tv_show->set_cast( $cast );
            $tv_show->save();

            if( ! empty( $cast ) ) {
                foreach ( $cast as $key => $person ) {
                    if( ! empty( $person['id'] ) ) {
                        MasVideos_Meta_Box_Person_Data::update_credit( $tv_show_id, $person['id'], 'tv_show_cast' );
                    }
                }
            }

            $response = array();

            ob_start();
            $cast       = $tv_show->get_cast( 'edit' );
            $i          = -1;

            foreach ( $data['person_ids'] as $person_id ) {
                $person = isset( $cast[ absint( $person_id ) ] ) ? $cast[ absint( $person_id ) ] : false;
                if ( ! $person ) {
                    continue;
                }
                $i++;
                $metabox_class = array();

                include( 'admin/meta-boxes/views/html-tv-show-cast-person.php' );
            }

            $response['html'] = ob_get_clean();

            wp_send_json_success( $response );
        } catch ( Exception $e ) {
            wp_send_json_error( array( 'error' => $e->getMessage() ) );
        }
        wp_die();
    }

    /**
     * Add tv show crew person row.
     */
    public static function add_person_tv_show_crew() {
        ob_start();

        check_ajax_referer( 'add-person-tv_show', 'security' );

        if ( ! current_user_can( 'edit_tv_shows' ) ) {
            wp_die( -1 );
        }

        $i             = absint( $_POST['i'] );
        $metabox_class = array();
        $person        = array(
            'id'            => absint( $_POST['person_id'] ),
            'category'      => '',
            'job'           => '',
            'position'      => $i
        );

        include 'admin/meta-boxes/views/html-tv-show-crew-person.php';
        wp_die();
    }

    /**
     * Save tv show crew persons via ajax.
     */
    public static function save_persons_tv_show_crew() {
        check_ajax_referer( 'save-persons-tv_show', 'security' );

        if ( ! current_user_can( 'edit_tv_shows' ) ) {
            wp_die( -1 );
        }

        $tv_show_id = self::get_authorized_save_post_id( 'tv_show' );

        if ( ! $tv_show_id ) {
            wp_die( -1 );
        }

        try {
            parse_str( wp_unslash( $_POST['data'] ), $data );

            $crew           = MasVideos_Meta_Box_TV_Show_Data::prepare_crew( $data );
            $classname      = MasVideos_TV_Show_Factory::get_tv_show_classname( $tv_show_id );
            $tv_show        = new $classname( $tv_show_id );

            $tv_show->set_crew( $crew );
            $tv_show->save();

            if( ! empty( $crew ) ) {
                foreach ( $crew as $key => $person ) {
                    if( ! empty( $person['id'] ) ) {
                        MasVideos_Meta_Box_Person_Data::update_credit( $tv_show_id, $person['id'], 'tv_show_crew' );
                    }
                }
            }

            $response = array();

            ob_start();
            $crew       = $tv_show->get_crew( 'edit' );
            $i          = -1;

            foreach ( $data['person_ids'] as $person_id ) {
                $person = isset( $crew[ absint( $person_id ) ] ) ? $crew[ absint( $person_id ) ] : false;
                if ( ! $person ) {
                    continue;
                }
                $i++;
                $metabox_class = array();

                include( 'admin/meta-boxes/views/html-tv-show-crew-person.php' );
            }

            $response['html'] = ob_get_clean();

            wp_send_json_success( $response );
        } catch ( Exception $e ) {
            wp_send_json_error( array( 'error' => $e->getMessage() ) );
        }
        wp_die();
    }

    /**
     * Add an attribute row.
     */
    public static function add_attribute_tv_show() {
        ob_start();

        check_ajax_referer( 'add-attribute-tv_show', 'security' );

        if ( ! current_user_can( 'edit_tv_shows' ) ) {
            wp_die( -1 );
        }

        $i             = absint( $_POST['i'] );
        $metabox_class = array();
        $attribute     = new MasVideos_TV_Show_Attribute();

        $attribute->set_id( masvideos_attribute_taxonomy_id_by_name( 'tv_show', sanitize_text_field( $_POST['taxonomy'] ) ) );
        $attribute->set_name( sanitize_text_field( $_POST['taxonomy'] ) );
        $attribute->set_visible( apply_filters( 'masvideos_attribute_default_visibility', 1 ) );

        if ( $attribute->is_taxonomy() ) {
            $metabox_class[] = 'taxonomy';
            $metabox_class[] = $attribute->get_name();
        }

        include 'admin/meta-boxes/views/html-tv-show-attribute.php';
        wp_die();
    }

    /**
     * Add a new attribute via ajax function.
     */
    public static function add_new_attribute_tv_show() {
        check_ajax_referer( 'add-attribute-tv_show', 'security' );
        self::ajax_add_new_attribute( 'tv_show' );
    }

    /**
     * Save attributes via ajax.
     */
    public static function save_attributes_tv_show() {
        check_ajax_referer( 'save-attributes-tv_show', 'security' );

        if ( ! current_user_can( 'edit_tv_shows' ) ) {
            wp_die( -1 );
        }

        $tv_show_id = self::get_authorized_save_post_id( 'tv_show' );

        if ( ! $tv_show_id ) {
            wp_die( -1 );
        }

        try {
            parse_str( wp_unslash( $_POST['data'] ), $data );

            $attributes   = MasVideos_Meta_Box_TV_Show_Data::prepare_attributes( $data );
            $classname    = MasVideos_TV_Show_Factory::get_tv_show_classname( $tv_show_id );
            $tv_show      = new $classname( $tv_show_id );

            $tv_show->set_attributes( $attributes );
            $tv_show->save();

            $response = array();

            ob_start();
            $attributes = $tv_show->get_attributes( 'edit' );
            $i          = -1;

            foreach ( $data['attribute_names'] as $attribute_name ) {
                $attribute = isset( $attributes[ sanitize_title( $attribute_name ) ] ) ? $attributes[ sanitize_title( $attribute_name ) ] : false;
                if ( ! $attribute ) {
                    continue;
                }
                $i++;
                $metabox_class = array();

                if ( $attribute->is_taxonomy() ) {
                    $metabox_class[] = 'taxonomy';
                    $metabox_class[] = $attribute->get_name();
                }

                include( 'admin/meta-boxes/views/html-tv-show-attribute.php' );
            }

            $response['html'] = ob_get_clean();

            wp_send_json_success( $response );
        } catch ( Exception $e ) {
            wp_send_json_error( array( 'error' => $e->getMessage() ) );
        }
        wp_die();
    }

    /**
     * Add an season row.
     */
    public static function add_season_tv_show() {
        ob_start();

        check_ajax_referer( 'add-season-tv_show', 'security' );

        if ( ! current_user_can( 'edit_tv_shows' ) ) {
            wp_die( -1 );
        }

        $i             = absint( $_POST['i'] );
        $metabox_class = array();
        $season        = array(
            /* translators: %d: season number */
            'name'          => sprintf( __( 'Season %d', 'masvideos' ), $i+1 ),
            'image_id'      => 0,
            'episodes'      => array(),
            'year'          => '',
            'description'   => '',
            'position'      => 0
        );

        include 'admin/meta-boxes/views/html-tv-show-season.php';
        wp_die();
    }

    /**
     * Save seasons via ajax.
     */
    public static function save_seasons_tv_show() {
        check_ajax_referer( 'save-seasons-tv_show', 'security' );

        if ( ! current_user_can( 'edit_tv_shows' ) ) {
            wp_die( -1 );
        }

        $tv_show_id = self::get_authorized_save_post_id( 'tv_show' );

        if ( ! $tv_show_id ) {
            wp_die( -1 );
        }

        try {
            parse_str( wp_unslash( $_POST['data'] ), $data );

            $seasons      = MasVideos_Meta_Box_TV_Show_Data::prepare_seasons( $data );
            $classname    = MasVideos_TV_Show_Factory::get_tv_show_classname( $tv_show_id );
            $tv_show      = new $classname( $tv_show_id );

            $tv_show->set_seasons( $seasons );
            $tv_show->save();

            if( ! empty( $seasons ) ) {
                foreach ( $seasons as $key => $season ) {
                    if( ! empty( $season['episodes'] ) ) {
                        foreach ( $season['episodes'] as $episode_id ) {
                            $episode = masvideos_get_episode( $episode_id );
                            $episode->set_tv_show_id( $tv_show_id );
                            $episode->set_tv_show_season_id( $key );
                            $episode->save();
                        }
                    }
                }
            }

            $response = array();

            ob_start();
            $seasons    = $tv_show->get_seasons( 'edit' );
            $i          = -1;

            foreach ( $data['season_names'] as $season_name ) {
                $season = isset( $seasons[ sanitize_title( $season_name ) ] ) ? $seasons[ sanitize_title( $season_name ) ] : false;
                if ( ! $season ) {
                    continue;
                }
                $i++;
                $metabox_class = array();

                include( 'admin/meta-boxes/views/html-tv-show-season.php' );
            }

            $response['html'] = ob_get_clean();

            wp_send_json_success( $response );
        } catch ( Exception $e ) {
            wp_send_json_error( array( 'error' => $e->getMessage() ) );
        }
        wp_die();
    }

    /**
     * Search for tv shows and echo json.
     *
     * @param string $term (default: '')
     * @param bool   $include_variations in search or not
     */
    public static function json_search_tv_shows( $term = '' ) {
        check_ajax_referer( 'search-tv_shows', 'security' );

        $term = masvideos_clean( empty( $term ) ? wp_unslash( $_GET['term'] ) : $term );

        if ( empty( $term ) ) {
            wp_die();
        }

        if ( ! empty( $_GET['limit'] ) ) {
            $limit = absint( $_GET['limit'] );
        } else {
            $limit = absint( apply_filters( 'masvideos_json_search_limit', 30 ) );
        }

        // Bound the requested limit so a crafted request cannot force an unbounded, expensive query (S-06).
        $max_limit = absint( apply_filters( 'masvideos_json_search_max_limit', 100 ) );
        if ( $max_limit > 0 ) {
            $limit = min( $limit, $max_limit );
        }

        $data_store = MasVideos_Data_Store::load( 'tv_show' );
        $ids        = $data_store->search_tv_shows( $term, false, $limit );

        if ( ! empty( $_GET['exclude'] ) ) {
            $ids = array_diff( $ids, (array) $_GET['exclude'] );
        }

        if ( ! empty( $_GET['include'] ) ) {
            $ids = array_intersect( $ids, (array) $_GET['include'] );
        }

        $tv_show_objects = array_filter( array_map( 'masvideos_get_tv_show', $ids ), 'masvideos_tv_shows_array_filter_readable' );
        $tv_shows        = array();

        foreach ( $tv_show_objects as $tv_show_object ) {
            $name = $tv_show_object->get_name();
            $tv_shows[ $tv_show_object->get_id() ] = rawurldecode( $name );
        }

        wp_send_json( apply_filters( 'masvideos_json_search_found_tv_shows', $tv_shows ) );
    }

    /**
     * Add movie cast person row.
     */
    public static function add_person_movie_cast() {
        ob_start();

        check_ajax_referer( 'add-person-movie', 'security' );

        if ( ! current_user_can( 'edit_movies' ) ) {
            wp_die( -1 );
        }

        $i             = absint( $_POST['i'] );
        $metabox_class = array();
        $person        = array(
            'id'            => absint( $_POST['person_id'] ),
            'character'     => '',
            'position'      => $i
        );

        include 'admin/meta-boxes/views/html-movie-cast-person.php';
        wp_die();
    }

    /**
     * Save movie cast persons via ajax.
     */
    public static function save_persons_movie_cast() {
        check_ajax_referer( 'save-persons-movie', 'security' );

        if ( ! current_user_can( 'edit_movies' ) ) {
            wp_die( -1 );
        }

        $movie_id = self::get_authorized_save_post_id( 'movie' );

        if ( ! $movie_id ) {
            wp_die( -1 );
        }

        try {
            parse_str( wp_unslash( $_POST['data'] ), $data );

            $cast         = MasVideos_Meta_Box_Movie_Data::prepare_cast( $data );
            $classname    = MasVideos_Movie_Factory::get_movie_classname( $movie_id );
            $movie        = new $classname( $movie_id );

            $movie->set_cast( $cast );
            $movie->save();

            if( ! empty( $cast ) ) {
                foreach ( $cast as $key => $person ) {
                    if( ! empty( $person['id'] ) ) {
                        MasVideos_Meta_Box_Person_Data::update_credit( $movie_id, $person['id'], 'movie_cast' );
                    }
                }
            }

            $response = array();

            ob_start();
            $cast       = $movie->get_cast( 'edit' );
            $i          = -1;

            if( isset( $data['person_ids'] ) ) {
                foreach ( $data['person_ids'] as $person_id ) {
                    $person = isset( $cast[ absint( $person_id ) ] ) ? $cast[ absint( $person_id ) ] : false;
                    if ( ! $person ) {
                        continue;
                    }
                    $i++;
                    $metabox_class = array();

                    include( 'admin/meta-boxes/views/html-movie-cast-person.php' );
                }
            }

            $response['html'] = ob_get_clean();

            wp_send_json_success( $response );
        } catch ( Exception $e ) {
            wp_send_json_error( array( 'error' => $e->getMessage() ) );
        }
        wp_die();
    }

    /**
     * Add movie crew person row.
     */
    public static function add_person_movie_crew() {
        ob_start();

        check_ajax_referer( 'add-person-movie', 'security' );

        if ( ! current_user_can( 'edit_movies' ) ) {
            wp_die( -1 );
        }

        $i             = absint( $_POST['i'] );
        $metabox_class = array();
        $person        = array(
            'id'            => absint( $_POST['person_id'] ),
            'category'      => '',
            'job'           => '',
            'position'      => $i
        );

        include 'admin/meta-boxes/views/html-movie-crew-person.php';
        wp_die();
    }

    /**
     * Save movie crew persons via ajax.
     */
    public static function save_persons_movie_crew() {
        check_ajax_referer( 'save-persons-movie', 'security' );

        if ( ! current_user_can( 'edit_movies' ) ) {
            wp_die( -1 );
        }

        $movie_id = self::get_authorized_save_post_id( 'movie' );

        if ( ! $movie_id ) {
            wp_die( -1 );
        }

        try {
            parse_str( wp_unslash( $_POST['data'] ), $data );

            $crew         = MasVideos_Meta_Box_Movie_Data::prepare_crew( $data );
            $classname    = MasVideos_Movie_Factory::get_movie_classname( $movie_id );
            $movie        = new $classname( $movie_id );

            $movie->set_crew( $crew );
            $movie->save();

            if( ! empty( $crew ) ) {
                foreach ( $crew as $key => $person ) {
                    if( ! empty( $person['id'] ) ) {
                        MasVideos_Meta_Box_Person_Data::update_credit( $movie_id, $person['id'], 'movie_crew' );
                    }
                }
            }

            $response = array();

            ob_start();
            $crew       = $movie->get_crew( 'edit' );
            $i          = -1;

            if( isset( $data['person_ids'] ) ) {
                foreach ( $data['person_ids'] as $person_id ) {
                    $person = isset( $crew[ absint( $person_id ) ] ) ? $crew[ absint( $person_id ) ] : false;
                    if ( ! $person ) {
                        continue;
                    }
                    $i++;
                    $metabox_class = array();

                    include( 'admin/meta-boxes/views/html-movie-crew-person.php' );
                }
            }

            $response['html'] = ob_get_clean();

            wp_send_json_success( $response );
        } catch ( Exception $e ) {
            wp_send_json_error( array( 'error' => $e->getMessage() ) );
        }
        wp_die();
    }

    /**
     * Add an source row.
     */
    public static function add_source_movie() {
        ob_start();

        check_ajax_referer( 'add-source-movie', 'security' );

        if ( ! current_user_can( 'edit_movies' ) ) {
            wp_die( -1 );
        }

        $i             = absint( $_POST['i'] );
        $metabox_class = array();
        $source        = array(
            /* translators: %d: source number */
            'name'          => sprintf( __( 'Source %d', 'masvideos' ), $i+1 ),
            'choice'        => '',
            'embed_content' => '',
            'link'          => '',
            'is_affiliate'  => '',
            'quality'       => '',
            'language'      => '',
            'player'        => '',
            'date_added'    => '',
            'position'      => $i,
        );

        include 'admin/meta-boxes/views/html-movie-source.php';
        wp_die();
    }

    /**
     * Save sources via ajax.
     */
    public static function save_sources_movie() {
        check_ajax_referer( 'save-sources-movie', 'security' );

        if ( ! current_user_can( 'edit_movies' ) ) {
            wp_die( -1 );
        }

        $movie_id = self::get_authorized_save_post_id( 'movie' );

        if ( ! $movie_id ) {
            wp_die( -1 );
        }

        try {
            parse_str( wp_unslash( $_POST['data'] ), $data );

            $sources      = MasVideos_Meta_Box_Movie_Data::prepare_sources( $data );
            $classname    = MasVideos_Movie_Factory::get_movie_classname( $movie_id );
            $movie        = new $classname( $movie_id );

            $movie->set_sources( $sources );
            $movie->save();

            $response = array();

            ob_start();
            $sources    = $movie->get_sources( 'edit' );
            $i          = -1;

            foreach ( $data['source_names'] as $source_name ) {
                $source = isset( $sources[ sanitize_title( $source_name ) ] ) ? $sources[ sanitize_title( $source_name ) ] : false;
                if ( ! $source ) {
                    continue;
                }
                $i++;
                $metabox_class = array();

                include( 'admin/meta-boxes/views/html-movie-source.php' );
            }

            $response['html'] = ob_get_clean();

            wp_send_json_success( $response );
        } catch ( Exception $e ) {
            wp_send_json_error( array( 'error' => $e->getMessage() ) );
        }
        wp_die();
    }

    /**
     * Add an attribute row.
     */
    public static function add_attribute_movie() {
        ob_start();

        check_ajax_referer( 'add-attribute-movie', 'security' );

        if ( ! current_user_can( 'edit_movies' ) ) {
            wp_die( -1 );
        }

        $i             = absint( $_POST['i'] );
        $metabox_class = array();
        $attribute     = new MasVideos_Movie_Attribute();

        $attribute->set_id( masvideos_attribute_taxonomy_id_by_name( 'movie', sanitize_text_field( $_POST['taxonomy'] ) ) );
        $attribute->set_name( sanitize_text_field( $_POST['taxonomy'] ) );
        $attribute->set_visible( apply_filters( 'masvideos_attribute_default_visibility', 1 ) );

        if ( $attribute->is_taxonomy() ) {
            $metabox_class[] = 'taxonomy';
            $metabox_class[] = $attribute->get_name();
        }

        include 'admin/meta-boxes/views/html-movie-attribute.php';
        wp_die();
    }

    /**
     * Add a new attribute via ajax function.
     */
    public static function add_new_attribute_movie() {
        check_ajax_referer( 'add-attribute-movie', 'security' );
        self::ajax_add_new_attribute( 'movie' );
    }

    /**
     * Save attributes via ajax.
     */
    public static function save_attributes_movie() {
        check_ajax_referer( 'save-attributes-movie', 'security' );

        if ( ! current_user_can( 'edit_movies' ) ) {
            wp_die( -1 );
        }

        $movie_id = self::get_authorized_save_post_id( 'movie' );

        if ( ! $movie_id ) {
            wp_die( -1 );
        }

        try {
            parse_str( wp_unslash( $_POST['data'] ), $data );

            $attributes   = MasVideos_Meta_Box_Movie_Data::prepare_attributes( $data );
            $classname    = MasVideos_Movie_Factory::get_movie_classname( $movie_id );
            $movie        = new $classname( $movie_id );

            $movie->set_attributes( $attributes );
            $attribute_error = masvideos_save_movie_and_get_attribute_error( $movie );
            if ( $attribute_error ) {
                /* translators: %s: error message */
                wp_send_json_error( array( 'error' => sprintf( __( 'The movie attributes were not changed: %s', 'masvideos' ), $attribute_error->get_error_message() ) ) );
            }

            $response = array();

            ob_start();
            $attributes = $movie->get_attributes( 'edit' );
            $i          = -1;

            foreach ( $data['attribute_names'] as $attribute_name ) {
                $attribute = isset( $attributes[ sanitize_title( $attribute_name ) ] ) ? $attributes[ sanitize_title( $attribute_name ) ] : false;
                if ( ! $attribute ) {
                    continue;
                }
                $i++;
                $metabox_class = array();

                if ( $attribute->is_taxonomy() ) {
                    $metabox_class[] = 'taxonomy';
                    $metabox_class[] = $attribute->get_name();
                }

                include( 'admin/meta-boxes/views/html-movie-attribute.php' );
            }

            $response['html'] = ob_get_clean();

            wp_send_json_success( $response );
        } catch ( Exception $e ) {
            wp_send_json_error( array( 'error' => $e->getMessage() ) );
        }
        wp_die();
    }

    /**
     * Search for movies and echo json.
     *
     * @param string $term (default: '')
     * @param bool   $include_variations in search or not
     */
    public static function json_search_movies( $term = '' ) {
        check_ajax_referer( 'search-movies', 'security' );

        $term = masvideos_clean( empty( $term ) ? wp_unslash( $_GET['term'] ) : $term );

        if ( empty( $term ) ) {
            wp_die();
        }

        if ( ! empty( $_GET['limit'] ) ) {
            $limit = absint( $_GET['limit'] );
        } else {
            $limit = absint( apply_filters( 'masvideos_json_search_limit', 30 ) );
        }

        // Bound the requested limit so a crafted request cannot force an unbounded, expensive query (S-06).
        $max_limit = absint( apply_filters( 'masvideos_json_search_max_limit', 100 ) );
        if ( $max_limit > 0 ) {
            $limit = min( $limit, $max_limit );
        }

        $data_store = MasVideos_Data_Store::load( 'movie' );
        $ids        = $data_store->search_movies( $term, false, $limit );

        if ( ! empty( $_GET['exclude'] ) ) {
            $ids = array_diff( $ids, (array) $_GET['exclude'] );
        }

        if ( ! empty( $_GET['include'] ) ) {
            $ids = array_intersect( $ids, (array) $_GET['include'] );
        }

        $movie_objects = array_filter( array_map( 'masvideos_get_movie', $ids ), 'masvideos_movies_array_filter_readable' );
        $movies        = array();

        foreach ( $movie_objects as $movie_object ) {
            $name = $movie_object->get_name();
            $movies[ $movie_object->get_id() ] = rawurldecode( $name );
        }

        wp_send_json( apply_filters( 'masvideos_json_search_found_movies', $movies ) );
    }

    /**
     * Add an attribute row.
     */
    public static function add_attribute_video() {
        ob_start();

        check_ajax_referer( 'add-attribute-video', 'security' );

        if ( ! current_user_can( 'edit_videos' ) ) {
            wp_die( -1 );
        }

        $i             = absint( $_POST['i'] );
        $metabox_class = array();
        $attribute     = new MasVideos_Video_Attribute();

        $attribute->set_id( masvideos_attribute_taxonomy_id_by_name( 'video', sanitize_text_field( $_POST['taxonomy'] ) ) );
        $attribute->set_name( sanitize_text_field( $_POST['taxonomy'] ) );
        $attribute->set_visible( apply_filters( 'masvideos_attribute_default_visibility', 1 ) );

        if ( $attribute->is_taxonomy() ) {
            $metabox_class[] = 'taxonomy';
            $metabox_class[] = $attribute->get_name();
        }

        include 'admin/meta-boxes/views/html-video-attribute.php';
        wp_die();
    }

    /**
     * Add a new attribute via ajax function.
     */
    public static function add_new_attribute_video() {
        check_ajax_referer( 'add-attribute-video', 'security' );
        self::ajax_add_new_attribute( 'video' );
    }

    /**
     * Save attributes via ajax.
     */
    public static function save_attributes_video() {
        check_ajax_referer( 'save-attributes-video', 'security' );

        if ( ! current_user_can( 'edit_videos' ) ) {
            wp_die( -1 );
        }

        $video_id = self::get_authorized_save_post_id( 'video' );

        if ( ! $video_id ) {
            wp_die( -1 );
        }

        try {
            parse_str( wp_unslash( $_POST['data'] ), $data );

            $attributes   = MasVideos_Meta_Box_Video_Data::prepare_attributes( $data );
            $classname    = MasVideos_Video_Factory::get_video_classname( $video_id );
            $video        = new $classname( $video_id );

            $video->set_attributes( $attributes );
            $video->save();

            $response = array();

            ob_start();
            $attributes = $video->get_attributes( 'edit' );
            $i          = -1;

            foreach ( $data['attribute_names'] as $attribute_name ) {
                $attribute = isset( $attributes[ sanitize_title( $attribute_name ) ] ) ? $attributes[ sanitize_title( $attribute_name ) ] : false;
                if ( ! $attribute ) {
                    continue;
                }
                $i++;
                $metabox_class = array();

                if ( $attribute->is_taxonomy() ) {
                    $metabox_class[] = 'taxonomy';
                    $metabox_class[] = $attribute->get_name();
                }

                include( 'admin/meta-boxes/views/html-video-attribute.php' );
            }

            $response['html'] = ob_get_clean();

            wp_send_json_success( $response );
        } catch ( Exception $e ) {
            wp_send_json_error( array( 'error' => $e->getMessage() ) );
        }
        wp_die();
    }

    /**
     * Search for videos and echo json.
     *
     * @param string $term (default: '')
     * @param bool   $include_variations in search or not
     */
    public static function json_search_videos( $term = '' ) {
        check_ajax_referer( 'search-videos', 'security' );

        $term = masvideos_clean( empty( $term ) ? wp_unslash( $_GET['term'] ) : $term );

        if ( empty( $term ) ) {
            wp_die();
        }

        if ( ! empty( $_GET['limit'] ) ) {
            $limit = absint( $_GET['limit'] );
        } else {
            $limit = absint( apply_filters( 'masvideos_json_search_limit', 30 ) );
        }

        // Bound the requested limit so a crafted request cannot force an unbounded, expensive query (S-06).
        $max_limit = absint( apply_filters( 'masvideos_json_search_max_limit', 100 ) );
        if ( $max_limit > 0 ) {
            $limit = min( $limit, $max_limit );
        }

        $data_store = MasVideos_Data_Store::load( 'video' );
        $ids        = $data_store->search_videos( $term, false, $limit );

        if ( ! empty( $_GET['exclude'] ) ) {
            $ids = array_diff( $ids, (array) $_GET['exclude'] );
        }

        if ( ! empty( $_GET['include'] ) ) {
            $ids = array_intersect( $ids, (array) $_GET['include'] );
        }

        $video_objects = array_filter( array_map( 'masvideos_get_video', $ids ), 'masvideos_videos_array_filter_readable' );
        $videos        = array();

        foreach ( $video_objects as $video_object ) {
            $name = $video_object->get_name();
            $videos[ $video_object->get_id() ] = rawurldecode( $name );
        }

        wp_send_json( apply_filters( 'masvideos_json_search_found_videos', $videos ) );
    }

    /**
     * AJAX toggle tv show to playlist.
     */
    public static function toggle_tv_show_playlist() {
        ob_start();

        list( $playlist_id, $tv_show_id ) = self::validate_playlist_toggle_request( 'tv_show_playlist', 'tv_show', 'tv_show_id' );

        $delete = isset( $_POST['delete'] ) && is_scalar( $_POST['delete'] ) ? masvideos_string_to_bool( wp_unslash( $_POST['delete'] ) ) : false;

        if( $delete ) {
            $tv_show_playlist = masvideos_remove_tv_show_from_playlist( $playlist_id, $tv_show_id );
        } else {
            $tv_show_playlist = masvideos_add_tv_show_to_playlist( $playlist_id, $tv_show_id );
        }

        if( $tv_show_playlist ) {
            $data = array(
                'success'       => true,
            );
        } else {
            $data = array(
                'error'         => true,
                'tv_show_url'   => apply_filters( 'masvideos_toggle_tv_show_playlist_redirect_after_error', get_permalink( $tv_show_id ), $tv_show_id ),
            );
        }

        wp_send_json( $data );
    }

    /**
     * AJAX toggle video to playlist.
     */
    public static function toggle_video_playlist() {
        ob_start();

        list( $playlist_id, $video_id ) = self::validate_playlist_toggle_request( 'video_playlist', 'video', 'video_id' );

        $delete = isset( $_POST['delete'] ) && is_scalar( $_POST['delete'] ) ? masvideos_string_to_bool( wp_unslash( $_POST['delete'] ) ) : false;

        if( $delete ) {
            $video_playlist = masvideos_remove_video_from_playlist( $playlist_id, $video_id );
        } else {
            $video_playlist = masvideos_add_video_to_playlist( $playlist_id, $video_id );
        }

        if( $video_playlist ) {
            $data = array(
                'success'       => true,
            );
        } else {
            $data = array(
                'error'         => true,
                'video_url'     => apply_filters( 'masvideos_toggle_video_playlist_redirect_after_error', get_permalink( $video_id ), $video_id ),
            );
        }

        wp_send_json( $data );
    }

    /**
     * AJAX toggle movie to playlist.
     */
    public static function toggle_movie_playlist() {
        ob_start();

        list( $playlist_id, $movie_id ) = self::validate_playlist_toggle_request( 'movie_playlist', 'movie', 'movie_id' );

        $delete = isset( $_POST['delete'] ) && is_scalar( $_POST['delete'] ) ? masvideos_string_to_bool( wp_unslash( $_POST['delete'] ) ) : false;

        if( $delete ) {
            $movie_playlist = masvideos_remove_movie_from_playlist( $playlist_id, $movie_id );
        } else {
            $movie_playlist = masvideos_add_movie_to_playlist( $playlist_id, $movie_id );
        }

        if( $movie_playlist ) {
            $data = array(
                'success'       => true,
            );
        } else {
            $data = array(
                'error'         => true,
                'movie_url'     => apply_filters( 'masvideos_toggle_movie_playlist_redirect_after_error', get_permalink( $movie_id ), $movie_id ),
            );
        }

        wp_send_json( $data );
    }
}

MasVideos_AJAX::init();

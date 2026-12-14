<?php
/**
 * MasVideos Core Functions
 *
 * General core functions available on both the front-end and admin.
 *
 * @package MasVideos\Functions
 * @version 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Include core functions (available in both admin and frontend).
require MASVIDEOS_ABSPATH . 'includes/masvideos-conditional-functions.php';
require MASVIDEOS_ABSPATH . 'includes/masvideos-user-functions.php';
require MASVIDEOS_ABSPATH . 'includes/masvideos-deprecated-functions.php';
require MASVIDEOS_ABSPATH . 'includes/masvideos-formatting-functions.php';
require MASVIDEOS_ABSPATH . 'includes/masvideos-account-functions.php';
require MASVIDEOS_ABSPATH . 'includes/masvideos-term-functions.php';
require MASVIDEOS_ABSPATH . 'includes/masvideos-attribute-functions.php';
require MASVIDEOS_ABSPATH . 'includes/masvideos-page-functions.php';
require MASVIDEOS_ABSPATH . 'includes/masvideos-person-functions.php';
require MASVIDEOS_ABSPATH . 'includes/masvideos-episode-functions.php';
require MASVIDEOS_ABSPATH . 'includes/masvideos-tv-show-functions.php';
require MASVIDEOS_ABSPATH . 'includes/masvideos-tv-show-playlist-functions.php';
require MASVIDEOS_ABSPATH . 'includes/masvideos-video-functions.php';
require MASVIDEOS_ABSPATH . 'includes/masvideos-video-playlist-functions.php';
require MASVIDEOS_ABSPATH . 'includes/masvideos-movie-functions.php';
require MASVIDEOS_ABSPATH . 'includes/masvideos-movie-playlist-functions.php';
require MASVIDEOS_ABSPATH . 'includes/masvideos-rest-functions.php';
require MASVIDEOS_ABSPATH . 'includes/masvideos-widget-functions.php';

/**
 * Define a constant if it is not already defined.
 *
 * @since 1.0.0
 * @param string $name  Constant name.
 * @param string $value Value.
 */
function masvideos_maybe_define_constant( $name, $value ) {
    if ( ! defined( $name ) ) {
        define( $name, $value );
    }
}

/**
 * Validate a MasVideos template slug/name for safe path construction.
 *
 * Rejects anything that could be used to escape the template directories: non-strings,
 * empty values, null/control bytes, backslashes, stream wrappers (scheme://), absolute
 * paths (POSIX or Windows), parent-directory traversal, empty/dot path segments, and any
 * character outside a conservative allowlist. Forward-slash separated sub-directories are
 * permitted (e.g. "myaccount/edit-video"), but the value may not begin or end with a slash.
 *
 * This is FORMAT validation only. Callers must still confirm the resolved file lives inside
 * an allowed base directory — see masvideos_template_path_is_allowed(). Neither
 * sanitize_file_name() nor sanitize_key() is relied upon here, as neither prevents traversal.
 *
 * @since 1.3.5
 * @param string $name Template slug or name (with or without a trailing ".php").
 * @return bool True when the name is safe to use for path construction.
 */
function masvideos_is_valid_template_name( $name ) {
    if ( ! is_string( $name ) || '' === $name ) {
        return false;
    }

    // Null bytes / control characters.
    if ( preg_match( '/[\x00-\x1f\x7f]/', $name ) ) {
        return false;
    }

    // Backslashes (Windows separators / UNC).
    if ( false !== strpos( $name, '\\' ) ) {
        return false;
    }

    // Stream wrappers such as php://, phar://, data://, http://.
    if ( preg_match( '#^[a-z][a-z0-9+.\-]*://#i', $name ) ) {
        return false;
    }

    // Absolute paths (POSIX "/..." or Windows "C:...").
    if ( '/' === $name[0] || preg_match( '#^[a-z]:#i', $name ) ) {
        return false;
    }

    // Conservative allowlist: must start alphanumeric/underscore; thereafter letters,
    // digits, underscore, hyphen, dot and the "/" separator only.
    if ( ! preg_match( '#^[A-Za-z0-9_][A-Za-z0-9/_.-]*$#', $name ) ) {
        return false;
    }

    // Reject traversal, empty and current/parent-directory segments.
    foreach ( explode( '/', $name ) as $segment ) {
        if ( '' === $segment || '.' === $segment || '..' === $segment ) {
            return false;
        }
    }

    return true;
}

/**
 * Determine whether a resolved template file path is inside an allowed template directory.
 *
 * Canonicalises the path with realpath() (which also resolves symlinks) and requires it to
 * be, or to be a descendant of, one of the allowed base directories: the active (child)
 * theme, the parent theme, the plugin's own templates directory, and any explicitly supplied
 * trusted bases. The comparison is separator-aware, so a sibling directory whose name merely
 * shares a prefix (e.g. ".../masvideos-evil" vs ".../masvideos") cannot pass, and a symlink
 * that points outside the allowed bases is rejected.
 *
 * @since 1.3.5
 * @param string $path        Candidate (already resolved) file path.
 * @param array  $extra_bases Additional trusted base directories supplied by the caller.
 * @return bool
 */
function masvideos_template_path_is_allowed( $path, $extra_bases = array() ) {
    if ( ! is_string( $path ) || '' === $path ) {
        return false;
    }

    $real = realpath( $path );

    if ( false === $real || ! is_file( $real ) ) {
        return false;
    }

    $bases = array_merge(
        array(
            get_stylesheet_directory(),
            get_template_directory(),
            MasVideos()->plugin_path() . '/templates',
        ),
        (array) $extra_bases
    );

    /**
     * Filter the directories a MasVideos template may be loaded from.
     *
     * @since 1.3.5
     * @param string[] $bases Absolute base directories.
     */
    $bases = apply_filters( 'masvideos_allowed_template_directories', $bases );

    foreach ( $bases as $base ) {
        if ( ! is_string( $base ) || '' === $base ) {
            continue;
        }

        $base_real = realpath( $base );

        if ( false === $base_real ) {
            continue;
        }

        if ( $real === $base_real || 0 === strpos( $real, $base_real . DIRECTORY_SEPARATOR ) ) {
            return true;
        }
    }

    return false;
}

/**
 * Get template part (for templates like the shop-loop).
 *
 * MASVIDEOS_TEMPLATE_DEBUG_MODE will prevent overrides in themes from taking priority.
 *
 * @access public
 * @param mixed  $slug Template slug.
 * @param string $name Template name (default: '').
 */
function masvideos_get_template_part( $slug, $name = '' ) {
    // Reject unsafe slugs/names before building any path (defence-in-depth layer 1).
    if ( ! masvideos_is_valid_template_name( $slug ) || ( '' !== $name && ! masvideos_is_valid_template_name( (string) $name ) ) ) {
        return;
    }

    $template = '';

    // Look in yourtheme/slug-name.php and yourtheme/masvideos/slug-name.php.
    if ( $name && ! MASVIDEOS_TEMPLATE_DEBUG_MODE ) {
        $template = locate_template( array( "{$slug}-{$name}.php", MasVideos()->template_path() . "{$slug}-{$name}.php" ) );
    }

    // Get default slug-name.php.
    if ( ! $template && $name && file_exists( MasVideos()->plugin_path() . "/templates/{$slug}-{$name}.php" ) ) {
        $template = MasVideos()->plugin_path() . "/templates/{$slug}-{$name}.php";
    }

    // If template file doesn't exist, look in yourtheme/slug.php and yourtheme/masvideos/slug.php.
    if ( ! $template && ! MASVIDEOS_TEMPLATE_DEBUG_MODE ) {
        $template = locate_template( array( "{$slug}.php", MasVideos()->template_path() . "{$slug}.php" ) );
    }

    // Get default slug.php
    if ( ! $template && ! MASVIDEOS_TEMPLATE_DEBUG_MODE ) {
        $template = MasVideos()->plugin_path() . "/templates/{$slug}.php";
    }

    // Allow 3rd party plugins to filter template file from their plugin.
    $template = apply_filters( 'masvideos_get_template_part', $template, $slug, $name );

    // Containment check (defence-in-depth layer 2): only load files inside an allowed base
    // directory. This also covers a path injected by the filter above, rejects symlink
    // escapes, and fails gracefully (no load) for a missing or disallowed file.
    if ( $template && masvideos_template_path_is_allowed( $template ) ) {
        load_template( $template, false );
    }
}

/**
 * Get other templates (e.g. movie attributes) passing attributes and including the file.
 *
 * @access public
 * @param string $template_name Template name.
 * @param array  $args          Arguments. (default: array).
 * @param string $template_path Template path. (default: '').
 * @param string $default_path  Default path. (default: '').
 */
function masvideos_get_template( $template_name, $args = array(), $template_path = '', $default_path = '' ) {
    // Reject unsafe template names before building any path.
    if ( ! masvideos_is_valid_template_name( $template_name ) ) {
        _doing_it_wrong( __FUNCTION__, esc_html__( 'Invalid template name.', 'masvideos' ), '1.3.5' );
        return;
    }

    if ( ! empty( $args ) && is_array( $args ) ) {
        extract( $args ); // @codingStandardsIgnoreLine
    }

    $located = masvideos_locate_template( $template_name, $template_path, $default_path );

    // Any explicitly supplied (trusted, caller-hardcoded) paths are allowed bases too.
    $extra_bases = array_filter( array( $template_path, $default_path ) );

    // Containment check: the file must exist inside an allowed base directory. Fails
    // gracefully — and without exposing the resolved filesystem path — otherwise.
    if ( ! masvideos_template_path_is_allowed( $located, $extra_bases ) ) {
        /* translators: %s template name */
        _doing_it_wrong( __FUNCTION__, sprintf( __( '%s does not exist.', 'masvideos' ), '<code>' . esc_html( $template_name ) . '</code>' ), '1.0.0' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Intentional <code> markup; the only dynamic value ($template_name) is escaped with esc_html().
        return;
    }

    // Allow 3rd party plugin filter template file from their plugin.
    $located = apply_filters( 'masvideos_get_template', $located, $template_name, $args, $template_path, $default_path );

    // Re-validate containment after the filter, in case the path was changed.
    if ( ! masvideos_template_path_is_allowed( $located, $extra_bases ) ) {
        return;
    }

    do_action( 'masvideos_before_template_part', $template_name, $template_path, $located, $args );

    include $located;

    do_action( 'masvideos_after_template_part', $template_name, $template_path, $located, $args );
}

/**
 * Like masvideos_get_template, but returns the HTML instead of outputting.
 *
 * @see masvideos_get_template
 * @since 1.0.0
 * @param string $template_name Template name.
 * @param array  $args          Arguments. (default: array).
 * @param string $template_path Template path. (default: '').
 * @param string $default_path  Default path. (default: '').
 *
 * @return string
 */
function masvideos_get_template_html( $template_name, $args = array(), $template_path = '', $default_path = '' ) {
    ob_start();
    masvideos_get_template( $template_name, $args, $template_path, $default_path );
    return ob_get_clean();
}

/**
 * Locate a template and return the path for inclusion.
 *
 * This is the load order:
 *
 * yourtheme/$template_path/$template_name
 * yourtheme/$template_name
 * $default_path/$template_name
 *
 * @access public
 * @param string $template_name Template name.
 * @param string $template_path Template path. (default: '').
 * @param string $default_path  Default path. (default: '').
 * @return string
 */
function masvideos_locate_template( $template_name, $template_path = '', $default_path = '' ) {
    // Reject unsafe template names up front so callers degrade gracefully.
    if ( ! masvideos_is_valid_template_name( $template_name ) ) {
        return '';
    }

    if ( ! $template_path ) {
        $template_path = MasVideos()->template_path();
    }

    if ( ! $default_path ) {
        $default_path = MasVideos()->plugin_path() . '/templates/';
    }

    // Look within passed path within the theme - this is priority.
    $template = locate_template(
        array(
            trailingslashit( $template_path ) . $template_name,
            $template_name,
        )
    );

    // Get default template/.
    if ( ! $template || MASVIDEOS_TEMPLATE_DEBUG_MODE ) {
        $template = $default_path . $template_name;
    }

    // Return what we found.
    return apply_filters( 'masvideos_locate_template', $template, $template_name, $template_path );
}

/**
 * Whether the current user may read a given playlist referenced by an externally supplied ID.
 *
 * Used to gate rendering of playlist data (title, item count, items, permalink) that is
 * requested via a request parameter rather than by viewing the playlist post directly.
 *
 * Rules:
 * - The ID must resolve to a real post of the expected playlist post type.
 * - A publicly-visible playlist (a "public" visibility status, i.e. 'publish') is readable
 *   by anyone, including anonymous visitors.
 * - Any other status (e.g. 'private') is readable only by the playlist's author or by a user
 *   with the object-specific read capability (read_private_{type}s via map_meta_cap).
 *
 * @since 1.3.5
 * @param int    $id            Playlist post ID (untrusted).
 * @param string $expected_type One of movie_playlist|video_playlist|tv_show_playlist.
 * @return bool
 */
function masvideos_current_user_can_read_playlist( $id, $expected_type ) {
    $id = absint( $id );

    if ( ! $id ) {
        return false;
    }

    $post = get_post( $id );

    if ( ! $post instanceof WP_Post || $post->post_type !== $expected_type ) {
        return false;
    }

    /**
     * Playlist statuses considered publicly readable.
     *
     * @since 1.3.5
     * @param string[] $statuses      Public statuses.
     * @param string   $expected_type Playlist post type.
     */
    $public_statuses = (array) apply_filters( 'masvideos_public_playlist_statuses', array( 'publish' ), $expected_type );

    if ( in_array( $post->post_status, $public_statuses, true ) ) {
        return true;
    }

    // Only 'private' playlists are privately readable. Any other non-public state — notably
    // 'trash', but also draft/pending/future/auto-draft — is NEVER exposed through an
    // externally supplied playlist ID, even to the owner or an administrator.
    $private_statuses = (array) apply_filters( 'masvideos_private_playlist_statuses', array( 'private' ), $expected_type );

    if ( ! in_array( $post->post_status, $private_statuses, true ) ) {
        return false;
    }

    $user_id = get_current_user_id();

    if ( $user_id && (int) $post->post_author === $user_id ) {
        return true;
    }

    return current_user_can( 'read_post', $id );
}

/**
 * Get rounding precision for internal MasVideos calculations.
 * Will increase the precision of masvideos_get_price_decimals by 2 decimals, unless MASVIDEOS_ROUNDING_PRECISION is set to a higher number.
 *
 * @since 1.0.0
 * @return int
 */
function masvideos_get_rounding_precision() {
    $precision = masvideos_get_price_decimals() + 2;
    if ( defined( 'MASVIDEOS_ROUNDING_PRECISION' ) && absint( MASVIDEOS_ROUNDING_PRECISION ) > $precision ) {
        $precision = absint( MASVIDEOS_ROUNDING_PRECISION );
    }
    return $precision;
}

/**
 * Add precision to a number and return a number.
 *
 * @since  1.0.0
 * @param  float $value Number to add precision to.
 * @param  bool  $round If should round after adding precision.
 * @return int|float
 */
function masvideos_add_number_precision( $value, $round = true ) {
    $cent_precision = pow( 10, masvideos_get_price_decimals() );
    $value          = $value * $cent_precision;
    return $round ? round( $value, masvideos_get_rounding_precision() - masvideos_get_price_decimals() ) : $value;
}

/**
 * Remove precision from a number and return a float.
 *
 * @since  1.0.0
 * @param  float $value Number to add precision to.
 * @return float
 */
function masvideos_remove_number_precision( $value ) {
    $cent_precision = pow( 10, masvideos_get_price_decimals() );
    return $value / $cent_precision;
}

/**
 * Add precision to an array of number and return an array of int.
 *
 * @since  1.0.0
 * @param  array $value Number to add precision to.
 * @param  bool  $round Should we round after adding precision?.
 * @return int
 */
function masvideos_add_number_precision_deep( $value, $round = true ) {
    if ( is_array( $value ) ) {
        foreach ( $value as $key => $subvalue ) {
            $value[ $key ] = masvideos_add_number_precision_deep( $subvalue, $round );
        }
    } else {
        $value = masvideos_add_number_precision( $value, $round );
    }
    return $value;
}

/**
 * Remove precision from an array of number and return an array of int.
 *
 * @since  1.0.0
 * @param  array $value Number to add precision to.
 * @return int
 */
function masvideos_remove_number_precision_deep( $value ) {
    if ( is_array( $value ) ) {
        foreach ( $value as $key => $subvalue ) {
            $value[ $key ] = masvideos_remove_number_precision_deep( $subvalue );
        }
    } else {
        $value = masvideos_remove_number_precision( $value );
    }
    return $value;
}

/**
 * Wrapper for set_time_limit to see if it is enabled.
 *
 * @since 1.0.0
 * @param int $limit Time limit.
 */
function masvideos_set_time_limit( $limit = 0 ) {
    if ( function_exists( 'set_time_limit' ) && false === strpos( ini_get( 'disable_functions' ), 'set_time_limit' ) && ! ini_get( 'safe_mode' ) ) { // phpcs:ignore PHPCompatibility.PHP.DeprecatedIniDirectives.safe_modeDeprecatedRemoved
        @set_time_limit( $limit ); // @codingStandardsIgnoreLine
    }
}

/**
 * Wrapper for nocache_headers which also disables page caching.
 *
 * @since 1.0.0
 */
function masvideos_nocache_headers() {
    MasVideos_Cache_Helper::set_nocache_constants();
    nocache_headers();
}

/**
 * Get permalink settings for things like videos and taxonomies.
 *
 * This is more inline with WP core behavior which does not localize slugs.
 *
 * @since  1.0.0
 * @return array
 */
function masvideos_get_permalink_structure() {
    $saved_permalinks = (array) get_option( 'masvideos_permalinks', array() );
    $permalinks       = wp_parse_args(
        array_filter( $saved_permalinks ), array(
            'video_base'                   => _x( 'video', 'slug', 'masvideos' ),
            'video_category_base'          => _x( 'video-category', 'slug', 'masvideos' ),
            'video_tag_base'               => _x( 'video-tag', 'slug', 'masvideos' ),
            'video_attribute_base'         => '',
            'video_playlist_base'          => _x( 'video-playlist', 'slug', 'masvideos' ),
            'movie_base'                   => _x( 'movie', 'slug', 'masvideos' ),
            'movie_genre_base'             => _x( 'movie-genre', 'slug', 'masvideos' ),
            'movie_tag_base'               => _x( 'movie-tag', 'slug', 'masvideos' ),
            'movie_attribute_base'         => '',
            'movie_playlist_base'          => _x( 'movie-playlist', 'slug', 'masvideos' ),
            'tv_show_base'                 => _x( 'tv-show', 'slug', 'masvideos' ),
            'tv_show_genre_base'           => _x( 'tv-show-genre', 'slug', 'masvideos' ),
            'tv_show_tag_base'             => _x( 'tv-show-tag', 'slug', 'masvideos' ),
            'tv_show_attribute_base'       => '',
            'tv_show_playlist_base'        => _x( 'tv-show-playlist', 'slug', 'masvideos' ),
            'episode_base'                 => _x( 'episode', 'slug', 'masvideos' ),
            'episode_genre_base'           => _x( 'episode-genre', 'slug', 'masvideos' ),
            'episode_tag_base'             => _x( 'episode-tag', 'slug', 'masvideos' ),
            'episode_attribute_base'       => '',
            'person_base'                  => _x( 'person', 'slug', 'masvideos' ),
            'person_category_base'         => _x( 'person-category', 'slug', 'masvideos' ),
            'person_tag_base'              => _x( 'person-tag', 'slug', 'masvideos' ),
            'person_attribute_base'        => '',
        )
    );

    if ( $saved_permalinks !== $permalinks ) {
        update_option( 'masvideos_permalinks', $permalinks );
    }

    $permalinks['video_rewrite_slug']               = untrailingslashit( $permalinks['video_base'] );
    $permalinks['video_category_rewrite_slug']      = untrailingslashit( $permalinks['video_category_base'] );
    $permalinks['video_tag_rewrite_slug']           = untrailingslashit( $permalinks['video_tag_base'] );
    $permalinks['video_attribute_rewrite_slug']     = untrailingslashit( $permalinks['video_attribute_base'] );
    $permalinks['video_playlist_rewrite_slug']      = untrailingslashit( $permalinks['video_playlist_base'] );

    $permalinks['movie_rewrite_slug']               = untrailingslashit( $permalinks['movie_base'] );
    $permalinks['movie_genre_rewrite_slug']         = untrailingslashit( $permalinks['movie_genre_base'] );
    $permalinks['movie_tag_rewrite_slug']           = untrailingslashit( $permalinks['movie_tag_base'] );
    $permalinks['movie_attribute_rewrite_slug']     = untrailingslashit( $permalinks['movie_attribute_base'] );
    $permalinks['movie_playlist_rewrite_slug']      = untrailingslashit( $permalinks['movie_playlist_base'] );

    $permalinks['tv_show_rewrite_slug']             = untrailingslashit( $permalinks['tv_show_base'] );
    $permalinks['tv_show_genre_rewrite_slug']       = untrailingslashit( $permalinks['tv_show_genre_base'] );
    $permalinks['tv_show_tag_rewrite_slug']         = untrailingslashit( $permalinks['tv_show_tag_base'] );
    $permalinks['tv_show_attribute_rewrite_slug']   = untrailingslashit( $permalinks['tv_show_attribute_base'] );
    $permalinks['tv_show_playlist_rewrite_slug']    = untrailingslashit( $permalinks['tv_show_playlist_base'] );

    $permalinks['episode_rewrite_slug']             = untrailingslashit( $permalinks['episode_base'] );
    $permalinks['episode_genre_rewrite_slug']       = untrailingslashit( $permalinks['episode_genre_base'] );
    $permalinks['episode_tag_rewrite_slug']         = untrailingslashit( $permalinks['episode_tag_base'] );
    $permalinks['episode_attribute_rewrite_slug']   = untrailingslashit( $permalinks['episode_attribute_base'] );

    $permalinks['person_rewrite_slug']              = untrailingslashit( $permalinks['person_base'] );
    $permalinks['person_category_rewrite_slug']     = untrailingslashit( $permalinks['person_category_base'] );
    $permalinks['person_tag_rewrite_slug']          = untrailingslashit( $permalinks['person_tag_base'] );
    $permalinks['person_attribute_rewrite_slug']    = untrailingslashit( $permalinks['person_attribute_base'] );

    return $permalinks;
}

/**
 * Switch MasVideos to site language.
 *
 * @since 1.0.2
 */
function masvideos_switch_to_site_locale() {
    if ( function_exists( 'switch_to_locale' ) ) {
        switch_to_locale( get_locale() );

        // Filter on plugin_locale so load_plugin_textdomain loads the correct locale.
        add_filter( 'plugin_locale', 'get_locale' );

        // Init MasVideos locale.
        MasVideos()->load_plugin_textdomain();
    }
}

/**
 * Switch MasVideos language to original.
 *
 * @since 1.0.2
 */
function masvideos_restore_locale() {
    if ( function_exists( 'restore_previous_locale' ) ) {
        restore_previous_locale();

        // Remove filter.
        remove_filter( 'plugin_locale', 'get_locale' );

        // Init MasVideos locale.
        MasVideos()->load_plugin_textdomain();
    }
}

/**
 * Get an item of post data if set, otherwise return a default value.
 *
 * @since  1.0.3
 * @param  string $key     Meta key.
 * @param  string $default Default value.
 * @return mixed Value sanitized by masvideos_clean.
 */
function masvideos_get_post_data_by_key( $key, $default = '' ) {
    return masvideos_clean( wp_unslash( masvideos_get_var( $_POST[ $key ], $default ) ) ); // @codingStandardsIgnoreLine
}

/**
 * Get data if set, otherwise return a default value or null. Prevents notices when data is not set.
 *
 * @since  1.0.0
 * @param  mixed  $var     Variable.
 * @param  string $default Default value.
 * @return mixed
 */
function masvideos_get_var( &$var, $default = null ) {
    return isset( $var ) ? $var : $default;
}

/**
 * Return the html selected attribute if stringified $value is found in array of stringified $options
 * or if stringified $value is the same as scalar stringified $options.
 *
 * @param string|int       $value   Value to find within options.
 * @param string|int|array $options Options to go through when looking for value.
 * @return string
 */
function masvideos_selected( $value, $options ) {
    if ( is_array( $options ) ) {
        $options = array_map( 'strval', $options );
        return selected( in_array( (string) $value, $options, true ), true, false );
    }

    return selected( $value, $options, false );
}

/**
 * Display a MasVideos help tip.
 *
 * @since  1.0.0
 *
 * @param  string $tip        Help tip text.
 * @param  bool   $allow_html Allow sanitized HTML if true or escape.
 * @return string
 */
function masvideos_help_tip( $tip, $allow_html = false ) {
    if ( $allow_html ) {
        $tip = masvideos_sanitize_tooltip( $tip );
    } else {
        $tip = esc_attr( $tip );
    }

    return '<span class="masvideos-help-tip" data-tip="' . $tip . '"></span>';
}

/**
 * Return "theme support" values from the current theme, if set.
 *
 * @since  1.0.0
 * @param  string $prop Name of prop (or key::subkey for arrays of props) if you want a specific value. Leave blank to get all props as an array.
 * @param  mixed  $default Optional value to return if the theme does not declare support for a prop.
 * @return mixed  Value of prop(s).
 */
function masvideos_get_theme_support( $prop = '', $default = null ) {
    $theme_support = get_theme_support( 'masvideos' );
    $theme_support = is_array( $theme_support ) ? $theme_support[0] : false;

    if ( ! $theme_support ) {
        return $default;
    }

    if ( $prop ) {
        $prop_stack = explode( '::', $prop );
        $prop_key   = array_shift( $prop_stack );

        if ( isset( $theme_support[ $prop_key ] ) ) {
            $value = $theme_support[ $prop_key ];

            if ( count( $prop_stack ) ) {
                foreach ( $prop_stack as $prop_key ) {
                    if ( is_array( $value ) && isset( $value[ $prop_key ] ) ) {
                        $value = $value[ $prop_key ];
                    } else {
                        $value = $default;
                        break;
                    }
                }
            }
        } else {
            $value = $default;
        }

        return $value;
    }

    return $theme_support;
}

/**
 * Get an image size by name or defined dimensions.
 *
 * The returned variable is filtered by masvideos_get_image_size_{image_size} filter to
 * allow 3rd party customisation.
 *
 * Sizes defined by the theme take priority over settings. Settings are hidden when a theme
 * defines sizes.
 *
 * @param array|string $image_size Name of the image size to get, or an array of dimensions.
 * @return array Array of dimensions including width, height, and cropping mode. Cropping mode is 0 for no crop, and 1 for hard crop.
 */
function masvideos_get_image_size( $image_size ) {
    $size = array(
        'width'  => 600,
        'height' => 600,
        'crop'   => 1,
    );

    if ( is_array( $image_size ) ) {
        $size       = array(
            'width'  => isset( $image_size[0] ) ? absint( $image_size[0] ) : 600,
            'height' => isset( $image_size[1] ) ? absint( $image_size[1] ) : 600,
            'crop'   => isset( $image_size[2] ) ? absint( $image_size[2] ) : 1,
        );
        $image_size = $size['width'] . '_' . $size['height'];
    } else {
        $image_size = str_replace( 'masvideos_', '', $image_size );

        if ( 'video_large' === $image_size ) {
            $size['width']  = absint( masvideos_get_theme_support( 'image_sizes::video_large::width', 600 ) );
            $size['height'] = absint( masvideos_get_theme_support( 'image_sizes::video_large::height', 600 ) );
            $size['crop']   = absint( masvideos_get_theme_support( 'image_sizes::video_large::crop', 1 ) );

        } elseif ( 'video_medium' === $image_size ) {
            $size['width']  = absint( masvideos_get_theme_support( 'image_sizes::video_medium::width', 300 ) );
            $size['height'] = absint( masvideos_get_theme_support( 'image_sizes::video_medium::height', 300 ) );
            $size['crop']   = absint( masvideos_get_theme_support( 'image_sizes::video_medium::crop', 1 ) );

        } elseif ( 'video_thumbnail' === $image_size ) {
            $size['width']  = absint( masvideos_get_theme_support( 'image_sizes::video_thumbnail::width', 100 ) );
            $size['height'] = absint( masvideos_get_theme_support( 'image_sizes::video_thumbnail::height', 100 ) );
            $size['crop']   = absint( masvideos_get_theme_support( 'image_sizes::video_thumbnail::crop', 1 ) );

        } elseif ( 'movie_large' === $image_size ) {
            $size['width']  = absint( masvideos_get_theme_support( 'image_sizes::movie_large::width', 600 ) );
            $size['height'] = absint( masvideos_get_theme_support( 'image_sizes::movie_large::height', 600 ) );
            $size['crop']   = absint( masvideos_get_theme_support( 'image_sizes::movie_large::crop', 1 ) );

        } elseif ( 'movie_medium' === $image_size ) {
            $size['width']  = absint( masvideos_get_theme_support( 'image_sizes::movie_medium::width', 300 ) );
            $size['height'] = absint( masvideos_get_theme_support( 'image_sizes::movie_medium::height', 300 ) );
            $size['crop']   = absint( masvideos_get_theme_support( 'image_sizes::movie_medium::crop', 1 ) );

        } elseif ( 'movie_thumbnail' === $image_size ) {
            $size['width']  = absint( masvideos_get_theme_support( 'image_sizes::movie_thumbnail::width', 100 ) );
            $size['height'] = absint( masvideos_get_theme_support( 'image_sizes::movie_thumbnail::height', 100 ) );
            $size['crop']   = absint( masvideos_get_theme_support( 'image_sizes::movie_thumbnail::crop', 1 ) );

        }
    }

    return apply_filters( 'masvideos_get_image_size_' . $image_size, $size );
}

/**
 * Queue some JavaScript code to be output in the footer.
 *
 * @param string $code Code.
 */
function masvideos_enqueue_js( $code ) {
    global $masvideos_queued_js;

    if ( empty( $masvideos_queued_js ) ) {
        $masvideos_queued_js = '';
    }

    $masvideos_queued_js .= "\n" . $code . "\n";
}

/**
 * Output any queued javascript code in the footer.
 */
function masvideos_print_js() {
    global $masvideos_queued_js;

    if ( ! empty( $masvideos_queued_js ) ) {
        // Sanitize.
        $masvideos_queued_js = wp_check_invalid_utf8( $masvideos_queued_js );
        $masvideos_queued_js = preg_replace( '/&#(x)?0*(?(1)27|39);?/i', "'", $masvideos_queued_js );
        $masvideos_queued_js = str_replace( "\r", '', $masvideos_queued_js );

        $js = "<!-- MasVideos JavaScript -->\n<script type=\"text/javascript\">\njQuery(function($) { $masvideos_queued_js });\n</script>\n";

        /**
         * Queued jsfilter.
         *
         * @since 2.6.0
         * @param string $js JavaScript code.
         */
        echo apply_filters( 'masvideos_queued_js', $js ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Inline JavaScript queued by the plugin for output inside a <script> block; escaping as HTML would corrupt the script.

        unset( $masvideos_queued_js );
    }
}

/**
 * Set a cookie - wrapper for setcookie using WP constants.
 *
 * Defaults the Secure flag to is_ssl() and HttpOnly to true, and sets SameSite=Lax, so cookies set
 * through this helper carry sensible security attributes (MV-20). Each is filterable. The
 * options-array form of setcookie() (PHP 7.3+) is used so SameSite can be expressed on PHP 7.4.
 *
 * @param  string       $name     Name of the cookie being set.
 * @param  string       $value    Value of the cookie.
 * @param  integer      $expire   Expiry of the cookie.
 * @param  bool|null    $secure   Whether the cookie should be served only over https. Null uses is_ssl().
 * @param  bool         $httponly Whether the cookie should be served only over HTTP (not JS).
 */
function masvideos_setcookie( $name, $value, $expire = 0, $secure = null, $httponly = true ) {
    if ( is_null( $secure ) ) {
        $secure = is_ssl();
    }

    if ( ! headers_sent() ) {
        $options = array(
            'expires'  => (int) $expire,
            'path'     => COOKIEPATH ? COOKIEPATH : '/',
            'domain'   => COOKIE_DOMAIN,
            'secure'   => (bool) $secure,
            'httponly' => (bool) apply_filters( 'masvideos_cookie_httponly', $httponly, $name, $value, $expire, $secure ),
            'samesite' => apply_filters( 'masvideos_cookie_samesite', 'Lax', $name, $value, $expire, $secure ),
        );

        setcookie( $name, $value, $options );
    } elseif ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
        headers_sent( $file, $line );
        trigger_error( "{$name} cookie cannot be set - headers already sent by {$file} on line {$line}", E_USER_NOTICE ); // @codingStandardsIgnoreLine
    }
}

/**
 * Check is Episode posttype has archive
 *
 * @return bool
 */
function masvideos_is_episode_archive() {
    return apply_filters( 'masvideos_is_episode_archive', false );
}

/**
 * Check if a MasVideos custom post type is enabled.
 *
 * @param string $post_type Post type slug.
 * @return bool
 */
function masvideos_is_post_type_enabled( $post_type ) {
    if ( ! is_string( $post_type ) ) {
        return false;
    }

    static $option_map = array(
        'movie'            => 'masvideos_disable_movies',
        'movie_playlist'   => 'masvideos_disable_movies',
        'tv_show'          => 'masvideos_disable_tv_shows',
        'tv_show_playlist' => 'masvideos_disable_tv_shows',
        'episode'          => 'masvideos_disable_tv_shows',
        'video'            => 'masvideos_disable_videos',
        'video_playlist'   => 'masvideos_disable_videos',
        'person'           => 'masvideos_disable_persons',
    );

    $enabled = true;
    if ( isset( $option_map[ $post_type ] ) ) {
        $enabled = 'yes' !== get_option( $option_map[ $post_type ], 'no' );
    }

    return apply_filters( 'masvideos_is_post_type_enabled', $enabled, $post_type );
}


/** Keep account menus and endpoint registration in sync. */
function masvideos_enabled_account_endpoints( $items ) {
    $types = array(
        'videos'            => 'video',
        'video-playlists'   => 'video_playlist',
        'movie-playlists'   => 'movie_playlist',
        'tv-show-playlists' => 'tv_show_playlist',
    );
    foreach ( $types as $endpoint => $type ) {
        if ( ! masvideos_is_post_type_enabled( $type ) ) {
            unset( $items[ $endpoint ] );
        }
    }
    return $items;
}

/**
 * Retrieves post term ids for a taxonomy.
 *
 * @since  1.0.0
 * @param  int    $post_id  Post ID.
 * @param  string $taxonomy Taxonomy slug.
 * @return array
 */
function masvideos_get_term_ids( $post_id, $taxonomy ) {
    $terms = get_the_terms( $post_id, $taxonomy );
    return ( empty( $terms ) || is_wp_error( $terms ) ) ? array() : wp_list_pluck( $terms, 'term_id' );
}

function masvideos_array_get_adjascent_key( $key, $hash = array(), $increment = 0 ) {
    $keys = array_keys( $hash );    
    $found_index = array_search( $key, $keys );
    if ( $found_index === false ) {
        return false;
    }
    $newindex = $found_index+$increment;
    // returns false if no result found
    return ( $newindex >= 0 && $newindex < sizeof( $hash ) ) ? $keys[$newindex] : false;
}

if ( ! function_exists( 'masvideos_sort_priority_callback' ) ) {
    /**
     * Sort Priority Callback Function
     *
     * @param array $a Comparison A.
     * @param array $b Comparison B.
     * @return bool
     */
    function masvideos_sort_priority_callback( $a, $b ) {
        if ( ! isset( $a['priority'], $b['priority'] ) || $a['priority'] === $b['priority'] ) {
            return 0;
        }
        return ( $a['priority'] < $b['priority'] ) ? -1 : 1;
    }
}

if ( ! function_exists( 'masvideos_is_active_theme' ) ) {
    /**
     * See if theme/s is activate or not.
     *
     * @since 1.0.0
     * @param string|array $theme Theme name or array of theme names to check.
     * @return boolean
     */
    function masvideos_is_active_theme( $theme ) {
        return is_array( $theme ) ? in_array( get_template(), $theme, true ) : get_template() === $theme;
    }
}

if ( ! function_exists( 'masvideos_wp_filesystem' ) ) {
    /**
     * Initialise and return the WordPress filesystem abstraction for a non-interactive write.
     *
     * This never prompts for credentials: it passes no credentials to WP_Filesystem(), so it
     * succeeds only when the 'direct' method is available (the file is owned/writable by the web
     * process). On any credential-required method (FTP/SSH) it returns null and the caller must
     * treat that as a write failure — exactly as the previous is_writeable()/fopen() checks did —
     * rather than prompting or silently falling back to raw PHP file operations. It never changes
     * the site-wide FS_METHOD.
     *
     * @since 1.3.5
     * @return WP_Filesystem_Base|null The filesystem instance, or null when a direct write is unavailable.
     */
    function masvideos_wp_filesystem() {
        global $wp_filesystem;

        if ( ! function_exists( 'WP_Filesystem' ) ) {
            require_once ABSPATH . 'wp-admin/includes/file.php';
        }

        if ( ! ( $wp_filesystem instanceof WP_Filesystem_Base ) ) {
            // No credentials are supplied, so this returns true only for the 'direct' method.
            if ( ! WP_Filesystem() ) {
                return null;
            }
        }

        if ( ! ( $wp_filesystem instanceof WP_Filesystem_Base ) || 'direct' !== $wp_filesystem->method ) {
            return null;
        }

        return $wp_filesystem;
    }
}
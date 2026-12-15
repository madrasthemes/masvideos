<?php
/**
 * Post Data
 *
 * Standardises certain post data on save.
 *
 * @package MasVideos/Classes/Data
 * @version 1.0.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Post data class.
 */
class MasVideos_Post_Data {

    /**
     * Editing term.
     *
     * @var object
     */
    private static $editing_term = null;

    /**
     * Post IDs currently being cleaned up on delete to prevent re-entrancy.
     *
     * @var array<int, bool>
     */
    private static $deleting_post_ids = array();

    /**
     * Hook in methods.
     */
    public static function init() {
        add_action( 'set_object_terms', array( __CLASS__, 'set_object_terms' ), 10, 6 );

        add_action( 'transition_post_status', array( __CLASS__, 'transition_post_status' ), 10, 3 );
        add_action( 'masvideos_episode_set_visibility', array( __CLASS__, 'delete_episode_query_transients' ) );
        add_action( 'masvideos_tv_show_set_visibility', array( __CLASS__, 'delete_tv_show_query_transients' ) );
        add_action( 'masvideos_tv_show_playlist_set_visibility', array( __CLASS__, 'delete_tv_show_playlist_query_transients' ) );
        add_action( 'masvideos_video_set_visibility', array( __CLASS__, 'delete_video_query_transients' ) );
        add_action( 'masvideos_video_playlist_set_visibility', array( __CLASS__, 'delete_video_playlist_query_transients' ) );
        add_action( 'masvideos_movie_set_visibility', array( __CLASS__, 'delete_movie_query_transients' ) );
        add_action( 'masvideos_movie_playlist_set_visibility', array( __CLASS__, 'delete_movie_playlist_query_transients' ) );

        // Meta cache flushing.
        add_action( 'updated_post_meta', array( __CLASS__, 'flush_object_meta_cache' ), 10, 4 );
        add_action( 'updated_order_item_meta', array( __CLASS__, 'flush_object_meta_cache' ), 10, 4 );

        // Sync person credits when a movie or TV show is permanently deleted.
        add_action( 'before_delete_post', array( __CLASS__, 'sync_person_credits_on_delete' ) );

        // Clean up associated episodes and media when a movie, TV show, or episode is permanently deleted.
        add_action( 'before_delete_post', array( __CLASS__, 'cleanup_orphans_on_delete' ) );
    }

    /**
     * Delete transients when terms are set.
     *
     * @param int    $object_id  Object ID.
     * @param mixed  $terms      An array of object terms.
     * @param array  $tt_ids     An array of term taxonomy IDs.
     * @param string $taxonomy   Taxonomy slug.
     * @param mixed  $append     Whether to append new terms to the old terms.
     * @param array  $old_tt_ids Old array of term taxonomy IDs.
     */
    public static function set_object_terms( $object_id, $terms, $tt_ids, $taxonomy, $append, $old_tt_ids ) {
        foreach ( array_merge( $tt_ids, $old_tt_ids ) as $id ) {
            delete_transient( 'masvideos_ln_count_' . md5( sanitize_key( $taxonomy ) . sanitize_key( $id ) ) );
        }
        if ( in_array( get_post_type( $object_id ), array( 'episode', 'tv_show', 'tv_show_playlist', 'video', 'video_playlist', 'movie', 'movie_playlist' ), true ) ) {
            switch ( get_post_type( $object_id ) ) {
                case 'episode':
                    self::delete_episode_query_transients();
                    break;
                
                case 'tv_show':
                    self::delete_tv_show_query_transients();
                    break;

                case 'tv_show_playlist':
                    self::delete_tv_show_playlist_query_transients();
                    break;

                case 'video':
                    self::delete_video_query_transients();
                    break;

                case 'video_playlist':
                    self::delete_video_playlist_query_transients();
                    break;

                case 'movie':
                    self::delete_movie_query_transients();
                    break;

                case 'movie_playlist':
                    self::delete_movie_playlist_query_transients();
                    break;

                default:
                    self::delete_movie_query_transients();
                    break;
            }
        }
    }

    /**
     * When a post status changes.
     *
     * @param string  $new_status New status.
     * @param string  $old_status Old status.
     * @param WP_Post $post       Post data.
     */
    public static function transition_post_status( $new_status, $old_status, $post ) {
        if ( ( 'publish' === $new_status || 'publish' === $old_status ) && in_array( $post->post_type, array( 'episode', 'tv_show', 'tv_show_playlist', 'video', 'video_playlist', 'movie', 'movie_playlist' ), true ) ) {
            switch ( $post->post_type ) {
                case 'episode':
                    self::delete_episode_query_transients();
                    break;
                
                case 'tv_show':
                    self::delete_tv_show_query_transients();
                    break;

                case 'tv_show_playlist':
                    self::delete_tv_show_playlist_query_transients();
                    break;

                case 'video':
                    self::delete_video_query_transients();
                    break;

                case 'video_playlist':
                    self::delete_video_playlist_query_transients();
                    break;

                case 'movie':
                    self::delete_movie_query_transients();
                    break;

                case 'movie_playlist':
                    self::delete_movie_playlist_query_transients();
                    break;

                default:
                    self::delete_movie_query_transients();
                    break;
            }
        }
    }

    /**
     * Delete episode view transients when needed e.g. when post status changes, or visibility/stock status is modified.
     */
    public static function delete_episode_query_transients() {
        // Increments the transient version to invalidate cache.
        MasVideos_Cache_Helper::get_transient_version( 'episode_query', true );

        // If not using an external caching system, we can clear the transients out manually and avoid filling our DB.
        if ( ! wp_using_ext_object_cache() ) {
            global $wpdb;

            $wpdb->query(
                "
                DELETE FROM `$wpdb->options`
                WHERE `option_name` LIKE ('\_transient\_masvideos\_uf\_pid\_%')
                OR `option_name` LIKE ('\_transient\_timeout\_masvideos\_uf\_pid\_%')
                OR `option_name` LIKE ('\_transient\_masvideos\_episodes\_will\_display\_%')
                OR `option_name` LIKE ('\_transient\_timeout\_masvideos\_episodes\_will\_display\_%')
            "
            );
        }
    }

    /**
     * Delete tv show view transients when needed e.g. when post status changes, or visibility/stock status is modified.
     */
    public static function delete_tv_show_query_transients() {
        // Increments the transient version to invalidate cache.
        MasVideos_Cache_Helper::get_transient_version( 'tv_show_query', true );

        // If not using an external caching system, we can clear the transients out manually and avoid filling our DB.
        if ( ! wp_using_ext_object_cache() ) {
            global $wpdb;

            $wpdb->query(
                "
                DELETE FROM `$wpdb->options`
                WHERE `option_name` LIKE ('\_transient\_masvideos\_uf\_pid\_%')
                OR `option_name` LIKE ('\_transient\_timeout\_masvideos\_uf\_pid\_%')
                OR `option_name` LIKE ('\_transient\_masvideos\_tv_shows\_will\_display\_%')
                OR `option_name` LIKE ('\_transient\_timeout\_masvideos\_tv_shows\_will\_display\_%')
            "
            );
        }
    }

    /**
     * Delete tv show playlist view transients when needed e.g. when post status changes, or visibility/stock status is modified.
     */
    public static function delete_tv_show_playlist_query_transients() {
        // Increments the transient version to invalidate cache.
        MasVideos_Cache_Helper::get_transient_version( 'tv_show_playlist_query', true );

        // If not using an external caching system, we can clear the transients out manually and avoid filling our DB.
        if ( ! wp_using_ext_object_cache() ) {
            global $wpdb;

            $wpdb->query(
                "
                DELETE FROM `$wpdb->options`
                WHERE `option_name` LIKE ('\_transient\_masvideos\_uf\_pid\_%')
                OR `option_name` LIKE ('\_transient\_timeout\_masvideos\_uf\_pid\_%')
                OR `option_name` LIKE ('\_transient\_masvideos\_tv_show_playlists\_will\_display\_%')
                OR `option_name` LIKE ('\_transient\_timeout\_masvideos\_tv_show_playlists\_will\_display\_%')
            "
            );
        }
    }

    /**
     * Delete video view transients when needed e.g. when post status changes, or visibility/stock status is modified.
     */
    public static function delete_video_query_transients() {
        // Increments the transient version to invalidate cache.
        MasVideos_Cache_Helper::get_transient_version( 'video_query', true );

        // If not using an external caching system, we can clear the transients out manually and avoid filling our DB.
        if ( ! wp_using_ext_object_cache() ) {
            global $wpdb;

            $wpdb->query(
                "
                DELETE FROM `$wpdb->options`
                WHERE `option_name` LIKE ('\_transient\_masvideos\_uf\_pid\_%')
                OR `option_name` LIKE ('\_transient\_timeout\_masvideos\_uf\_pid\_%')
                OR `option_name` LIKE ('\_transient\_masvideos\_videos\_will\_display\_%')
                OR `option_name` LIKE ('\_transient\_timeout\_masvideos\_videos\_will\_display\_%')
            "
            );
        }
    }

    /**
     * Delete video playlist view transients when needed e.g. when post status changes, or visibility/stock status is modified.
     */
    public static function delete_video_playlist_query_transients() {
        // Increments the transient version to invalidate cache.
        MasVideos_Cache_Helper::get_transient_version( 'video_playlist_query', true );

        // If not using an external caching system, we can clear the transients out manually and avoid filling our DB.
        if ( ! wp_using_ext_object_cache() ) {
            global $wpdb;

            $wpdb->query(
                "
                DELETE FROM `$wpdb->options`
                WHERE `option_name` LIKE ('\_transient\_masvideos\_uf\_pid\_%')
                OR `option_name` LIKE ('\_transient\_timeout\_masvideos\_uf\_pid\_%')
                OR `option_name` LIKE ('\_transient\_masvideos\_video_playlists\_will\_display\_%')
                OR `option_name` LIKE ('\_transient\_timeout\_masvideos\_video_playlists\_will\_display\_%')
            "
            );
        }
    }

    /**
     * Delete movie view transients when needed e.g. when post status changes, or visibility/stock status is modified.
     */
    public static function delete_movie_query_transients() {
        // Increments the transient version to invalidate cache.
        MasVideos_Cache_Helper::get_transient_version( 'movie_query', true );

        // If not using an external caching system, we can clear the transients out manually and avoid filling our DB.
        if ( ! wp_using_ext_object_cache() ) {
            global $wpdb;

            $wpdb->query(
                "
                DELETE FROM `$wpdb->options`
                WHERE `option_name` LIKE ('\_transient\_masvideos\_uf\_pid\_%')
                OR `option_name` LIKE ('\_transient\_timeout\_masvideos\_uf\_pid\_%')
                OR `option_name` LIKE ('\_transient\_masvideos\_movies\_will\_display\_%')
                OR `option_name` LIKE ('\_transient\_timeout\_masvideos\_movies\_will\_display\_%')
            "
            );
        }
    }

    /**
     * Delete movie playlist view transients when needed e.g. when post status changes, or visibility/stock status is modified.
     */
    public static function delete_movie_playlist_query_transients() {
        // Increments the transient version to invalidate cache.
        MasVideos_Cache_Helper::get_transient_version( 'movie_playlist_query', true );

        // If not using an external caching system, we can clear the transients out manually and avoid filling our DB.
        if ( ! wp_using_ext_object_cache() ) {
            global $wpdb;

            $wpdb->query(
                "
                DELETE FROM `$wpdb->options`
                WHERE `option_name` LIKE ('\_transient\_masvideos\_uf\_pid\_%')
                OR `option_name` LIKE ('\_transient\_timeout\_masvideos\_uf\_pid\_%')
                OR `option_name` LIKE ('\_transient\_masvideos\_movie_playlists\_will\_display\_%')
                OR `option_name` LIKE ('\_transient\_timeout\_masvideos\_movie_playlists\_will\_display\_%')
            "
            );
        }
    }

    /**
     * Flush meta cache for CRUD objects on direct update.
     *
     * @param  int    $meta_id    Meta ID.
     * @param  int    $object_id  Object ID.
     * @param  string $meta_key   Meta key.
     * @param  string $meta_value Meta value.
     */
    public static function flush_object_meta_cache( $meta_id, $object_id, $meta_key, $meta_value ) {
        MasVideos_Cache_Helper::incr_cache_prefix( 'object_' . $object_id );
    }

    /**
     * Remove a permanently deleted movie or TV show ID from associated persons' credits.
     *
     * @param int $post_id Post ID being permanently deleted.
     */
    public static function sync_person_credits_on_delete( $post_id ) {
        $post_type = get_post_type( $post_id );

        if ( ! in_array( $post_type, array( 'movie', 'tv_show' ), true ) ) {
            return;
        }

        // Loading the full title sorts credits by position, which legacy rows may lack.
        $people = array();
        foreach ( array( 'cast', 'crew' ) as $role ) {
            $rows = get_post_meta( $post_id, '_' . $role, true );
            if ( ! is_array( $rows ) ) {
                continue;
            }
            foreach ( $rows as $row ) {
                if ( ! is_array( $row ) || ! isset( $row['id'] ) ) {
                    continue;
                }
                $id = $row['id'];
                if ( ( is_int( $id ) || is_string( $id ) ) && preg_match( '/^[0-9]+$/D', (string) $id ) && (int) $id > 0 ) {
                    $people[ (int) $id ][ $post_type . '_' . $role ] = true;
                }
            }
        }

        foreach ( $people as $person_id => $roles ) {
            if ( 'person' !== get_post_type( $person_id ) ) {
                continue;
            }
            $person = masvideos_get_person( $person_id );
            if ( ! ( $person instanceof MasVideos_Person ) ) {
                continue;
            }

            $changed = false;
            foreach ( array_keys( $roles ) as $key ) {
                $credits = $person->{"get_{$key}"}( 'edit' );
                if ( ! is_array( $credits ) ) {
                    continue;
                }

                $remaining = array_filter(
                    $credits,
                    static function ( $id ) use ( $post_id ) {
                        return ! in_array( $id, array( (int) $post_id, (string) $post_id ), true );
                    }
                );
                if ( count( $remaining ) !== count( $credits ) ) {
                    $person->{"set_{$key}"}( array_values( $remaining ) );
                    $changed = true;
                }
            }
            if ( $changed ) {
                $person->save();
            }
        }
    }

    /**
     * Clean up associated episodes and media when a movie, TV show, or episode is permanently deleted.
     *
     * @param int $post_id Post ID being permanently deleted.
     */
    public static function cleanup_orphans_on_delete( $post_id ) {
        $post_id = absint( $post_id );

        if ( ! $post_id || isset( self::$deleting_post_ids[ $post_id ] ) ) {
            return;
        }

        $post_type = get_post_type( $post_id );

        if ( ! in_array( $post_type, array( 'movie', 'tv_show', 'episode' ), true ) ) {
            return;
        }

        self::$deleting_post_ids[ $post_id ] = true;

        try {
            if ( 'tv_show' === $post_type && apply_filters( 'masvideos_delete_associated_episodes_on_delete', true, $post_id ) ) {
                self::delete_tv_show_episodes( $post_id );
            }

            self::delete_associated_media( $post_id, $post_type );
        } finally {
            unset( self::$deleting_post_ids[ $post_id ] );
        }
    }

    /**
     * Permanently delete episodes associated with a TV show.
     *
     * @param int $tv_show_id TV show post ID.
     */
    private static function delete_tv_show_episodes( $tv_show_id ) {
        $episode_ids = array();

        $seasons = get_post_meta( $tv_show_id, '_seasons', true );
        if ( is_array( $seasons ) ) {
            foreach ( $seasons as $season ) {
                if ( is_array( $season ) && ! empty( $season['episodes'] ) && is_array( $season['episodes'] ) ) {
                    foreach ( $season['episodes'] as $episode_id ) {
                        $episode_ids[] = absint( $episode_id );
                    }
                }
            }
        }

        $linked_episode_ids = get_posts(
            array(
                'post_type'              => 'episode',
                'post_status'            => 'any',
                'posts_per_page'         => -1,
                'fields'                 => 'ids',
                'meta_key'               => '_tv_show_id',
                'meta_value'             => $tv_show_id,
                'suppress_filters'       => true,
                'no_found_rows'          => true,
                'update_post_meta_cache' => false,
                'update_post_term_cache' => false,
            )
        );

        if ( is_array( $linked_episode_ids ) ) {
            foreach ( $linked_episode_ids as $episode_id ) {
                $episode_ids[] = absint( $episode_id );
            }
        }

        $episode_ids = array_values( array_unique( array_filter( $episode_ids ) ) );

        foreach ( $episode_ids as $episode_id ) {
            if ( $episode_id === $tv_show_id || 'episode' !== get_post_type( $episode_id ) ) {
                continue;
            }

            $linked_tv_show_id = (int) get_post_meta( $episode_id, '_tv_show_id', true );
            if ( $linked_tv_show_id > 0 && $linked_tv_show_id !== $tv_show_id ) {
                continue;
            }

            wp_delete_post( $episode_id, true );
        }
    }

    /**
     * Permanently delete unshared media attachments associated with a movie, TV show, or episode.
     *
     * @param int    $post_id   Post ID being permanently deleted.
     * @param string $post_type Post type ('movie', 'tv_show', or 'episode').
     */
    private static function delete_associated_media( $post_id, $post_type ) {
        $attachment_ids = array();

        $thumbnail_id = absint( get_post_meta( $post_id, '_thumbnail_id', true ) );
        if ( $thumbnail_id ) {
            $attachment_ids[] = $thumbnail_id;
        }

        $gallery_raw = get_post_meta( $post_id, '_' . $post_type . '_image_gallery', true );
        if ( is_string( $gallery_raw ) && '' !== $gallery_raw ) {
            foreach ( explode( ',', $gallery_raw ) as $gallery_id ) {
                $attachment_ids[] = absint( $gallery_id );
            }
        } elseif ( is_array( $gallery_raw ) ) {
            foreach ( $gallery_raw as $gallery_id ) {
                $attachment_ids[] = absint( $gallery_id );
            }
        }

        if ( 'movie' === $post_type ) {
            $attachment_ids[] = absint( get_post_meta( $post_id, '_movie_attachment_id', true ) );
        } elseif ( 'episode' === $post_type ) {
            $attachment_ids[] = absint( get_post_meta( $post_id, '_episode_attachment_id', true ) );
        } elseif ( 'tv_show' === $post_type ) {
            $seasons = get_post_meta( $post_id, '_seasons', true );
            if ( is_array( $seasons ) ) {
                foreach ( $seasons as $season ) {
                    if ( is_array( $season ) && ! empty( $season['image_id'] ) ) {
                        $attachment_ids[] = absint( $season['image_id'] );
                    }
                }
            }
        }

        $child_attachments = get_posts(
            array(
                'post_type'              => 'attachment',
                'post_status'            => 'any',
                'post_parent'            => $post_id,
                'posts_per_page'         => -1,
                'fields'                 => 'ids',
                'suppress_filters'       => true,
                'no_found_rows'          => true,
                'update_post_meta_cache' => false,
                'update_post_term_cache' => false,
            )
        );

        if ( is_array( $child_attachments ) ) {
            foreach ( $child_attachments as $child_id ) {
                $attachment_ids[] = absint( $child_id );
            }
        }

        $attachment_ids = array_values( array_unique( array_filter( $attachment_ids ) ) );

        foreach ( $attachment_ids as $attachment_id ) {
            if ( 'attachment' !== get_post_type( $attachment_id ) ) {
                continue;
            }

            if ( ! apply_filters( 'masvideos_delete_associated_media_on_delete', true, $attachment_id, $post_id, $post_type ) ) {
                continue;
            }

            if ( self::is_attachment_used_elsewhere( $attachment_id, $post_id ) ) {
                continue;
            }

            wp_delete_attachment( $attachment_id, true );
        }
    }

    /**
     * Check whether an attachment is still referenced by any post other than the one being deleted.
     *
     * @param int $attachment_id    Attachment post ID.
     * @param int $excluded_post_id Post ID being deleted.
     * @return bool
     */
    private static function is_attachment_used_elsewhere( $attachment_id, $excluded_post_id ) {
        global $wpdb;

        $attachment = get_post( $attachment_id );
        if ( $attachment && (int) $attachment->post_parent > 0 && (int) $attachment->post_parent !== $excluded_post_id && get_post( (int) $attachment->post_parent ) ) {
            return true;
        }

        // Check scalar attachment meta keys.
        $scalar_match = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT pm.post_id
                FROM {$wpdb->postmeta} pm
                INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
                WHERE pm.post_id != %d
                    AND pm.meta_key IN ( '_thumbnail_id', '_movie_attachment_id', '_episode_attachment_id', '_video_attachment_id' )
                    AND pm.meta_value = %s
                LIMIT 1",
                $excluded_post_id,
                (string) $attachment_id
            )
        );

        if ( $scalar_match ) {
            return true;
        }

        // Check comma-separated gallery meta keys.
        $gallery_match = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT pm.post_id
                FROM {$wpdb->postmeta} pm
                INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
                WHERE pm.post_id != %d
                    AND pm.meta_key IN ( '_movie_image_gallery', '_tv_show_image_gallery', '_episode_image_gallery', '_video_image_gallery', '_person_image_gallery' )
                    AND FIND_IN_SET( %d, pm.meta_value ) > 0
                LIMIT 1",
                $excluded_post_id,
                $attachment_id
            )
        );

        if ( $gallery_match ) {
            return true;
        }

        // Check serialized season image_id entries on other TV shows.
        $int_like = '%' . $wpdb->esc_like( '"image_id";i:' . $attachment_id . ';' ) . '%';
        $str_like = '%' . $wpdb->esc_like( '"image_id";s:' . strlen( (string) $attachment_id ) . ':"' . $attachment_id . '";' ) . '%';

        $season_match = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT pm.post_id
                FROM {$wpdb->postmeta} pm
                INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
                WHERE pm.post_id != %d
                    AND pm.meta_key = '_seasons'
                    AND ( pm.meta_value LIKE %s OR pm.meta_value LIKE %s )
                LIMIT 1",
                $excluded_post_id,
                $int_like,
                $str_like
            )
        );

        return (bool) $season_match;
    }
}

MasVideos_Post_Data::init();

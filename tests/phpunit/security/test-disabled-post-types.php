<?php
/**
 * Content type settings (#53).
 *
 * @package MasVideos/Tests
 */

defined( 'ABSPATH' ) || exit;

class MasVideos_Test_Disabled_Post_Types extends MasVideos_Unit_Test_Case {
	private const GROUPS = array(
		'movies'   => array( 'movie', 'movie_playlist' ),
		'tv_shows' => array( 'tv_show', 'episode', 'tv_show_playlist' ),
		'videos'   => array( 'video', 'video_playlist' ),
		'persons'  => array( 'person' ),
	);

	public static function configurations() {
		for ( $mask = 0; $mask < 16; $mask++ ) {
			yield sprintf( 'disabled mask %04b', $mask ) => array( $mask );
		}
	}

	/** @dataProvider configurations */
	public function test_registration_matrix( $mask ) {
		$expected = array();
		$bit      = 1;
		foreach ( self::GROUPS as $group => $types ) {
			$disabled = (bool) ( $mask & $bit );
			if ( $disabled ) {
				update_option( 'masvideos_disable_' . $group, 'yes' );
			}
			foreach ( $types as $type ) {
				$expected[ $type ] = ! $disabled;
			}
			$bit *= 2;
		}

		// Observe registrations for this configuration, not the previous bootstrap.
		$posts = array();
		$taxes = array();
		$meta  = array();
		add_action( 'registered_post_type', static function ( $type ) use ( &$posts ) {
			$posts[] = $type;
		} );
		add_action( 'registered_taxonomy', static function ( $taxonomy ) use ( &$taxes ) {
			$taxes[] = $taxonomy;
		} );
		add_filter( 'register_meta_args', static function ( $args, $defaults, $object_type, $key ) use ( &$meta ) {
			$meta[] = $key;
			return $args;
		}, 10, 4 );
		remove_action( 'masvideos_after_register_post_type', array( 'MasVideos_Post_Types', 'maybe_flush_rewrite_rules' ) );
		MasVideos_Post_Types::register_post_types();
		MasVideos_Post_Types::register_taxonomies();
		MasVideos_Post_Types::register_post_meta();
		$rest = MasVideos_Post_Types::rest_api_allowed_post_types( array( 'post' ) );
		$this->assertContains( 'post', $rest );
		foreach ( $expected as $type => $enabled ) {
			$this->assertSame( $enabled, masvideos_is_post_type_enabled( $type ), $type );
			$this->assertSame( $enabled, in_array( $type, $posts, true ), $type );
			$this->assertSame( $enabled, in_array( $type, $rest, true ), $type );
			if ( false === strpos( $type, '_playlist' ) ) {
				$this->assertSame( $enabled, in_array( $type . '_visibility', $taxes, true ), $type );
			}
			if ( in_array( $type, array( 'movie', 'episode', 'video' ), true ) ) {
				$this->assertSame( $enabled, in_array( '_' . $type . '_choice', $meta, true ), $type );
			}
			if ( ! $enabled && 'person' !== $type ) {
				$this->assertSame( '', do_shortcode( '[mas_' . $type . 's]' ) );
			}
		}

		$menu = masvideos_get_account_menu_items();
		$vars = MasVideos()->query->get_query_vars();
		foreach ( array( 'videos' => 'video', 'movie-playlists' => 'movie_playlist', 'tv-show-playlists' => 'tv_show_playlist', 'video-playlists' => 'video_playlist' ) as $endpoint => $type ) {
			$this->assertSame( $expected[ $type ], isset( $menu[ $endpoint ] ), $endpoint );
			$this->assertSame( $expected[ $type ], isset( $vars[ $endpoint ] ), $endpoint );
		}
		$this->assertArrayHasKey( 'edit-account', $vars );
		$this->assertArrayHasKey( 'dashboard', $menu );
	}

	public function test_disabled_movie_front_page_stays_a_page() {
		global $wp_post_types;
		$page = self::factory()->post->create( array( 'post_type' => 'page' ) );
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', $page );
		update_option( 'masvideos_movies_page_id', $page );
		update_option( 'masvideos_disable_movies', 'yes' );
		$movie = $wp_post_types['movie'];
		$support = get_theme_support( 'masvideos' );
		add_theme_support( 'masvideos' );
		unset( $wp_post_types['movie'] );
		try {
			$this->go_to( home_url( '/' ) );
			$this->assertTrue( is_page( $page ) );
			$this->assertFalse( is_movies() );
			$this->assertNotSame( 'movie', get_query_var( 'post_type' ) );
		} finally {
			$wp_post_types['movie'] = $movie;
			if ( false === $support ) {
				remove_theme_support( 'masvideos' );
			}
		}
	}

	public function test_unrelated_taxonomy_is_not_a_disabled_archive() {
		$query = new WP_Query();
		$query->is_tax = true;
		$this->assertTrue( $query->is_tax( array() ) );
		$this->assertFalse( masvideos_is_type_taxonomy( 'no_registered_taxonomies', $query ) );
		foreach ( self::GROUPS as $group => $types ) {
			update_option( 'masvideos_disable_' . $group, 'yes' );
			foreach ( $types as $type ) {
				$this->assertFalse( masvideos_is_type_taxonomy( $type, $query ) );
			}
		}
	}

	public function test_toggle_preserves_content_and_credit_relationships() {
		$movie  = self::factory()->post->create( array( 'post_type' => 'movie' ) );
		$person = self::factory()->post->create( array( 'post_type' => 'person' ) );
		$cast = array( array( 'id' => $person, 'position' => 0 ) );
		update_post_meta( $movie, '_cast', $cast );
		update_post_meta( $person, '_movie_cast', array( $movie ) );
		$this->assertSame( array( $movie ), masvideos_get_valid_person_credit_ids( array( $movie ), 'movie' ) );
		update_option( 'masvideos_disable_movies', 'yes' );
		$this->assertSame( array(), masvideos_get_valid_person_credit_ids( array( $movie ), 'movie' ) );
		update_option( 'masvideos_disable_persons', 'yes' );
		ob_start();
		masvideos_template_single_movie_cast_crew_tabs();
		$this->assertSame( '', ob_get_clean() );
		delete_option( 'masvideos_disable_movies' );
		delete_option( 'masvideos_disable_persons' );
		$this->assertSame( 'publish', get_post_status( $movie ) );
		$this->assertSame( $cast, get_post_meta( $movie, '_cast', true ) );
		$this->assertSame( array( $movie ), get_post_meta( $person, '_movie_cast', true ) );
		$this->assertSame( array( $movie ), masvideos_get_valid_person_credit_ids( array( $movie ), 'movie' ) );
	}

	public function test_disabled_upload_and_playlist_requests_do_not_write() {
		$user = $this->make_user( 'contributor' );
		wp_set_current_user( $user );
		$id = $this->make_video( $user, 'draft', 'Original' );
		update_option( 'masvideos_disable_videos', 'yes' );
		$this->assertSame( '', do_shortcode( '[mas_upload_video]' ) );
		$this->assertSame( '', do_shortcode( '[mas_manage_playlists post_type="video_playlist"]' ) );
		$_POST = array(
			'edit-video' => 'Submit video',
			'masvideos-edit-video-nonce' => wp_create_nonce( 'masvideos-edit-video' ),
			'id' => $id,
			'title' => 'Changed',
		);
		$this->assertNull( $this->run_handler( array( 'MasVideos_Form_Handler', 'edit_video' ) ) );
		$this->assertSame( 'Original', get_post( $id )->post_title );
		$result = $this->capture_ajax( array( 'MasVideos_AJAX', 'toggle_video_playlist' ) );
		$this->assertFalse( $result['json']['success'] );
	}

	public function test_disabled_importers_do_not_parse_or_create_content() {
		wp_set_current_user( $this->make_user( 'administrator' ) );
		foreach ( self::GROUPS as $group => $types ) {
			update_option( 'masvideos_disable_' . $group, 'yes' );
		}
		require_once MASVIDEOS_ABSPATH . 'includes/admin/class-masvideos-admin-importers.php';
		$admin = new MasVideos_Admin_Importers();
		$property = new ReflectionProperty( $admin, 'importers' );
		$property->setAccessible( true );
		$this->assertSame( array(), $property->getValue( $admin ) );
		require_once MASVIDEOS_ABSPATH . 'includes/import/class-masvideos-movie-csv-importer.php';
		$importer = new MasVideos_Movie_CSV_Importer( 'should-not-be-opened.csv', array( 'parse' => true ) );
		$result = $importer->import();
		$this->assertEmpty( $result['imported'] );
		$this->assertSame( 'masvideos_disabled_type', $result['failed'][0]->get_error_code() );
	}

	public function test_all_option_transitions_queue_rewrite_refresh() {
		foreach ( array_keys( self::GROUPS ) as $group ) {
			$key = 'masvideos_disable_' . $group;
			delete_option( $key );
			foreach ( array( 'add_option', 'update_option', 'delete_option' ) as $operation ) {
				update_option( 'masvideos_queue_flush_rewrite_rules', 'no' );
				if ( 'delete_option' === $operation ) {
					delete_option( $key );
				} else {
					$operation( $key, 'add_option' === $operation ? 'yes' : 'no' );
				}
				$this->assertSame( 'yes', get_option( 'masvideos_queue_flush_rewrite_rules' ), $operation . ' ' . $key );
			}
		}
	}
}

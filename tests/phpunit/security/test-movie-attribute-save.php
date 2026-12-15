<?php
/**
 * Regression tests for atomic movie attribute saves (1.3.7 audit F4).
 *
 * MasVideos_Movie_Data_Store_CPT::update_attributes() must validate the whole
 * attribute collection before it changes term relationships or the
 * `_movie_attributes` meta, and restore earlier relationships when WordPress
 * rejects a term assignment. Every assertion reads persisted data after
 * reloading the movie.
 *
 * @package MasVideos/Tests
 * @group   importer
 */

defined( 'ABSPATH' ) || exit;

class MasVideos_Test_Movie_Attribute_Save extends MasVideos_Unit_Test_Case {

	private $original_movie_attributes;
	private $original_taxonomies;
	private $movie_id;
	private $terms = array();
	private $errors = array();

	public function set_up() {
		parent::set_up();
		$this->original_movie_attributes = $GLOBALS['masvideos_attributes']['movie'] ?? array();
		$this->original_taxonomies       = get_object_taxonomies( 'movie' );

		foreach ( array( 'language' => 'Language', 'country' => 'Country' ) as $slug => $label ) {
			$id = masvideos_create_attribute( array( 'name' => $label, 'slug' => $slug, 'post_type' => 'movie' ) );
			$this->assertGreaterThan( 0, $id );
			register_taxonomy( 'movie_' . $slug, 'movie' );
		}
		// As MasVideos_Post_Types::register_taxonomies() does for registered attributes.
		foreach ( masvideos_get_attribute_taxonomies( 'movie' ) as $definition ) {
			$GLOBALS['masvideos_attributes']['movie'][ 'movie_' . $definition->attribute_name ] = $definition;
		}
		foreach ( array( 'English', 'Tamil' ) as $name ) {
			$this->terms[ $name ] = (int) wp_insert_term( $name, 'movie_language' )['term_id'];
		}
		foreach ( array( 'India', 'France' ) as $name ) {
			$this->terms[ $name ] = (int) wp_insert_term( $name, 'movie_country' )['term_id'];
		}

		$movie = new MasVideos_Movie();
		$movie->set_name( 'Attribute movie' );
		$movie->set_status( 'publish' );
		$movie->set_attributes(
			array(
				$this->taxonomy_attribute( 'language', array( $this->terms['English'] ), 0 ),
				$this->taxonomy_attribute( 'country', array( $this->terms['India'] ), 1 ),
				$this->custom_attribute( 'Format', array( 'HD' ), 2 ),
			)
		);
		$this->movie_id = $movie->save();

		add_action( 'masvideos_movie_attribute_error', array( $this, 'record_error' ) );
	}

	public function tear_down() {
		remove_action( 'masvideos_movie_attribute_error', array( $this, 'record_error' ) );
		foreach ( array_diff( get_object_taxonomies( 'movie' ), $this->original_taxonomies ) as $taxonomy ) {
			unregister_taxonomy( $taxonomy );
		}
		$GLOBALS['masvideos_attributes']['movie'] = $this->original_movie_attributes;
		parent::tear_down();
	}

	public function record_error( $error ) {
		$this->errors[] = $error;
	}

	private function taxonomy_attribute( $slug, $term_ids, $position ) {
		$attribute = new MasVideos_Movie_Attribute();
		$attribute->set_id( masvideos_attribute_taxonomy_id_by_name( 'movie', $slug ) );
		$attribute->set_name( 'movie_' . $slug );
		$attribute->set_options( $term_ids );
		$attribute->set_position( $position );
		$attribute->set_visible( true );
		return $attribute;
	}

	private function custom_attribute( $name, $options, $position ) {
		$attribute = new MasVideos_Movie_Attribute();
		$attribute->set_name( $name );
		$attribute->set_options( $options );
		$attribute->set_position( $position );
		$attribute->set_visible( false );
		return $attribute;
	}

	/** Persisted state of the movie: term names per taxonomy and attribute meta. */
	private function persisted() {
		clean_post_cache( $this->movie_id );
		wp_cache_flush();
		return array(
			'language' => wp_get_object_terms( $this->movie_id, 'movie_language', array( 'fields' => 'names' ) ),
			'country'  => wp_get_object_terms( $this->movie_id, 'movie_country', array( 'fields' => 'names' ) ),
			'meta'     => get_post_meta( $this->movie_id, '_movie_attributes', true ),
		);
	}

	private function save_with( array $attributes ) {
		$movie = new MasVideos_Movie( $this->movie_id );
		$movie->set_attributes( $attributes );
		return masvideos_save_movie_and_get_attribute_error( $movie );
	}

	public function test_valid_collection_is_saved_after_reload() {
		$this->assertNull(
			$this->save_with(
				array(
					$this->taxonomy_attribute( 'language', array( $this->terms['Tamil'] ), 0 ),
					$this->taxonomy_attribute( 'country', array( $this->terms['France'] ), 1 ),
					$this->custom_attribute( 'Format', array( '4K' ), 2 ),
				)
			)
		);

		$state = $this->persisted();
		$this->assertSame( array( 'Tamil' ), $state['language'] );
		$this->assertSame( array( 'France' ), $state['country'] );
		$this->assertSame( '4K', $state['meta']['format']['value'] );
		$this->assertSame( array( 'Tamil' ), wp_list_pluck( ( new MasVideos_Movie( $this->movie_id ) )->get_attributes( 'edit' )['movie_language']->get_terms(), 'name' ) );
		$this->assertEmpty( $this->errors );
	}

	/** The audit reproducer (A4): one stale term ID must not lead to a partial save. */
	public function test_stale_term_id_changes_nothing() {
		$before = $this->persisted();

		$error = $this->save_with(
			array(
				$this->taxonomy_attribute( 'language', array( $this->terms['Tamil'] ), 0 ),
				$this->taxonomy_attribute( 'country', array( 999999 ), 1 ),
				$this->custom_attribute( 'Format', array( '4K' ), 2 ),
			)
		);

		$this->assertInstanceOf( 'WP_Error', $error );
		$this->assertSame( 'masvideos_invalid_movie_attribute', $error->get_error_code() );
		$this->assertStringContainsString( 'Country', $error->get_error_message() );
		$this->assertSame( $before, $this->persisted() );
		$this->assertSame( array( 'English' ), $before['language'] );
		$this->assertSame( 'HD', $before['meta']['format']['value'] );
	}

	public function test_taxonomy_not_registered_for_movies_changes_nothing() {
		$before = $this->persisted();
		$ghost  = new MasVideos_Movie_Attribute();
		$ghost->set_id( 12345 );
		$ghost->set_name( 'movie_ghost' );
		$ghost->set_options( array( 1 ) );
		$ghost->set_position( 3 );

		$error = $this->save_with(
			array(
				$this->taxonomy_attribute( 'language', array( $this->terms['Tamil'] ), 0 ),
				$this->taxonomy_attribute( 'country', array( $this->terms['India'] ), 1 ),
				$this->custom_attribute( 'Format', array( '4K' ), 2 ),
				$ghost,
			)
		);

		$this->assertInstanceOf( 'WP_Error', $error );
		$this->assertSame( $before, $this->persisted() );
	}

	public function test_removing_an_attribute_clears_terms_and_meta() {
		$this->assertNull(
			$this->save_with(
				array(
					$this->taxonomy_attribute( 'language', array( $this->terms['English'] ), 0 ),
					$this->custom_attribute( 'Format', array( 'HD' ), 2 ),
				)
			)
		);

		$state = $this->persisted();
		$this->assertSame( array(), $state['country'] );
		$this->assertArrayNotHasKey( 'movie_country', $state['meta'] );
		$this->assertSame( array( 'movie_language', 'format' ), array_keys( $state['meta'] ) );
	}

	public function test_removal_is_not_applied_when_another_attribute_is_invalid() {
		$before = $this->persisted();

		$error = $this->save_with(
			array(
				$this->taxonomy_attribute( 'language', array( 999999 ), 0 ),
				$this->custom_attribute( 'Format', array( '4K' ), 2 ),
			)
		);

		$this->assertInstanceOf( 'WP_Error', $error );
		$this->assertSame( $before, $this->persisted() );
		$this->assertSame( array( 'India' ), $before['country'] );
	}

	public function test_custom_attributes_are_saved_and_kept_on_failure() {
		$this->assertNull(
			$this->save_with(
				array(
					$this->taxonomy_attribute( 'language', array( $this->terms['English'] ), 0 ),
					$this->taxonomy_attribute( 'country', array( $this->terms['India'] ), 1 ),
					$this->custom_attribute( 'Format', array( 'HD', '4K' ), 2 ),
					$this->custom_attribute( 'Edition', array( 'Director cut' ), 3 ),
				)
			)
		);
		$saved = $this->persisted();
		$this->assertSame( 'HD | 4K', $saved['meta']['format']['value'] );
		$this->assertSame( 'Director cut', $saved['meta']['edition']['value'] );

		$this->assertInstanceOf(
			'WP_Error',
			$this->save_with(
				array(
					$this->taxonomy_attribute( 'language', array( 999999 ), 0 ),
					$this->custom_attribute( 'Format', array( 'SD' ), 2 ),
				)
			)
		);
		$this->assertSame( $saved, $this->persisted() );
	}

	/**
	 * A term write rejected by WordPress restores the relationships already written.
	 *
	 * wp_set_object_terms() returns a WP_Error when the taxonomy or a term goes
	 * away between validation and the write; simulate that once the first
	 * taxonomy has been written.
	 */
	public function test_term_write_error_restores_previous_relationships() {
		$before    = $this->persisted();
		$movie_id  = $this->movie_id;
		$unregister = static function ( $object_id, $terms, $tt_ids, $taxonomy ) use ( $movie_id ) {
			if ( $movie_id === $object_id && 'movie_language' === $taxonomy && taxonomy_exists( 'movie_country' ) ) {
				unregister_taxonomy( 'movie_country' );
			}
		};

		add_action( 'set_object_terms', $unregister, 10, 4 );
		try {
			$error = $this->save_with(
				array(
					$this->taxonomy_attribute( 'language', array( $this->terms['Tamil'] ), 0 ),
					$this->taxonomy_attribute( 'country', array( $this->terms['France'] ), 1 ),
					$this->custom_attribute( 'Format', array( '4K' ), 2 ),
				)
			);
		} finally {
			remove_action( 'set_object_terms', $unregister, 10 );
			register_taxonomy( 'movie_country', 'movie' );
		}

		$this->assertInstanceOf( 'WP_Error', $error );
		$this->assertSame( 'invalid_taxonomy', $error->get_error_code() );
		$this->assertSame( $before, $this->persisted() );
		$this->assertSame( array( 'English' ), $before['language'] );
	}

	/** wp-admin "Save attributes" (AJAX) returns the error and changes nothing. */
	public function test_ajax_save_reports_error_and_keeps_data() {
		wp_set_current_user( $this->make_user( 'administrator' ) );
		$before = $this->persisted();

		$_POST    = array(
			'security' => wp_create_nonce( 'save-attributes-movie' ),
			'post_id'  => $this->movie_id,
			'data'     => http_build_query(
				array(
					'attribute_names'      => array( 'movie_language', 'movie_country', 'Format' ),
					'attribute_values'     => array( array( $this->terms['Tamil'] ), array( 999999 ), '4K' ),
					'attribute_position'   => array( 0, 1, 2 ),
					'attribute_visibility' => array( 1, 1, 1 ),
				)
			),
		);
		$_REQUEST = $_POST;

		$result = $this->capture_ajax( array( 'MasVideos_AJAX', 'save_attributes_movie' ) );

		$this->assertTrue( $result['died'] );
		$this->assertFalse( $result['json']['success'] );
		$this->assertStringContainsString( 'The movie attributes were not changed', $result['json']['data']['error'] );
		$this->assertSame( $before, $this->persisted() );
	}

	/** The classic editor save queues an admin notice and keeps the attributes. */
	public function test_meta_box_save_adds_admin_error_and_keeps_data() {
		if ( ! class_exists( 'MasVideos_Admin_Meta_Boxes', false ) ) {
			require_once MASVIDEOS_ABSPATH . 'includes/admin/class-masvideos-admin-meta-boxes.php';
		}
		if ( ! class_exists( 'MasVideos_Meta_Box_Movie_Data', false ) ) {
			require_once MASVIDEOS_ABSPATH . 'includes/admin/meta-boxes/class-masvideos-meta-box-movie-data.php';
		}
		MasVideos_Admin_Meta_Boxes::$meta_box_errors = array();
		$before = $this->persisted();

		$_POST = array(
			'_catalog_visibility'  => 'visible',
			'attribute_names'      => array( 'movie_language', 'movie_country', 'Format' ),
			'attribute_values'     => array( array( $this->terms['Tamil'] ), array( 999999 ), '4K' ),
			'attribute_position'   => array( 0, 1, 2 ),
			'attribute_visibility' => array( 1, 1, 1 ),
		);
		MasVideos_Meta_Box_Movie_Data::save( $this->movie_id, get_post( $this->movie_id ) );

		$this->assertCount( 1, MasVideos_Admin_Meta_Boxes::$meta_box_errors );
		$this->assertStringContainsString( 'The movie attributes were not changed', MasVideos_Admin_Meta_Boxes::$meta_box_errors[0] );
		$this->assertSame( $before, $this->persisted() );
		MasVideos_Admin_Meta_Boxes::$meta_box_errors = array();
	}
}

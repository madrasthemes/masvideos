<?php
/**
 * Regression tests for the Movie CSV Importer (#104 / #130).
 *
 * @package MasVideos/Tests
 * @group   importer
 */

defined( 'ABSPATH' ) || exit;

class MasVideos_Test_Movie_CSV_Importer extends MasVideos_Unit_Test_Case {

	/**
	 * Temporary CSV files created during tests.
	 *
	 * @var string[]
	 */
	private $temp_files = array();
	private $original_movie_attributes;
	private $original_taxonomies;

	/**
	 * Load importer dependencies.
	 */
	public function set_up() {
		parent::set_up();
		$this->original_movie_attributes = $GLOBALS['masvideos_attributes']['movie'] ?? array();
		$this->original_taxonomies = get_object_taxonomies( 'movie' );

		if ( ! class_exists( 'MasVideos_Movie_CSV_Importer_Controller', false ) ) {
			include_once MASVIDEOS_ABSPATH . 'includes/admin/importers/class-masvideos-movie-csv-importer-controller.php';
		}
		if ( ! class_exists( 'MasVideos_Movie_CSV_Importer', false ) ) {
			include_once MASVIDEOS_ABSPATH . 'includes/import/class-masvideos-movie-csv-importer.php';
		}
	}

	/**
	 * Clean up temporary files and HTTP filters.
	 */
	public function tear_down() {
		remove_filter( 'pre_http_request', array( $this, 'mock_png_http_response' ), 10 );

		foreach ( $this->temp_files as $file ) {
			if ( file_exists( $file ) ) {
				@unlink( $file ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
			}
		}
		$this->temp_files = array();

		foreach ( array_diff( get_object_taxonomies( 'movie' ), $this->original_taxonomies ) as $taxonomy ) {
			unregister_taxonomy( $taxonomy );
		}
		$GLOBALS['masvideos_attributes']['movie'] = $this->original_movie_attributes;
		parent::tear_down();
	}

	/**
	 * Create a temporary CSV file from rows.
	 *
	 * @param array $rows CSV rows (header + data).
	 * @return string
	 */
	private function create_csv( array $rows ) {
		$path = tempnam( sys_get_temp_dir(), 'masvideos-test-' ) . '.csv';
		$fp   = fopen( $path, 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
		foreach ( $rows as $row ) {
			fputcsv( $fp, $row );
		}
		fclose( $fp ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
		$this->temp_files[] = $path;
		return $path;
	}

	/**
	 * Mock HTTP responses for external PNG image URLs.
	 *
	 * @param false|array|WP_Error $preempt Preempt value.
	 * @param array                $args    Request arguments.
	 * @param string               $url     Request URL.
	 * @return array|false
	 */
	public function mock_png_http_response( $preempt, $args, $url ) {
		if ( 0 !== strpos( $url, 'https://example.com/' ) ) {
			return $preempt;
		}

		// Valid 1x1 transparent PNG.
		$png = base64_decode( 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==' );

		return array(
			'headers'  => array(
				'content-type' => 'image/png',
			),
			'body'     => $png,
			'response' => array(
				'code'    => 200,
				'message' => 'OK',
			),
			'cookies'  => array(),
			'filename' => null,
		);
	}

	/**
	 * Newly uploaded images are attached to the created movie, while existing
	 * unattached media-library images are NOT reparented.
	 */
	public function test_reparents_only_newly_uploaded_images() {
		add_filter( 'pre_http_request', array( $this, 'mock_png_http_response' ), 10, 3 );

		// Create an existing unattached image in the media library.
		$uploads = wp_upload_dir();
		wp_mkdir_p( $uploads['path'] );
		$existing_file = trailingslashit( $uploads['path'] ) . 'existing-poster.png';
		file_put_contents( $existing_file, base64_decode( 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==' ) ); // phpcs:ignore
		$this->temp_files[] = $existing_file;

		$existing_attachment_id = wp_insert_attachment(
			array(
				'post_mime_type' => 'image/png',
				'post_title'     => 'Existing Poster',
				'post_status'    => 'inherit',
				'post_parent'    => 0,
			),
			$existing_file,
			0
		);
		update_post_meta( $existing_attachment_id, '_wp_attached_file', ltrim( str_replace( $uploads['basedir'], '', $existing_file ), '/' ) );

		$csv = $this->create_csv(
			array(
				array( 'Title', 'Images' ),
				array( 'Movie With Existing Image', 'existing-poster.png' ),
				array( 'Movie With New Upload', 'https://example.com/fresh-poster.png' ),
			)
		);

		$importer = new MasVideos_Movie_CSV_Importer(
			$csv,
			array(
				'mapping' => array(
					'Title'  => 'name',
					'Images' => 'images',
				),
				'parse'   => true,
			)
		);

		$results = $importer->import();
		$this->assertCount( 2, $results['imported'] );
		$this->assertEmpty( $results['failed'] );

		$movie_existing = masvideos_get_movie( $results['imported'][0] );
		$movie_new      = masvideos_get_movie( $results['imported'][1] );

		// Existing unattached image is used as thumbnail, but stays unattached (post_parent = 0).
		$this->assertSame( $existing_attachment_id, (int) $movie_existing->get_image_id( 'edit' ) );
		$this->assertSame( 0, (int) get_post( $existing_attachment_id )->post_parent );

		// Newly uploaded image is both set as thumbnail and attached to the new movie.
		$new_attachment_id = (int) $movie_new->get_image_id( 'edit' );
		$this->assertGreaterThan( 0, $new_attachment_id );
		$this->assertNotSame( $existing_attachment_id, $new_attachment_id );
		$this->assertSame( $movie_new->get_id(), (int) get_post( $new_attachment_id )->post_parent );
	}

	/**
	 * Merging Images (extra URLs) and Gallery Images deduplicates repeated URLs.
	 */
	public function test_gallery_images_merge_and_deduplicate() {
		add_filter( 'pre_http_request', array( $this, 'mock_png_http_response' ), 10, 3 );

		$csv = $this->create_csv(
			array(
				array( 'Title', 'Images', 'Gallery Images' ),
				array(
					'Gallery Dedup Movie',
					'https://example.com/thumb.png, https://example.com/gal1.png',
					'https://example.com/gal1.png, https://example.com/gal2.png',
				),
			)
		);

		$importer = new MasVideos_Movie_CSV_Importer(
			$csv,
			array(
				'mapping' => array(
					'Title'          => 'name',
					'Images'         => 'images',
					'Gallery Images' => 'gallery_images',
				),
				'parse'   => true,
			)
		);

		$results = $importer->import();
		$this->assertCount( 1, $results['imported'] );

		$movie       = masvideos_get_movie( $results['imported'][0] );
		$gallery_ids = $movie->get_gallery_image_ids( 'edit' );

		$this->assertGreaterThan( 0, (int) $movie->get_image_id( 'edit' ) );
		$this->assertCount( 2, $gallery_ids );
		$this->assertSame( $movie->get_id(), (int) get_post( $gallery_ids[0] )->post_parent );
		$this->assertSame( $movie->get_id(), (int) get_post( $gallery_ids[1] )->post_parent );
	}

	/**
	 * vote_average maps only for movies (not TV shows or videos), and average_rating
	 * parses floats while leaving empty cells untouched.
	 */
	public function test_average_rating_mapping_and_parsing() {
		// Movie controller auto-maps vote_average and Average Rating (also loads mappings.php).
		$controller = new MasVideos_Movie_CSV_Importer_Controller();
		$method     = new ReflectionMethod( $controller, 'auto_map_columns' );
		$method->setAccessible( true );
		$mapped = $method->invoke( $controller, array( 'Title', 'vote_average', 'Average Rating' ), false );

		$this->assertSame( 'average_rating', $mapped['vote_average'] );
		$this->assertSame( 'average_rating', $mapped['average rating'] );

		// Generic mappings should not include vote_average for TV shows or videos.
		$generic = masvideos_importer_generic_mappings( array() );
		$this->assertArrayNotHasKey( 'vote_average', $generic );

		// Importing sets average_rating from float, and empty cell does not overwrite with 0.
		$csv = $this->create_csv(
			array(
				array( 'Title', 'vote_average' ),
				array( 'Rated Movie', '7.2' ),
			)
		);

		$importer = new MasVideos_Movie_CSV_Importer(
			$csv,
			array(
				'mapping' => array(
					'Title'        => 'name',
					'vote_average' => 'average_rating',
				),
				'parse'   => true,
			)
		);

		$results = $importer->import();
		$this->assertEmpty( $results['failed'], wp_json_encode( $results ) );
		$this->assertCount( 1, $results['imported'], wp_json_encode( $results ) );
		$movie_id = $results['imported'][0];
		$this->assertGreaterThan( 0, $movie_id );
		$movie = masvideos_get_movie( $movie_id );
		$this->assertInstanceOf( 'MasVideos_Movie', $movie );
		$this->assertSame( '7.2', (string) $movie->get_average_rating( 'edit' ) );

		// Invalid or empty cells preserve the rating. Both endpoints are valid.
		foreach ( array( '', 'N/A', '7,2', '-1', '12', '0', '10' ) as $value ) {
			$update_csv = $this->create_csv(
				array(
					array( 'ID', 'Title', 'vote_average' ),
					array( (string) $movie_id, 'Rated Movie', $value ),
				)
			);

			$updater = new MasVideos_Movie_CSV_Importer(
				$update_csv,
				array(
					'mapping'         => array(
						'ID'           => 'id',
						'Title'        => 'name',
						'vote_average' => 'average_rating',
					),
					'parse'           => true,
					'update_existing' => true,
				)
			);

			$results = $updater->import();
			$this->assertEmpty( $results['failed'], $value );
			$this->assertEmpty( $results['skipped'], $value );
			$this->assertSame( array( $movie_id ), $results['updated'], $value );

			$expected = in_array( $value, array( '0', '10' ), true ) ? $value : '7.2';
			$this->assertSame( $expected, (string) masvideos_get_movie( $movie_id )->get_average_rating( 'edit' ), $value );
		}
	}

	/** Use the admin mapper and real CSV reader rather than injecting parsed attributes. */
	private function import_attribute_row( $row, $update_existing = null ) {
		$headers = array_keys( $row );
		$mapper  = new ReflectionMethod( 'MasVideos_Movie_CSV_Importer_Controller', 'auto_map_columns' );
		$mapper->setAccessible( true );
		$mapped = $mapper->invoke( new MasVideos_Movie_CSV_Importer_Controller(), $headers );
		$reader = new MasVideos_Movie_CSV_Importer(
			$this->create_csv( array( $headers, array_values( $row ) ) ),
			array(
				'mapping'         => array_combine( $headers, $mapped ),
				'parse'           => true,
				'update_existing' => null === $update_existing ? isset( $row['ID'] ) : $update_existing,
			)
		);
		return $reader->import();
	}

	private function reload_attributes( $id ) {
		clean_post_cache( $id );
		return ( new MasVideos_Movie( $id ) )->get_attributes( 'edit' );
	}

	public function test_sample_movie_attribute_columns_and_values() {
		$file   = fopen( MASVIDEOS_ABSPATH . 'sample-data/sample_movie.csv', 'r' );
		$header = fgetcsv( $file, 0, ',', '"', '' );
		$values = fgetcsv( $file, 0, ',', '"', '' );
		fclose( $file );
		$this->assertCount( 240, $header );
		$this->assertCount( 240, $values );
		$sample = array_combine( $header, $values );
		foreach ( array( 'Gallery Images', 'Movie Embed Content', 'Movie Censor Rating' ) as $column ) {
			$this->assertArrayHasKey( $column, $sample );
		}
		$this->assertSame( '7.2', $sample['vote_average'] );
		$this->assertSame( 'Language', $sample['Attribute 1 name'] );
		$this->assertSame( 'English', $sample['Attribute 1 value(s)'] );
		$this->assertSame( '1', $sample['Attribute 1 visible'] );
		$this->assertSame( '1', $sample['Attribute 1 global'] );
	}

	public function test_attributes_survive_reload_and_partial_updates() {
		$row = array(
			'Title'                => 'Movie with attributes',
			'Attribute 1 name'     => 'Language',
			'Attribute 1 value(s)' => 'English, Tamil',
			'Attribute 1 visible'  => '1',
			'Attribute 1 global'   => '1',
			'Attribute 2 name'     => 'Format',
			'Attribute 2 value(s)' => 'HD, 4K',
			'Attribute 2 visible'  => '0',
			'Attribute 2 global'   => '0',
		);
		$result = $this->import_attribute_row( $row );
		$this->assertEmpty( $result['failed'], wp_json_encode( $result ) );
		$this->assertCount( 1, $result['imported'] );
		$id    = $result['imported'][0];
		$attrs = $this->reload_attributes( $id );
		$this->assertSame( array( 'movie_language', 'format' ), array_keys( $attrs ) );
		$lang = $attrs['movie_language'];
		$this->assertTrue( $lang->is_taxonomy() );
		$this->assertTrue( $lang->get_visible() );
		$this->assertSame( 0, $lang->get_position() );
		$this->assertSame( 'Language', $lang->get_taxonomy_object()->attribute_label );
		$this->assertSame( array( 'English', 'Tamil' ), wp_get_object_terms( $id, 'movie_language', array( 'fields' => 'names' ) ) );
		$this->assertFalse( $attrs['format']->is_taxonomy() );
		$this->assertFalse( $attrs['format']->get_visible() );
		$this->assertSame( 1, $attrs['format']->get_position() );
		$this->assertSame( array( 'HD', '4K' ), $attrs['format']->get_options() );

		$update = array(
			'ID'                   => (string) $id,
			'Title'                => 'Updated movie',
			'Attribute 1 name'     => 'Language',
			'Attribute 1 value(s)' => 'German',
			'Attribute 1 global'   => '1',
		);
		$result = $this->import_attribute_row( $update );
		$this->assertSame( array( $id ), $result['updated'], wp_json_encode( $result ) );
		$attrs = $this->reload_attributes( $id );
		$this->assertSame( $lang->get_id(), $attrs['movie_language']->get_id() );
		$this->assertSame( array( 'German' ), wp_get_object_terms( $id, 'movie_language', array( 'fields' => 'names' ) ) );
		$this->assertSame( array( 'HD', '4K' ), $attrs['format']->get_options() );

		$update['Attribute 1 value(s)'] = '';
		$result = $this->import_attribute_row( $update );
		$this->assertSame( array( $id ), $result['updated'] );
		$this->assertSame( array( 'German' ), wp_get_object_terms( $id, 'movie_language', array( 'fields' => 'names' ) ) );

		// Simulate another batch that loads the movie before its taxonomy was registered.
		unregister_taxonomy( 'movie_language' );
		$local = array(
			'ID'                   => (string) $id,
			'Title'                => 'Updated movie',
			'Attribute 1 name'     => 'Format',
			'Attribute 1 value(s)' => 'Blu-ray',
			'Attribute 1 global'   => '0',
		);
		$result = $this->import_attribute_row( $local );
		$this->assertSame( array( $id ), $result['updated'], wp_json_encode( $result ) );
		$attrs = $this->reload_attributes( $id );
		$this->assertSame( array( 'Blu-ray' ), $attrs['format']->get_options() );
		$this->assertSame( 1, $attrs['format']->get_position() );
		$this->assertFalse( $attrs['format']->get_visible() );
		$this->assertSame( array( 'German' ), wp_list_pluck( $attrs['movie_language']->get_terms(), 'name' ) );

		$reject = static function ( $term, $taxonomy ) {
			return 'movie_language' === $taxonomy ? new WP_Error( 'rejected', 'Rejected term' ) : $term;
		};
		add_filter( 'pre_insert_term', $reject, 10, 2 );
		try {
			$update['Attribute 1 value(s)'] = 'English, French';
			$result = $this->import_attribute_row( $update );
			$this->assertCount( 1, $result['failed'] );
			$this->assertEmpty( $result['updated'] );
			$this->assertSame( array( 'German' ), wp_get_object_terms( $id, 'movie_language', array( 'fields' => 'names' ) ) );
		} finally {
			remove_filter( 'pre_insert_term', $reject );
		}
	}

	public function test_existing_global_definition_is_registered_on_import() {
		$id = masvideos_create_attribute( array( 'name' => 'Audio language', 'slug' => 'audio', 'post_type' => 'movie' ) );
		$this->assertGreaterThan( 0, $id );
		$this->assertFalse( taxonomy_exists( 'movie_audio' ) );
		$result = $this->import_attribute_row(
			array(
				'Title'                => 'Existing attribute',
				'Attribute 1 name'     => 'Audio language',
				'Attribute 1 value(s)' => 'English',
				'Attribute 1 global'   => '1',
			)
		);
		$this->assertEmpty( $result['failed'], wp_json_encode( $result ) );
		$attrs = $this->reload_attributes( $result['imported'][0] );
		$this->assertSame( $id, $attrs['movie_audio']->get_id() );
		$this->assertSame( array( 'English' ), wp_list_pluck( $attrs['movie_audio']->get_terms(), 'name' ) );
	}

	public function test_taxonomy_disappearing_during_save_is_reported_as_a_row_error() {
		$row = array(
			'Title'                => 'Movie with existing terms',
			'Attribute 1 name'     => 'Language',
			'Attribute 1 value(s)' => 'English',
			'Attribute 1 global'   => '1',
		);
		$result = $this->import_attribute_row( $row );
		$this->assertCount( 1, $result['imported'] );
		$id     = $result['imported'][0];
		$before = get_post_meta( $id, '_movie_attributes', true );
		$unregister = static function ( $movie ) {
			unregister_taxonomy( 'movie_language' );
			return $movie;
		};
		add_filter( 'masvideos_movie_import_pre_insert_movie_object', $unregister );
		try {
			$row['ID']                   = (string) $id;
			$row['Attribute 1 value(s)'] = 'German';
			$result = $this->import_attribute_row( $row );
			$this->assertEmpty( $result['updated'] );
			$this->assertCount( 1, $result['failed'] );
			$this->assertSame( 'masvideos_invalid_movie_attribute', $result['failed'][0]->get_error_code() );
			$this->assertSame( $before, get_post_meta( $id, '_movie_attributes', true ) );
		} finally {
			remove_filter( 'masvideos_movie_import_pre_insert_movie_object', $unregister );
		}
	}

	public function test_invalid_taxonomy_fails_the_row() {
		$result = $this->import_attribute_row(
			array(
				'Title'                => 'Invalid attribute',
				'Attribute 1 name'     => 'category',
				'Attribute 1 value(s)' => 'Drama',
				'Attribute 1 global'   => '1',
			)
		);
		$this->assertCount( 1, $result['failed'] );
		$this->assertEmpty( $result['imported'] );
	}

	/* ---------------------------------------------------------------------
	 * 1.3.7 audit F3: failed rows must not leave or change movies.
	 * ------------------------------------------------------------------- */

	private function movie_ids_titled( $title ) {
		return get_posts(
			array(
				'post_type'   => 'movie',
				'title'       => $title,
				'post_status' => 'any',
				'fields'      => 'ids',
				'numberposts' => -1,
			)
		);
	}

	/** Unregister movie_language after the importer resolved its terms (audit reproducer A1). */
	public function unregister_language( $movie ) {
		unregister_taxonomy( 'movie_language' );
		return $movie;
	}

	public function test_failed_new_row_creates_no_movie_and_retry_creates_no_duplicate() {
		$row = array(
			'Name'                => 'Orphan probe',
			'Attribute 1 name'     => 'Language',
			'Attribute 1 value(s)' => 'English',
			'Attribute 1 global'   => '1',
		);

		add_filter( 'masvideos_movie_import_pre_insert_movie_object', array( $this, 'unregister_language' ) );
		try {
			foreach ( array( 1, 2 ) as $attempt ) {
				$result = $this->import_attribute_row( $row );
				$this->assertCount( 1, $result['failed'], "attempt $attempt" );
				$this->assertEmpty( $result['imported'], "attempt $attempt" );
				$this->assertSame( 'masvideos_invalid_movie_attribute', $result['failed'][0]->get_error_code() );
				$this->assertStringContainsString( 'movie_language', $result['failed'][0]->get_error_message() );
				$this->assertSame( array(), $this->movie_ids_titled( 'Orphan probe' ), "attempt $attempt" );
			}
		} finally {
			remove_filter( 'masvideos_movie_import_pre_insert_movie_object', array( $this, 'unregister_language' ) );
		}

		// Once the cause is gone the row imports exactly once.
		$result = $this->import_attribute_row( $row );
		$this->assertEmpty( $result['failed'], wp_json_encode( $result ) );
		$this->assertSame( $result['imported'], $this->movie_ids_titled( 'Orphan probe' ) );
		$this->assertSame( array( 'English' ), wp_get_object_terms( $result['imported'][0], 'movie_language', array( 'fields' => 'names' ) ) );
	}

	public function test_failed_update_row_preserves_existing_movie_values() {
		$result = $this->import_attribute_row(
			array(
				'Name'                => 'Original title',
				'Description'          => 'Original description',
				'Attribute 1 name'     => 'Language',
				'Attribute 1 value(s)' => 'English',
				'Attribute 1 global'   => '1',
				'Attribute 2 name'     => 'Format',
				'Attribute 2 value(s)' => 'HD',
				'Attribute 2 global'   => '0',
			)
		);
		$this->assertCount( 1, $result['imported'], wp_json_encode( $result ) );
		$id     = $result['imported'][0];
		$before = array( get_post( $id )->post_title, get_post( $id )->post_content, get_post_meta( $id, '_movie_attributes', true ) );

		add_filter( 'masvideos_movie_import_pre_insert_movie_object', array( $this, 'unregister_language' ) );
		try {
			$result = $this->import_attribute_row(
				array(
					'ID'                   => (string) $id,
					'Name'                => 'Changed title',
					'Description'          => 'Changed description',
					'Attribute 1 name'     => 'Language',
					'Attribute 1 value(s)' => 'German',
					'Attribute 1 global'   => '1',
					'Attribute 2 name'     => 'Format',
					'Attribute 2 value(s)' => '4K',
					'Attribute 2 global'   => '0',
				)
			);
		} finally {
			remove_filter( 'masvideos_movie_import_pre_insert_movie_object', array( $this, 'unregister_language' ) );
		}

		$this->assertCount( 1, $result['failed'] );
		$this->assertEmpty( $result['updated'] );
		clean_post_cache( $id );
		$this->assertSame( $before, array( get_post( $id )->post_title, get_post( $id )->post_content, get_post_meta( $id, '_movie_attributes', true ) ) );
	}

	/** Write-time failures (after validation passed) are reported honestly. */
	public function test_write_time_attribute_failure_on_new_and_existing_rows() {
		$row = array(
			'Name'                => 'Write failure',
			'Attribute 1 name'     => 'Language',
			'Attribute 1 value(s)' => 'English',
			'Attribute 1 global'   => '1',
			'Attribute 2 name'     => 'Country',
			'Attribute 2 value(s)' => 'India',
			'Attribute 2 global'   => '1',
		);
		$break = static function ( $object_id, $terms, $tt_ids, $taxonomy ) {
			if ( 'movie_language' === $taxonomy ) {
				unregister_taxonomy( 'movie_country' );
			}
		};

		// New row: the half-imported movie is removed and the row fails.
		add_action( 'set_object_terms', $break, 10, 4 );
		try {
			$result = $this->import_attribute_row( $row );
		} finally {
			remove_action( 'set_object_terms', $break, 10 );
		}
		$this->assertCount( 1, $result['failed'], wp_json_encode( $result ) );
		$this->assertEmpty( $result['imported'] );
		$this->assertStringContainsString( 'The movie was not imported', $result['failed'][0]->get_error_message() );
		$this->assertSame( array(), $this->movie_ids_titled( 'Write failure' ) );

		// Existing row: reported as failed, saying what was written; attributes unchanged.
		$result = $this->import_attribute_row( $row );
		$this->assertCount( 1, $result['imported'], wp_json_encode( $result ) );
		$id     = $result['imported'][0];
		$before = get_post_meta( $id, '_movie_attributes', true );

		$row['ID']                   = (string) $id;
		$row['Attribute 1 value(s)'] = 'Tamil';
		$row['Attribute 2 value(s)'] = 'France';
		add_action( 'set_object_terms', $break, 10, 4 );
		try {
			$result = $this->import_attribute_row( $row );
		} finally {
			remove_action( 'set_object_terms', $break, 10 );
		}
		$this->assertCount( 1, $result['failed'], wp_json_encode( $result ) );
		$this->assertEmpty( $result['updated'] );
		$this->assertStringContainsString( "Movie #$id was updated, but its attributes were not changed", $result['failed'][0]->get_error_message() );
		$this->assertSame( array( 'English' ), wp_get_object_terms( $id, 'movie_language', array( 'fields' => 'names' ) ) );
		$this->assertSame( $before, get_post_meta( $id, '_movie_attributes', true ) );
	}

	/* ---------------------------------------------------------------------
	 * PR #139 review R1: cleanup only removes a movie this save created.
	 * ------------------------------------------------------------------- */

	/** Unregister movie_country once movie_language has been assigned (a write-time failure). */
	public static function break_country_write( $object_id, $terms, $tt_ids, $taxonomy ) {
		if ( 'movie_language' === $taxonomy ) {
			unregister_taxonomy( 'movie_country' );
		}
	}

	private function two_attribute_row( $name ) {
		return array(
			'Name'                 => $name,
			'Attribute 1 name'     => 'Language',
			'Attribute 1 value(s)' => 'English',
			'Attribute 1 global'   => '1',
			'Attribute 2 name'     => 'Country',
			'Attribute 2 value(s)' => 'India',
			'Attribute 2 global'   => '1',
		);
	}

	private function import_with_write_failure( $row, $update_existing = null ) {
		add_action( 'set_object_terms', array( __CLASS__, 'break_country_write' ), 10, 4 );
		try {
			return $this->import_attribute_row( $row, $update_existing );
		} finally {
			remove_action( 'set_object_terms', array( __CLASS__, 'break_country_write' ), 10 );
		}
	}

	/** The reviewer's scenario: a pre-insert filter returns an existing published movie for a new row. */
	public function test_existing_movie_returned_by_filter_is_never_deleted() {
		$id    = self::factory()->post->create( array( 'post_type' => 'movie', 'post_status' => 'publish', 'post_title' => 'Original' ) );
		$match = static function ( $movie ) use ( $id ) {
			$existing = new MasVideos_Movie( $id );
			$existing->set_attributes( $movie->get_attributes( 'edit' ) );
			return $existing;
		};

		add_filter( 'masvideos_movie_import_pre_insert_movie_object', $match );
		try {
			$result = $this->import_with_write_failure( $this->two_attribute_row( 'Incoming row' ) );
		} finally {
			remove_filter( 'masvideos_movie_import_pre_insert_movie_object', $match );
		}

		$this->assertCount( 1, $result['failed'], wp_json_encode( $result ) );
		$this->assertStringContainsString( "Movie #$id was updated, but its attributes were not changed", $result['failed'][0]->get_error_message() );
		clean_post_cache( $id );
		$this->assertInstanceOf( 'WP_Post', get_post( $id ), 'Existing movie deleted' );
		$this->assertSame( 'publish', get_post_status( $id ) );
		$this->assertSame( array(), wp_get_object_terms( $id, 'movie_language', array( 'fields' => 'names' ) ) );
		$this->assertSame( array(), $this->movie_ids_titled( 'Incoming row' ) );
	}

	/** An "importing" placeholder that existed before the row is never deleted. */
	public function test_existing_importing_placeholder_is_never_deleted() {
		// As MasVideos_Movie_CSV_Importer::parse_id_field() creates them for a CSV ID.
		$id = wp_insert_post( array( 'post_type' => 'movie', 'post_status' => 'importing', 'post_title' => 'Import placeholder for 900' ) );
		$this->assertGreaterThan( 0, $id );
		add_post_meta( $id, '_original_id', '900' );

		$row       = $this->two_attribute_row( 'Placeholder row' );
		$row['ID'] = '900';
		$result    = $this->import_with_write_failure( $row, false );

		$this->assertCount( 1, $result['failed'], wp_json_encode( $result ) );
		$this->assertStringContainsString( "Movie #$id was saved, but its attributes were not changed", $result['failed'][0]->get_error_message() );
		clean_post_cache( $id );
		$this->assertInstanceOf( 'WP_Post', get_post( $id ), 'Placeholder deleted' );
		$this->assertSame( array(), wp_get_object_terms( $id, 'movie_language', array( 'fields' => 'names' ) ) );
	}

	/** A movie created by the failing row is removed, and only that movie. */
	public function test_movie_created_by_failing_row_is_removed() {
		$other  = self::factory()->post->create( array( 'post_type' => 'movie', 'post_status' => 'publish', 'post_title' => 'Bystander' ) );
		$result = $this->import_with_write_failure( $this->two_attribute_row( 'Created then removed' ) );

		$this->assertCount( 1, $result['failed'], wp_json_encode( $result ) );
		$this->assertStringStartsWith( 'The movie was not imported: ', $result['failed'][0]->get_error_message() );
		$this->assertSame( array(), $this->movie_ids_titled( 'Created then removed' ) );
		$this->assertInstanceOf( 'WP_Post', get_post( $other ) );
	}

	/** A cleanup that does not happen is reported, with the movie ID. */
	public function test_failed_cleanup_is_reported() {
		add_filter( 'pre_delete_post', '__return_false' );
		try {
			$result = $this->import_with_write_failure( $this->two_attribute_row( 'Undeletable' ) );
		} finally {
			remove_filter( 'pre_delete_post', '__return_false' );
		}

		$this->assertCount( 1, $result['failed'], wp_json_encode( $result ) );
		$ids = $this->movie_ids_titled( 'Undeletable' );
		$this->assertCount( 1, $ids );
		$this->assertStringContainsString( "the incomplete movie #{$ids[0]} could not be removed", $result['failed'][0]->get_error_message() );
	}

	/** R2 through the importer: a failed meta write on an update row is reported. */
	public function test_failed_attribute_meta_write_is_reported_for_update_row() {
		$row = $this->two_attribute_row( 'Meta failure' ) + array(
			'Attribute 3 name'     => 'Format',
			'Attribute 3 value(s)' => 'HD',
			'Attribute 3 global'   => '0',
		);
		$result = $this->import_attribute_row( $row );
		$this->assertCount( 1, $result['imported'], wp_json_encode( $result ) );
		$id     = $result['imported'][0];
		$before = get_post_meta( $id, '_movie_attributes', true );

		$block = static function ( $check, $object_id, $meta_key ) {
			return '_movie_attributes' === $meta_key ? false : $check;
		};
		$row['ID']                   = (string) $id;
		$row['Attribute 1 value(s)'] = 'Tamil';
		$row['Attribute 3 value(s)'] = '4K';
		add_filter( 'update_post_metadata', $block, 10, 3 );
		try {
			$result = $this->import_attribute_row( $row );
		} finally {
			remove_filter( 'update_post_metadata', $block, 10 );
		}

		$this->assertCount( 1, $result['failed'], wp_json_encode( $result ) );
		$this->assertStringContainsString( "Movie #$id was updated, but its attributes were not changed", $result['failed'][0]->get_error_message() );
		clean_post_cache( $id );
		$this->assertSame( array( 'English' ), wp_get_object_terms( $id, 'movie_language', array( 'fields' => 'names' ) ) );
		$this->assertSame( $before, get_post_meta( $id, '_movie_attributes', true ) );
	}

	/** 1.3.7 audit F1: escaped exception messages are not escaped twice in the import report. */
	public function test_unresolved_term_message_is_escaped_once() {
		$reject = static function ( $term, $taxonomy ) {
			return 'movie_language' === $taxonomy ? new WP_Error( 'rejected', 'Rejected term' ) : $term;
		};
		add_filter( 'pre_insert_term', $reject, 10, 2 );
		try {
			$result = $this->import_attribute_row(
				array(
					'Name'                => 'Unresolved term',
					'Attribute 1 name'     => 'Language',
					'Attribute 1 value(s)' => 'Klingon',
					'Attribute 1 global'   => '1',
				)
			);
		} finally {
			remove_filter( 'pre_insert_term', $reject );
		}

		$this->assertCount( 1, $result['failed'] );
		$message = $result['failed'][0]->get_error_message();
		$this->assertSame( 'Could not resolve all terms for &quot;movie_language&quot;.', $message );
		// html-csv-import-done.php prints esc_html( $message ), which must not re-encode it.
		$this->assertSame( $message, esc_html( $message ) );
		$this->assertSame( array(), $this->movie_ids_titled( 'Unresolved term' ) );
	}

	/* ---------------------------------------------------------------------
	 * 1.3.7 audit F5: imported ratings never replace local review averages.
	 * ------------------------------------------------------------------- */

	private function add_review( $movie_id, $rating, $approved = 1 ) {
		$comment_id = wp_insert_comment(
			array(
				'comment_post_ID'  => $movie_id,
				'comment_content'  => 'Review',
				'comment_approved' => $approved,
				'comment_type'     => 'review',
				'comment_meta'     => null === $rating ? array() : array( 'rating' => $rating ),
			)
		);
		// The rating meta is added after wp_insert_comment() updated the counts; recalculate as a review submission does.
		MasVideos_Comments::clear_transients( $movie_id );
		return $comment_id;
	}

	private function import_vote_average( $movie_id, $value ) {
		return $this->import_attribute_row(
			array(
				'ID'           => (string) $movie_id,
				'Name'        => get_post( $movie_id )->post_title,
				'vote_average' => $value,
			)
		);
	}

	private function ratings( $movie_id ) {
		clean_post_cache( $movie_id );
		return array(
			'average' => (string) get_post_meta( $movie_id, '_masvideos_average_rating', true ),
			'counts'  => get_post_meta( $movie_id, '_masvideos_rating_count', true ),
		);
	}

	public function test_new_and_unrated_movies_take_the_imported_rating() {
		$result = $this->import_attribute_row( array( 'Name' => 'New rated movie', 'vote_average' => '7.2' ) );
		$this->assertCount( 1, $result['imported'], wp_json_encode( $result ) );
		$id = $result['imported'][0];
		$this->assertSame( '7.2', $this->ratings( $id )['average'] );

		// Approved comments without a rating, and unapproved reviews, are not local ratings.
		$this->add_review( $id, null );
		$this->add_review( $id, 3, 0 );
		foreach ( array( '6.5', '0', '10' ) as $value ) {
			$result = $this->import_vote_average( $id, $value );
			$this->assertSame( array( $id ), $result['updated'], $value );
			$this->assertSame( $value, $this->ratings( $id )['average'], $value );
		}
		$this->assertEmpty( $this->ratings( $id )['counts'] );
	}

	public function test_movie_with_approved_reviews_keeps_its_local_average() {
		$result = $this->import_attribute_row( array( 'Name' => 'Reviewed movie', 'vote_average' => '7.2' ) );
		$id     = $result['imported'][0];
		$this->add_review( $id, 4 );
		$this->add_review( $id, 5 );
		$local = $this->ratings( $id );
		$this->assertSame( '4.50', $local['average'] );
		$this->assertSame( array( 4 => 1, 5 => 1 ), $local['counts'] );

		// Repeated updates, including the valid endpoints, blank and invalid cells.
		foreach ( array( '7.2', '0', '10', '', 'abc' ) as $value ) {
			$result = $this->import_vote_average( $id, $value );
			$this->assertSame( array( $id ), $result['updated'], $value );
			$this->assertSame( $local, $this->ratings( $id ), $value );
		}

		// A later review is still averaged locally.
		$this->add_review( $id, 3 );
		$this->assertSame( '4.00', $this->ratings( $id )['average'] );
	}

	public function test_existing_rating_is_kept_for_blank_or_invalid_cells_without_reviews() {
		$result = $this->import_attribute_row( array( 'Name' => 'Unreviewed movie', 'vote_average' => '6.1' ) );
		$id     = $result['imported'][0];
		foreach ( array( '', 'N/A', '11', '-1' ) as $value ) {
			$this->import_vote_average( $id, $value );
			$this->assertSame( '6.1', $this->ratings( $id )['average'], $value );
		}
	}
}

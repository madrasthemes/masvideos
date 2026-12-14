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
	private function import_attribute_row( $row ) {
		$headers = array_keys( $row );
		$mapper  = new ReflectionMethod( 'MasVideos_Movie_CSV_Importer_Controller', 'auto_map_columns' );
		$mapper->setAccessible( true );
		$mapped = $mapper->invoke( new MasVideos_Movie_CSV_Importer_Controller(), $headers );
		$reader = new MasVideos_Movie_CSV_Importer(
			$this->create_csv( array( $headers, array_values( $row ) ) ),
			array(
				'mapping'         => array_combine( $headers, $mapped ),
				'parse'           => true,
				'update_existing' => isset( $row['ID'] ),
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
}

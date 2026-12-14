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

	/**
	 * Load importer dependencies.
	 */
	public function set_up() {
		parent::set_up();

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
}

<?php
/**
 * Tests for the TMDB Importer interactive preview & selection (#37).
 *
 * @package MasVideos/Tests
 * @group   importer
 */

defined( 'ABSPATH' ) || exit;

class MasVideos_Test_TMDB_Importer_Preview extends MasVideos_Unit_Test_Case {

	/**
	 * Temporary CSV files created during tests.
	 *
	 * @var string[]
	 */
	private $temp_files = array();

	/**
	 * Load TMDB importer dependencies.
	 */
	public function set_up() {
		parent::set_up();

		if ( ! class_exists( 'WP_Importer', false ) ) {
			require_once ABSPATH . 'wp-admin/includes/class-wp-importer.php';
		}

		if ( ! class_exists( 'MasVideos_TMDB_Importer_Controller', false ) ) {
			include_once MASVIDEOS_ABSPATH . 'includes/admin/importers/class-masvideos-tmdb-importer-controller.php';
		}
	}

	/**
	 * Clean up temporary files.
	 */
	public function tear_down() {
		foreach ( $this->temp_files as $file ) {
			if ( file_exists( $file ) ) {
				@unlink( $file ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
			}
		}
		$this->temp_files = array();
		parent::tear_down();
	}

	/**
	 * Create a temporary CSV file inside WordPress uploads directory.
	 *
	 * @param array $rows CSV rows (header + data).
	 * @return string
	 */
	private function create_upload_csv( array $rows ) {
		$upload_dir = wp_upload_dir( null, false );
		wp_mkdir_p( $upload_dir['path'] );

		$path = trailingslashit( $upload_dir['path'] ) . 'masvideos-tmdb-test-' . wp_generate_password( 8, false ) . '.csv';
		$fp   = fopen( $path, 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
		foreach ( $rows as $row ) {
			fputcsv( $fp, $row );
		}
		fclose( $fp ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
		$this->temp_files[] = $path;
		return $path;
	}

	/**
	 * Verify validate_import_file rejects unsafe paths and accepts uploads CSVs.
	 */
	public function test_validate_import_file_checks_location_and_type() {
		$controller = new MasVideos_TMDB_Importer_Controller();

		$this->assertWPError( $controller->validate_import_file( '' ) );
		$this->assertWPError( $controller->validate_import_file( 'https://example.com/test.csv' ) );
		$this->assertWPError( $controller->validate_import_file( '/etc/passwd' ) );

		$outside_csv = tempnam( sys_get_temp_dir(), 'tmdb-outside-' ) . '.csv';
		file_put_contents( $outside_csv, "Title\nTest\n" );
		$this->temp_files[] = $outside_csv;
		$this->assertWPError( $controller->validate_import_file( $outside_csv ) );

		$valid_csv = $this->create_upload_csv(
			array(
				array( 'Title', 'TMDB ID' ),
				array( 'Movie One', '101' ),
			)
		);
		$validated = $controller->validate_import_file( $valid_csv );
		$this->assertSame( realpath( $valid_csv ), $validated );
	}

	/**
	 * Verify read_csv_preview_items parses movies and counts TV show episodes.
	 */
	public function test_read_csv_preview_items_movies_and_tv_shows() {
		$movie_csv = $this->create_upload_csv(
			array(
				array( 'Title', 'Short description', 'Description', 'Movie Release Date', 'Movie Run Time', 'Genres', 'Images', 'TMDB ID', 'IMDB ID' ),
				array( 'Upcoming One', 'Tag 1', 'Overview 1', '2026-05-01', '120', 'Action,Drama', 'https://image.tmdb.org/t/p/original/poster1.jpg', '501', 'tt0501' ),
				array( 'Upcoming Two', 'Tag 2', 'Overview 2', '2026-06-15', '95', 'Comedy', '', '502', 'tt0502' ),
			)
		);

		$_REQUEST['type'] = 'movie';
		$controller       = new MasVideos_TMDB_Importer_Controller();
		$parsed           = $controller->read_csv_preview_items( $movie_csv );

		$this->assertIsArray( $parsed );
		$this->assertCount( 2, $parsed['preview_items'] );
		$this->assertSame( 'Upcoming One', $parsed['preview_items'][0]['title'] );
		$this->assertSame( 'https://image.tmdb.org/t/p/original/poster1.jpg', $parsed['preview_items'][0]['image'] );
		$this->assertSame( '2026-05-01', $parsed['preview_items'][0]['release_date'] );
		$this->assertSame( '120', $parsed['preview_items'][0]['runtime'] );

		$tv_csv = $this->create_upload_csv(
			array(
				array( 'Title', 'Description', 'Genres', 'Images', 'TMDB ID', 'type', 'Parent TV Show' ),
				array( 'Show Alpha', 'Show overview', 'Sci-Fi', 'https://image.tmdb.org/t/p/original/show.jpg', '901', 'tv_show', '' ),
				array( 'Episode 1', 'Ep 1 overview', '', '', '9001', 'episode', 'Show Alpha' ),
				array( 'Episode 2', 'Ep 2 overview', '', '', '9002', 'episode', 'Show Alpha' ),
			)
		);

		$_REQUEST['type'] = 'tv_show';
		$tv_controller    = new MasVideos_TMDB_Importer_Controller();
		$tv_parsed        = $tv_controller->read_csv_preview_items( $tv_csv );

		$this->assertCount( 1, $tv_parsed['preview_items'] );
		$this->assertSame( 'Show Alpha', $tv_parsed['preview_items'][0]['title'] );
		$this->assertSame( 2, $tv_parsed['preview_items'][0]['episode_count'] );
	}

	/**
	 * Verify build_filtered_csv_rows filters selected rows, applies edits, and updates episode parent titles.
	 */
	public function test_build_filtered_csv_rows_filters_and_updates_edits() {
		$controller = new MasVideos_TMDB_Importer_Controller();
		$headers    = array( 'Title', 'Description', 'Genres', 'Images', 'Movie Release Date', 'Movie Run Time' );
		$rows       = array(
			array(
				'Title'              => 'Movie A',
				'Description'        => 'Desc A',
				'Genres'             => 'Action',
				'Images'             => 'https://image.tmdb.org/t/p/original/a.jpg',
				'Movie Release Date' => '2026-01-01',
				'Movie Run Time'     => '100',
			),
			array(
				'Title'              => 'Movie B',
				'Description'        => 'Desc B',
				'Genres'             => 'Comedy',
				'Images'             => 'https://image.tmdb.org/t/p/original/b.jpg',
				'Movie Release Date' => '2026-02-01',
				'Movie Run Time'     => '90',
			),
		);

		$edited = array(
			1 => array(
				'Title'  => 'Movie B (Edited)',
				'Genres' => 'Comedy,Family',
			),
		);

		$filtered = $controller->build_filtered_csv_rows( $headers, $rows, array( 1 ), $edited, 'movie' );

		$this->assertCount( 1, $filtered );
		$this->assertSame( 'Movie B (Edited)', $filtered[0]['Title'] );
		$this->assertSame( 'Comedy,Family', $filtered[0]['Genres'] );
		$this->assertSame( 'Desc B', $filtered[0]['Description'] );

		// TV show episode parent title sync.
		$tv_headers = array( 'Title', 'Description', 'type', 'Parent TV Show' );
		$tv_rows    = array(
			array(
				'Title'          => 'Show One',
				'Description'    => 'Desc 1',
				'type'           => 'tv_show',
				'Parent TV Show' => '',
			),
			array(
				'Title'          => 'Show Two',
				'Description'    => 'Desc 2',
				'type'           => 'tv_show',
				'Parent TV Show' => '',
			),
			array(
				'Title'          => 'Ep 1',
				'Description'    => 'Ep Desc',
				'type'           => 'episode',
				'Parent TV Show' => 'Show One',
			),
			array(
				'Title'          => 'Ep 2',
				'Description'    => 'Ep Desc 2',
				'type'           => 'episode',
				'Parent TV Show' => 'Show Two',
			),
		);

		$tv_filtered = $controller->build_filtered_csv_rows(
			$tv_headers,
			$tv_rows,
			array( 0 ),
			array( 0 => array( 'Title' => 'Show One Renamed' ) ),
			'tv_show'
		);

		$this->assertCount( 2, $tv_filtered );
		$this->assertSame( 'Show One Renamed', $tv_filtered[0]['Title'] );
		$this->assertSame( 'Ep 1', $tv_filtered[1]['Title'] );
		$this->assertSame( 'Show One Renamed', $tv_filtered[1]['Parent TV Show'] );
	}
}

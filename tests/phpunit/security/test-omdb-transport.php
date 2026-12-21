<?php
/**
 * OMDb (IMDb) transport and importer tests: requests go through the WordPress HTTP API over HTTPS
 * with TLS verification enabled, handle errors safely, never leak the API key, and map OMDb
 * responses to MasVideos CSV rows.
 *
 * @package MasVideos/Tests
 * @group   security
 * @group   omdb
 */

defined( 'ABSPATH' ) || exit;

class MasVideos_Test_Omdb_Transport extends MasVideos_Unit_Test_Case {

	private $requests  = array();
	private $http_code = 200;
	private $http_body = '';

	public function set_up() {
		parent::set_up();

		if ( ! class_exists( 'MasVideos_OMDB' ) ) {
			include_once MASVIDEOS_ABSPATH . 'includes/integrations/omdb/class-masvideos-omdb.php';
		}

		$this->requests  = array();
		$this->http_code = 200;
		$this->http_body = wp_json_encode( array( 'Response' => 'True' ) );

		add_filter( 'pre_http_request', array( $this, 'mock_http' ), 10, 3 );
	}

	public function tear_down() {
		remove_filter( 'pre_http_request', array( $this, 'mock_http' ), 10 );
		parent::tear_down();
	}

	public function mock_http( $preempt, $args, $url ) {
		$this->requests[] = array(
			'url'                => $url,
			'sslverify'          => isset( $args['sslverify'] ) ? $args['sslverify'] : null,
			'reject_unsafe_urls' => isset( $args['reject_unsafe_urls'] ) ? $args['reject_unsafe_urls'] : null,
		);

		return array(
			'headers'  => array(),
			'body'     => $this->http_body,
			'response' => array(
				'code'    => $this->http_code,
				'message' => '',
			),
			'cookies'  => array(),
		);
	}

	private function new_omdb( $debug = false ) {
		return new MasVideos_OMDB(
			array(
				'apikey' => 'SECRETOMDB123',
				'debug'  => $debug,
			)
		);
	}

	private function new_controller() {
		if ( ! class_exists( 'WP_Importer' ) ) {
			require_once ABSPATH . 'wp-admin/includes/class-wp-importer.php';
		}
		if ( ! class_exists( 'MasVideos_IMDB_Importer_Controller' ) ) {
			require_once MASVIDEOS_ABSPATH . 'includes/admin/importers/class-masvideos-imdb-importer-controller.php';
		}

		return new MasVideos_IMDB_Importer_Controller();
	}

	public function test_requests_go_over_https_with_tls_verification_and_safe_http_api() {
		$omdb = $this->new_omdb();
		$omdb->getMovie( 'tt1285016' );

		$this->assertNotEmpty( $this->requests );
		foreach ( $this->requests as $request ) {
			$this->assertStringStartsWith( 'https://www.omdbapi.com/', $request['url'] );
			$this->assertNotSame( false, $request['sslverify'] );
			$this->assertTrue( (bool) $request['reject_unsafe_urls'] );
		}
	}

	public function test_request_pinned_to_omdb_host() {
		$omdb = $this->new_omdb();
		$omdb->getMovie( 'tt1285016@evil.example.com' );

		$this->assertNotEmpty( $this->requests );
		foreach ( $this->requests as $request ) {
			$host = wp_parse_url( $request['url'], PHP_URL_HOST );
			$this->assertSame( 'www.omdbapi.com', strtolower( (string) $host ) );
		}
	}

	public function test_non_200_and_error_responses_return_empty_array() {
		$omdb            = $this->new_omdb();
		$this->http_code = 401;
		$this->http_body = wp_json_encode(
			array(
				'Response' => 'False',
				'Error'    => 'Invalid API key!',
			)
		);

		$this->assertSame( array(), $omdb->getMovie( 'tt1285016' ) );
		$this->assertSame( 'Invalid API key!', $omdb->getLastError() );
	}

	public function test_omdb_response_false_returns_empty_array_with_error() {
		$omdb            = $this->new_omdb();
		$this->http_code = 200;
		$this->http_body = wp_json_encode(
			array(
				'Response' => 'False',
				'Error'    => 'Movie not found!',
			)
		);

		$this->assertSame( array(), $omdb->getMovie( 'tt0000000' ) );
		$this->assertSame( 'Movie not found!', $omdb->getLastError() );
	}

	public function test_wp_error_returns_empty_array() {
		$omdb = $this->new_omdb();

		$err = function () {
			return new WP_Error( 'http_request_failed', 'network error' );
		};
		add_filter( 'pre_http_request', $err, 20 );

		$this->assertSame( array(), $omdb->getMovie( 'tt1285016' ) );
		$this->assertSame( 'network error', $omdb->getLastError() );

		remove_filter( 'pre_http_request', $err, 20 );
	}

	public function test_debug_output_does_not_leak_api_key() {
		ob_start();
		$this->new_omdb( true )->getMovie( 'tt1285016' );
		$output = ob_get_clean();

		$this->assertStringNotContainsString( 'SECRETOMDB123', $output );
	}

	public function test_handle_movie_data_maps_fields_and_skips_na() {
		$controller = $this->new_controller();
		$omdb       = $this->new_omdb();

		$method = new ReflectionMethod( 'MasVideos_IMDB_Importer_Controller', 'handle_movie_data' );
		$method->setAccessible( true );

		$row = $method->invoke(
			$controller,
			$omdb,
			array(
				'Title'      => 'The Social Network',
				'Released'   => '01 Oct 2010',
				'Runtime'    => '120 min',
				'Rated'      => 'PG-13',
				'Genre'      => 'Biography, Drama',
				'Director'   => 'David Fincher',
				'Writer'     => 'N/A',
				'Actors'     => 'Jesse Eisenberg, Andrew Garfield',
				'Plot'       => 'As Harvard student Mark Zuckerberg creates the social networking site.',
				'Poster'     => 'http://m.media-amazon.com/images/M/MV5BMDIxMzBlZDktZjMxNy00ZGI4LTgxNDEtYWRlNzRjMjJmOGQ1XkEyXkFqcGc@._V1_QL75_UX380_CR0,4,380,562_.jpg',
				'imdbRating' => '7.8',
				'imdbID'     => 'tt1285016',
			)
		);

		$this->assertSame( 'The Social Network', $row['Title'] );
		$this->assertSame( '2010-10-01', $row['Movie Release Date'] );
		$this->assertSame( '120 min', $row['Movie Run Time'] );
		$this->assertSame( 'PG-13', $row['Movie Censor Rating'] );
		$this->assertSame( 'Biography,Drama', $row['Genres'] );
		$this->assertSame( '7.8', $row['Average Rating'] );
		$this->assertSame( 'tt1285016', $row['IMDB ID'] );
		$this->assertSame( 'https://m.media-amazon.com/images/M/MV5BMDIxMzBlZDktZjMxNy00ZGI4LTgxNDEtYWRlNzRjMjJmOGQ1XkEyXkFqcGc@._V1_QL75_UX380_CR0\,4\,380\,562_.jpg', $row['Images'] );
		$this->assertSame( 'Jesse Eisenberg', $row['Cast 1 Person Name'] );
		$this->assertSame( 'Andrew Garfield', $row['Cast 2 Person Name'] );
		$this->assertSame( 'David Fincher', $row['Crew 1 Person Name'] );
		$this->assertSame( 'Director', $row['Crew 1 Person Job'] );
		$this->assertArrayNotHasKey( 'Crew 2 Person Name', $row );
	}

	public function test_handle_tv_show_data_maps_seasons_and_episodes() {
		$controller = $this->new_controller();
		$omdb       = $this->new_omdb();

		$this->http_body = wp_json_encode(
			array(
				'Title'        => 'Breaking Bad',
				'Season'       => '1',
				'totalSeasons' => '1',
				'Episodes'     => array(
					array(
						'Title'    => 'Pilot',
						'Released' => '2008-01-20',
						'Episode'  => '1',
						'imdbID'   => 'tt0959621',
					),
				),
				'Response'     => 'True',
			)
		);

		$method = new ReflectionMethod( 'MasVideos_IMDB_Importer_Controller', 'handle_tv_show_data' );
		$method->setAccessible( true );

		$tv_data = $method->invoke(
			$controller,
			$omdb,
			array(
				'Title'        => 'Breaking Bad',
				'Plot'         => 'A chemistry teacher diagnosed with inoperable lung cancer.',
				'Genre'        => 'Crime, Drama',
				'Poster'       => 'N/A',
				'imdbID'       => 'tt0903747',
				'totalSeasons' => '1',
			)
		);

		$this->assertSame( 'tv_show', $tv_data['type'] );
		$this->assertSame( 'Breaking Bad', $tv_data['Title'] );
		$this->assertSame( 'tt0903747', $tv_data['IMDB ID'] );
		$this->assertArrayNotHasKey( 'Images', $tv_data );
		$this->assertSame( 'Season 1', $tv_data['Season 1 name'] );
		$this->assertSame( '2008', $tv_data['Season 1 year'] );
		$this->assertCount( 1, $tv_data['episodes'] );
		$this->assertSame( 'episode', $tv_data['episodes'][0]['type'] );
		$this->assertSame( 'Pilot', $tv_data['episodes'][0]['Title'] );
		$this->assertSame( '1', $tv_data['episodes'][0]['Episode Number'] );
		$this->assertSame( 'tt0959621', $tv_data['episodes'][0]['IMDB ID'] );
		$this->assertSame( 'Breaking Bad', $tv_data['episodes'][0]['Parent TV Show'] );
		$this->assertSame( 'Season 1', $tv_data['episodes'][0]['Parent Season'] );
	}
}

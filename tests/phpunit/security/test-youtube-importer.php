<?php
/**
 * YouTube integration & importer tests: transport security, ID/URL parsing,
 * API key redaction, and CSV row mapping.
 *
 * @package MasVideos/Tests
 * @group   security
 */

defined( 'ABSPATH' ) || exit;

class MasVideos_Test_YouTube_Importer extends MasVideos_Unit_Test_Case {

	private $requests  = array();
	private $http_code = 200;
	private $http_body = '';

	public function set_up() {
		parent::set_up();

		if ( ! class_exists( 'MasVideos_YouTube' ) ) {
			include_once MASVIDEOS_ABSPATH . 'includes/integrations/youtube/class-masvideos-youtube.php';
		}

		$this->requests  = array();
		$this->http_code = 200;
		$this->http_body = wp_json_encode( array( 'items' => array() ) );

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

	public function test_requests_use_https_tls_and_safe_http_api() {
		$youtube = new MasVideos_YouTube( array( 'apikey' => 'YTSECRETKEY123' ) );
		$youtube->get_popular_videos();

		$this->assertNotEmpty( $this->requests );
		foreach ( $this->requests as $request ) {
			$this->assertStringStartsWith( 'https://www.googleapis.com/youtube/v3/', $request['url'] );
			$this->assertNotSame( false, $request['sslverify'] );
			$this->assertTrue( (bool) $request['reject_unsafe_urls'] );
		}
	}

	public function test_non_200_response_redacts_api_key() {
		$youtube         = new MasVideos_YouTube( array( 'apikey' => 'YTSECRETKEY123' ) );
		$this->http_code = 403;
		$this->http_body = wp_json_encode(
			array(
				'error' => array(
					'message' => 'Bad key YTSECRETKEY123 provided',
				),
			)
		);

		$result = $youtube->get_popular_videos();
		$this->assertSame( array(), $result['items'] );
		$this->assertStringNotContainsString( 'YTSECRETKEY123', $youtube->get_last_error() );
	}

	public function test_extract_video_id() {
		$this->assertSame( 'dQw4w9WgXcQ', MasVideos_YouTube::extract_video_id( 'dQw4w9WgXcQ' ) );
		$this->assertSame( 'dQw4w9WgXcQ', MasVideos_YouTube::extract_video_id( 'https://www.youtube.com/watch?v=dQw4w9WgXcQ&t=10s' ) );
		$this->assertSame( 'dQw4w9WgXcQ', MasVideos_YouTube::extract_video_id( 'https://youtu.be/dQw4w9WgXcQ' ) );
		$this->assertSame( 'dQw4w9WgXcQ', MasVideos_YouTube::extract_video_id( 'https://www.youtube.com/embed/dQw4w9WgXcQ' ) );
		$this->assertSame( 'dQw4w9WgXcQ', MasVideos_YouTube::extract_video_id( 'https://www.youtube.com/shorts/dQw4w9WgXcQ' ) );
		$this->assertSame( '', MasVideos_YouTube::extract_video_id( 'https://evil.example.com/watch?v=dQw4w9WgXcQ' ) );
	}

	public function test_extract_playlist_and_channel_identifiers() {
		$this->assertSame( 'PLrAXtmErZgOeiKm4sgNOknGvNjby9efdf', MasVideos_YouTube::extract_playlist_id( 'https://www.youtube.com/playlist?list=PLrAXtmErZgOeiKm4sgNOknGvNjby9efdf' ) );
		$this->assertSame(
			array(
				'type'  => 'handle',
				'value' => '@GoogleDevelopers',
			),
			MasVideos_YouTube::extract_channel_identifier( 'https://www.youtube.com/@GoogleDevelopers' )
		);
		$this->assertSame(
			array(
				'type'  => 'id',
				'value' => 'UC_x5XG1OV2P6uZZ5FSM9Ttw',
			),
			MasVideos_YouTube::extract_channel_identifier( 'UC_x5XG1OV2P6uZZ5FSM9Ttw' )
		);
	}
}

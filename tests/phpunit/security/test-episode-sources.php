<?php
/**
 * Episode source editor regression tests for #92.
 *
 * @package MasVideos/Tests
 */

defined( 'ABSPATH' ) || exit;

class MasVideos_Test_Episode_Sources extends MasVideos_Unit_Test_Case {
	private $id;

	public function set_up() {
		parent::set_up();
		require_once MASVIDEOS_ABSPATH . 'includes/admin/meta-boxes/class-masvideos-meta-box-episode-data.php';
		require_once MASVIDEOS_ABSPATH . 'includes/admin/masvideos-meta-box-functions.php';
		$author = $this->make_user( 'administrator' );
		wp_set_current_user( $author );
		$this->id = self::factory()->post->create(
			array(
				'post_type'   => 'episode',
				'post_status' => 'publish',
				'post_author' => $author,
			)
		);
	}

	private function panel() {
		return array(
			'masvideos_episode_sources_present' => '1',
			'source_names'                     => array( 'Primary' ),
			'source_choice'                    => array( 'episode_embed' ),
			'source_embed_content'             => array( '<iframe src="https://www.youtube.com/embed/abc"></iframe>' ),
			'source_position'                  => array( '0' ),
		);
	}

	private function save_panel( $fields ) {
		$_POST = wp_slash( $fields + array( '_catalog_visibility' => 'visible' ) );
		MasVideos_Meta_Box_Episode_Data::save( $this->id, get_post( $this->id ) );
		return masvideos_get_episode( $this->id );
	}

	public function test_first_save_and_reordered_update() {
		$data    = $this->panel();
		$episode = $this->save_panel( $data );
		$this->assertTrue( $episode->has_sources() );
		$this->assertSame( $data['source_embed_content'][0], $episode->get_sources()[0]['embed_content'] );

		$data['source_names']            = array( 'Updated', 'Second' );
		$data['source_choice'][]         = 'episode_embed';
		$data['source_embed_content'][]  = 'Second embed';
		$data['source_position']         = array( '1', '0' );
		$sources                         = $this->save_panel( $data )->get_sources();
		$this->assertSame( array( 'Second', 'Updated' ), array_column( $sources, 'name' ) );
	}

	public function test_missing_or_partial_panel_preserves_sources() {
		$data  = $this->panel();
		$saved = $this->save_panel( $data )->get_sources();
		$this->assertNotEmpty( $saved );
		$this->assertSame( $saved, $this->save_panel( array() )->get_sources() );
		$data['source_names'][0] = 'Incomplete';
		foreach ( array( 'masvideos_episode_sources_present', 'source_embed_content', 'source_names' ) as $key ) {
			$partial = $data;
			unset( $partial[ $key ] );
			$this->assertSame( $saved, $this->save_panel( $partial )->get_sources(), $key );
		}
	}

	public function test_removing_last_source_clears_the_panel() {
		$data = $this->panel();
		$this->assertTrue( $this->save_panel( $data )->has_sources() );
		$data['source_names'][0] = '';
		$this->assertEmpty( $this->save_panel( $data )->get_sources() );
	}

	public function test_url_source_survives_editor_round_trip() {
		$data                            = $this->panel();
		$data['source_choice'][0]        = 'episode_url';
		$data['source_embed_content'][0] = '';
		$data['source_link'][0]          = 'https://example.org/video.mp4?a=1&b=2';
		$episode_object                  = $this->save_panel( $data );
		$previous                        = $GLOBALS['thepostid'] ?? null;
		$GLOBALS['thepostid']            = $this->id;
		ob_start();
		include MASVIDEOS_ABSPATH . 'includes/admin/meta-boxes/views/html-episode-data-sources.php';
		$html = ob_get_clean();
		$GLOBALS['thepostid'] = $previous;

		$tags   = new WP_HTML_Tag_Processor( $html );
		$fields = array();
		while ( $tags->next_tag( 'input' ) ) {
			$name = $tags->get_attribute( 'name' );
			if ( $name ) {
				$fields[] = rawurlencode( $name ) . '=' . rawurlencode( (string) $tags->get_attribute( 'value' ) );
			}
		}
		parse_str( implode( '&', $fields ), $posted );
		$this->assertSame( '1', $posted['masvideos_episode_sources_present'] );
		$this->assertSame( 'episode_url', $posted['source_choice'][0] );
		$this->assertSame( $data['source_link'][0], $posted['source_link'][0] );
		$posted['source_names'][0] = 'Renamed';
		$episode = $this->save_panel( $posted );
		$this->assertTrue( $episode->has_sources() );
		$this->assertSame( 'Renamed', $episode->get_sources()[0]['name'] );
		$this->assertSame( $data['source_link'][0], $episode->get_sources()[0]['link'] );
	}

	public function test_ajax_save_without_panel_marker() {
		$data = $this->panel();
		unset( $data['masvideos_episode_sources_present'] );
		$_POST = array(
			'post_id'  => $this->id,
			'security' => wp_create_nonce( 'save-sources-episode' ),
			'data'     => http_build_query( $data ),
		);
		$_REQUEST = $_POST;
		$result = $this->capture_ajax( array( 'MasVideos_AJAX', 'save_sources_episode' ) );
		$this->assertTrue( $result['json']['success'], $result['output'] );
		$this->assertTrue( masvideos_get_episode( $this->id )->has_sources() );
	}
}

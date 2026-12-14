<?php
/**
 * Unsupported theme single-content fallback (#89).
 *
 * @package MasVideos/Tests
 */

defined( 'ABSPATH' ) || exit;

class MasVideos_Test_Unsupported_Theme extends MasVideos_Unit_Test_Case {
	private $filter = array( 'MasVideos_Template_Loader', 'unsupported_theme_single_content_filter' );
	private $support;

	public function set_up() {
		parent::set_up();
		$this->support = get_theme_support( 'masvideos' );
		remove_theme_support( 'masvideos' );
		remove_filter( 'the_content', $this->filter, PHP_INT_MAX );
	}

	public function tear_down() {
		remove_theme_support( 'masvideos' );
		if ( true === $this->support ) {
			add_theme_support( 'masvideos' );
		} elseif ( is_array( $this->support ) ) {
			add_theme_support( 'masvideos', ...$this->support );
		}
		parent::tear_down();
	}

	private function visit( $type = 'video', $args = array() ) {
		$id = self::factory()->post->create(
			$args + array(
				'post_type'   => $type,
				'post_status' => 'publish',
			)
		);
		$this->go_to( add_query_arg( array( 'post_type' => $type, 'p' => $id ), home_url( '/' ) ) );
		$this->assertTrue( have_posts(), $type );
		the_post();
		$this->assertSame( $id, get_queried_object_id() );
		MasVideos_Template_Loader::unsupported_theme_init();
		return $id;
	}

	public function test_theme_support_opt_out_and_ordinary_posts() {
		add_theme_support( 'masvideos' );
		$this->visit();
		$this->assertFalse( has_filter( 'the_content', $this->filter ) );
		remove_theme_support( 'masvideos' );
		add_filter( 'masvideos_enable_unsupported_theme_fallback', '__return_false' );
		$this->visit();
		$this->assertFalse( has_filter( 'the_content', $this->filter ) );
		remove_filter( 'masvideos_enable_unsupported_theme_fallback', '__return_false' );
		$this->visit( 'post' );
		$this->assertFalse( has_filter( 'the_content', $this->filter ) );
	}

	public function test_all_single_templates_and_missing_template_fallback() {
		$seen = array();
		add_filter(
			'masvideos_get_template_part',
			static function ( $path, $slug, $name ) use ( &$seen ) {
				$seen[] = basename( $path );
				return '';
			},
			10,
			3
		);
		foreach ( array( 'video', 'movie', 'tv_show', 'episode', 'person', 'video_playlist', 'movie_playlist', 'tv_show_playlist' ) as $type ) {
			$this->visit( $type );
			$this->assertSame( PHP_INT_MAX, has_filter( 'the_content', $this->filter ) );
			$this->assertSame( 'Original', call_user_func( $this->filter, 'Original' ) );
			$this->assertSame( 'content-single-' . str_replace( '_', '-', $type ) . '.php', array_pop( $seen ) );
		}
	}

	public function test_secondary_post_and_password_form_are_untouched() {
		$this->visit();
		$secondary = self::factory()->post->create_and_get( array( 'post_type' => 'video' ) );
		$GLOBALS['post'] = $secondary;
		setup_postdata( $secondary );
		$this->assertSame( 'Secondary', call_user_func( $this->filter, 'Secondary' ) );
		wp_reset_postdata();
		$this->visit( 'movie', array( 'post_password' => 'locked' ) );
		$this->assertTrue( post_password_required() );
		$this->assertSame( 'Password form', call_user_func( $this->filter, 'Password form' ) );
	}

	public function test_video_player_and_description_render_once() {
		$blocks = 0;
		$codes  = 0;
		register_block_type(
			'masvideos-test/counter',
			array(
				'render_callback' => static function () use ( &$blocks ) {
					++$blocks;
					return 'BLOCK_RESULT';
				},
			)
		);
		add_shortcode(
			'mv_test_count',
			static function () use ( &$codes ) {
				++$codes;
				return 'SHORTCODE_RESULT';
			}
		);
		try {
			$id = $this->visit(
				'video',
				array(
					'post_content'   => '<!-- wp:masvideos-test/counter /--> [mv_test_count]',
					'comment_status' => 'open',
					'meta_input'     => array(
						'_video_choice'        => 'video_embed',
						'_video_embed_content' => '<iframe src="https://www.youtube.com/embed/abc"></iframe>',
					),
				)
			);
			$html = apply_filters( 'the_content', get_the_content() );
			$this->assertStringContainsString( 'id="video-' . $id . '"', $html );
			$this->assertStringContainsString( 'youtube.com/embed/abc', $html );
			$this->assertStringNotContainsString( 'single-video__title', $html );
			$this->assertStringNotContainsString( 'commentform', $html );
			$this->assertSame( 1, $blocks );
			$this->assertSame( 1, $codes );
			$this->assertSame( 1, substr_count( $html, 'BLOCK_RESULT' ) );
			$this->assertSame( 1, substr_count( $html, 'SHORTCODE_RESULT' ) );
		} finally {
			unregister_block_type( 'masvideos-test/counter' );
			remove_shortcode( 'mv_test_count' );
		}
	}

	public function test_post_content_block_renders_movie_player_and_description() {
		$id = $this->visit(
			'movie',
			array(
				'post_content'   => '<!-- wp:paragraph --><p>Movie description</p><!-- /wp:paragraph -->',
				'comment_status' => 'open',
				'meta_input'     => array(
					'_movie_choice'        => 'movie_embed',
					'_movie_embed_content' => '<iframe src="https://www.youtube.com/embed/xyz"></iframe>',
				),
			)
		);
		$html = do_blocks( '<!-- wp:post-content /-->' );
		$this->assertStringContainsString( 'id="movie-' . $id . '"', $html );
		$this->assertStringContainsString( 'youtube.com/embed/xyz', $html );
		$this->assertSame( 1, substr_count( $html, 'Movie description' ) );
		$this->assertStringNotContainsString( 'single-movie__title', $html );
		$this->assertStringNotContainsString( 'commentform', $html );
	}

	public function test_exception_restores_hooks_and_buffers() {
		$this->visit();
		$video = 'masvideos_template_single_video_title';
		$movie = 'masvideos_template_single_movie_title';
		$tabs  = array( 'reviews' => array( 'callback' => 'comments_template' ), 'custom' => array( 'content' => 'keep' ) );
		$fail  = function () use ( $video, $movie, $tabs ) {
			$this->assertFalse( has_action( 'masvideos_single_video_summary', $video ) );
			$this->assertSame( 5, has_action( 'masvideos_single_movie_summary', $movie ) );
			$this->assertFalse( has_action( 'masvideos_after_single_video_summary', 'comments_template' ) );
			$this->assertSame( array( 'custom' => $tabs['custom'] ), apply_filters( 'masvideos_template_single_video_tabs', $tabs ) );
			$this->assertSame( 'Nested', call_user_func( $this->filter, 'Nested' ) );
			ob_start();
			echo 'Partial';
			throw new RuntimeException( 'Template failed' );
		};
		add_filter( 'masvideos_get_template_part', $fail );
		$level = ob_get_level();
		try {
			call_user_func( $this->filter, 'Original' );
			$this->fail( 'Expected the template exception.' );
		} catch ( RuntimeException $e ) {
			$this->assertSame( 'Template failed', $e->getMessage() );
		} finally {
			remove_filter( 'masvideos_get_template_part', $fail );
		}
		$this->assertSame( $level, ob_get_level() );
		$this->assertSame( 5, has_action( 'masvideos_single_video_summary', $video ) );
		$this->assertSame( 60, has_action( 'masvideos_after_single_video_summary', 'comments_template' ) );
		$this->assertSame( $tabs, apply_filters( 'masvideos_template_single_video_tabs', $tabs ) );
		$this->assertNull( apply_filters( 'masvideos_single_description_content', null ) );
	}
}

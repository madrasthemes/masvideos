<?php
/**
 * Orphaned episode and media cleanup on movie/TV show deletion (#40).
 *
 * @package MasVideos/Tests
 */

defined( 'ABSPATH' ) || exit;

class MasVideos_Test_Orphan_Cleanup_On_Delete extends MasVideos_Unit_Test_Case {
	private function make_post( $type, $status = 'publish', $parent = 0 ) {
		return self::factory()->post->create(
			array(
				'post_type'   => $type,
				'post_status' => $status,
				'post_parent' => $parent,
			)
		);
	}

	private function make_attachment( $parent = 0 ) {
		return self::factory()->attachment->create(
			array(
				'post_parent' => $parent,
			)
		);
	}

	public function test_delete_movie_cleans_up_associated_media() {
		$movie      = $this->make_post( 'movie' );
		$thumb      = $this->make_attachment();
		$gallery_1  = $this->make_attachment();
		$gallery_2  = $this->make_attachment();
		$video_file = $this->make_attachment();
		$child      = $this->make_attachment( $movie );

		update_post_meta( $movie, '_thumbnail_id', $thumb );
		update_post_meta( $movie, '_movie_image_gallery', $gallery_1 . ',' . $gallery_2 );
		update_post_meta( $movie, '_movie_attachment_id', $video_file );

		$this->assertInstanceOf( 'WP_Post', wp_delete_post( $movie, true ) );

		$this->assertNull( get_post( $thumb ) );
		$this->assertNull( get_post( $gallery_1 ) );
		$this->assertNull( get_post( $gallery_2 ) );
		$this->assertNull( get_post( $video_file ) );
		$this->assertNull( get_post( $child ) );
	}

	public function test_delete_tv_show_cleans_up_episodes_and_media() {
		$tv_show        = $this->make_post( 'tv_show' );
		$show_thumb     = $this->make_attachment();
		$show_gallery   = $this->make_attachment();
		$season_image   = $this->make_attachment();
		$ep_in_seasons  = $this->make_post( 'episode' );
		$ep_by_meta     = $this->make_post( 'episode' );
		$ep_thumb       = $this->make_attachment();
		$ep_video_file  = $this->make_attachment();

		update_post_meta( $tv_show, '_thumbnail_id', $show_thumb );
		update_post_meta( $tv_show, '_tv_show_image_gallery', (string) $show_gallery );
		update_post_meta(
			$tv_show,
			'_seasons',
			array(
				array(
					'name'     => 'Season 1',
					'image_id' => $season_image,
					'episodes' => array( $ep_in_seasons ),
				),
			)
		);

		update_post_meta( $ep_in_seasons, '_tv_show_id', $tv_show );
		update_post_meta( $ep_in_seasons, '_thumbnail_id', $ep_thumb );
		update_post_meta( $ep_by_meta, '_tv_show_id', $tv_show );
		update_post_meta( $ep_by_meta, '_episode_attachment_id', $ep_video_file );

		$this->assertInstanceOf( 'WP_Post', wp_delete_post( $tv_show, true ) );

		$this->assertNull( get_post( $ep_in_seasons ) );
		$this->assertNull( get_post( $ep_by_meta ) );
		$this->assertNull( get_post( $show_thumb ) );
		$this->assertNull( get_post( $show_gallery ) );
		$this->assertNull( get_post( $season_image ) );
		$this->assertNull( get_post( $ep_thumb ) );
		$this->assertNull( get_post( $ep_video_file ) );
	}

	public function test_trash_does_not_delete_episodes_or_media() {
		$tv_show   = $this->make_post( 'tv_show' );
		$episode   = $this->make_post( 'episode' );
		$thumbnail = $this->make_attachment( $tv_show );

		update_post_meta( $tv_show, '_thumbnail_id', $thumbnail );
		update_post_meta( $episode, '_tv_show_id', $tv_show );

		wp_trash_post( $tv_show );

		$this->assertInstanceOf( 'WP_Post', get_post( $episode ) );
		$this->assertInstanceOf( 'WP_Post', get_post( $thumbnail ) );
	}

	public function test_shared_media_and_reassigned_episodes_are_preserved() {
		$tv_show       = $this->make_post( 'tv_show' );
		$other_tv_show = $this->make_post( 'tv_show' );
		$other_movie   = $this->make_post( 'movie' );
		$shared_poster = $this->make_attachment();
		$shared_gal    = $this->make_attachment();
		$reassigned_ep = $this->make_post( 'episode' );

		update_post_meta( $tv_show, '_thumbnail_id', $shared_poster );
		update_post_meta( $tv_show, '_tv_show_image_gallery', (string) $shared_gal );
		update_post_meta(
			$tv_show,
			'_seasons',
			array(
				array(
					'name'     => 'Season 1',
					'episodes' => array( $reassigned_ep ),
				),
			)
		);

		update_post_meta( $reassigned_ep, '_tv_show_id', $other_tv_show );
		update_post_meta( $other_movie, '_thumbnail_id', $shared_poster );
		update_post_meta( $other_movie, '_movie_image_gallery', (string) $shared_gal );

		$this->assertInstanceOf( 'WP_Post', wp_delete_post( $tv_show, true ) );

		$this->assertInstanceOf( 'WP_Post', get_post( $shared_poster ) );
		$this->assertInstanceOf( 'WP_Post', get_post( $shared_gal ) );
		$this->assertInstanceOf( 'WP_Post', get_post( $reassigned_ep ) );
	}
}

<?php
/**
 * Person credit lifecycle and public visibility (#91).
 *
 * @package MasVideos/Tests
 */

defined( 'ABSPATH' ) || exit;

class MasVideos_Test_Person_Credit_Sync extends MasVideos_Unit_Test_Case {
	private function make_post( $type, $status = 'publish' ) {
		return self::factory()->post->create(
			array(
				'post_type'   => $type,
				'post_status' => $status,
			)
		);
	}

	public function test_delete_removes_duplicate_roles_in_one_save_per_person() {
		foreach ( array( 'movie', 'tv_show' ) as $type ) {
			$title  = $this->make_post( $type );
			$keep   = $this->make_post( $type );
			$person = $this->make_post( 'person' );
			$other  = $this->make_post( 'person' );
			$row    = array( 'id' => (string) $person, 'position' => 0 );
			update_post_meta( $title, '_cast', array( $row, $row ) );
			update_post_meta( $title, '_crew', array( $row, array( 'id' => $other, 'position' => 1 ) ) );
			$cast = '_' . $type . '_cast';
			$crew = '_' . $type . '_crew';
			update_post_meta( $person, $cast, array( $title, $keep, (string) $title ) );
			update_post_meta( $person, $crew, array( $title ) );
			update_post_meta( $other, $crew, array( $keep, $title ) );

			$saves  = array();
			$record = static function ( $id ) use ( &$saves ) {
				$saves[] = $id;
			};
			add_action( 'masvideos_update_person', $record );
			try {
				$this->assertInstanceOf( 'WP_Post', wp_delete_post( $title, true ) );
			} finally {
				remove_action( 'masvideos_update_person', $record );
			}
			$this->assertSame( array( $person, $other ), $saves );
			$this->assertSame( array( $keep ), get_post_meta( $person, $cast, true ) );
			$this->assertEmpty( get_post_meta( $person, $crew, true ) );
			$this->assertSame( array( $keep ), get_post_meta( $other, $crew, true ) );
		}
	}

	public function test_malformed_legacy_rows_do_not_block_deletion() {
		$person = $this->make_post( 'person' );
		$movie  = $this->make_post( 'movie' );
		update_post_meta( $movie, '_cast', array( null, 'invalid', array(), array( 'id' => array() ), array( 'id' => $person ) ) );
		update_post_meta( $movie, '_crew', 'invalid' );
		update_post_meta( $person, '_movie_cast', array( $movie ) );
		$this->assertInstanceOf( 'WP_Post', wp_delete_post( $movie, true ) );
		$this->assertEmpty( get_post_meta( $person, '_movie_cast', true ) );
	}

	public function test_unrelated_deletion_leaves_credits_alone() {
		$id     = $this->make_post( 'post' );
		$person = $this->make_post( 'person' );
		update_post_meta( $id, '_cast', array( array( 'id' => $person ) ) );
		update_post_meta( $person, '_movie_cast', array( $id ) );
		wp_delete_post( $id, true );
		$this->assertSame( array( $id ), get_post_meta( $person, '_movie_cast', true ) );
	}

	public function test_trash_restore_and_permanent_delete_refresh_visibility() {
		$movie  = $this->make_post( 'movie' );
		$person = $this->make_post( 'person' );
		$ids    = array( $movie );
		update_post_meta( $movie, '_cast', array( array( 'id' => $person, 'position' => 0 ) ) );
		update_post_meta( $person, '_movie_cast', $ids );
		$this->assertSame( $ids, masvideos_get_valid_person_credit_ids( $ids, 'movie' ) );
		wp_trash_post( $movie );
		$this->assertSame( $ids, get_post_meta( $person, '_movie_cast', true ) );
		$this->assertSame( array(), masvideos_get_valid_person_credit_ids( $ids, 'movie' ) );
		wp_untrash_post( $movie );
		wp_publish_post( $movie );
		$this->assertSame( $ids, masvideos_get_valid_person_credit_ids( $ids, 'movie' ) );
		wp_delete_post( $movie, true );
		$this->assertSame( array(), masvideos_get_valid_person_credit_ids( $ids, 'movie' ) );
	}

	public function test_batch_validation_preserves_order_and_reuses_results() {
		global $wpdb;
		$first   = $this->make_post( 'movie' );
		$second  = $this->make_post( 'movie' );
		$show    = $this->make_post( 'tv_show' );
		$deleted = $this->make_post( 'movie' );
		wp_delete_post( $deleted, true );
		$ids = array( $second, $show, $deleted, (string) $first, $second, $this->make_post( 'movie', 'draft' ), $this->make_post( 'movie', 'private' ) );
		$before = $wpdb->num_queries;
		$this->assertSame( array( $second, $first ), masvideos_get_valid_person_credit_ids( $ids, 'movie' ) );
		$this->assertLessThanOrEqual( 1, $wpdb->num_queries - $before );
		$before = $wpdb->num_queries;
		$this->assertSame( array( $first, $second ), masvideos_get_valid_person_credit_ids( array( $first, $deleted, $second, $first ), 'movie' ) );
		$this->assertSame( $before, $wpdb->num_queries );
		$this->assertSame( array( $show ), masvideos_get_valid_person_credit_ids( $ids, 'tv_show' ) );
	}
}

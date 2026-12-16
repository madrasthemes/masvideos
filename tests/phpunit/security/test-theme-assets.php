<?php
/** Theme stylesheet and script opt-outs used by Vodi. */
defined( 'ABSPATH' ) || exit;

class MasVideos_Test_Theme_Assets extends MasVideos_Unit_Test_Case {
    public function test_theme_can_supply_its_own_styles_and_bootstrap() {
        $this->go_to( home_url( '/' ) );
        $handles = array( 'popper', 'bootstrap-util', 'bootstrap-tab', 'bootstrap-dropdown' );
        $styles = wp_styles()->queue;
        $scripts = wp_scripts()->queue;
        add_filter( 'masvideos_enqueue_styles', '__return_empty_array' );
        add_filter( 'masvideos_enqueue_bootstrap_js', '__return_false' );
        try {
            wp_dequeue_style( 'masvideos-general' );
            foreach ( $handles as $handle ) {
                wp_dequeue_script( $handle );
            }
            MasVideos_Frontend_Scripts::load_scripts();
            $this->assertSame( array(), MasVideos_Frontend_Scripts::get_styles() );
            $this->assertFalse( wp_style_is( 'masvideos-general', 'enqueued' ) );
            foreach ( $handles as $handle ) {
                $this->assertNotContains( $handle, wp_scripts()->queue );
            }
            remove_filter( 'masvideos_enqueue_styles', '__return_empty_array' );
            remove_filter( 'masvideos_enqueue_bootstrap_js', '__return_false' );
            MasVideos_Frontend_Scripts::load_scripts();
            $this->assertTrue( wp_style_is( 'masvideos-general', 'enqueued' ) );
            $this->assertContains( 'bootstrap-dropdown', wp_scripts()->queue );
        } finally {
            remove_filter( 'masvideos_enqueue_styles', '__return_empty_array' );
            remove_filter( 'masvideos_enqueue_bootstrap_js', '__return_false' );
            wp_styles()->queue = $styles;
            wp_scripts()->queue = $scripts;
        }
    }
}

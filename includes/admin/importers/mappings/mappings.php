<?php
/**
 * Load up extra automatic mappings for the CSV importer.
 *
 * @package MasVideos\Admin\Importers
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once dirname( __FILE__ ) . '/default.php';
require_once dirname( __FILE__ ) . '/generic.php';
require_once dirname( __FILE__ ) . '/wordpress.php';

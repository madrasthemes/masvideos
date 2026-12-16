<?php
/**
 * Init MasVideos OMDb API integration.
 *
 * @package MasVideos/Integrations
 */

defined( 'ABSPATH' ) || exit;

/**
 * MasVideos_OMDB Class.
 */
class MasVideos_OMDB {

	/**
	 * OMDb API base URL.
	 *
	 * @var string
	 */
	private $api_url = 'https://www.omdbapi.com/';

	/**
	 * OMDb API key.
	 *
	 * @var string
	 */
	private $apikey = '';

	/**
	 * Debug mode flag.
	 *
	 * @var bool
	 */
	private $debug = false;

	/**
	 * Last error message returned by OMDb or transport.
	 *
	 * @var string
	 */
	private $last_error = '';

	/**
	 * Constructor.
	 *
	 * @param array|string $config Configuration array (with 'apikey', 'debug') or API key string.
	 */
	public function __construct( $config = array() ) {
		if ( is_string( $config ) ) {
			$this->setAPIKey( $config );
		} elseif ( is_array( $config ) ) {
			if ( isset( $config['apikey'] ) ) {
				$this->setAPIKey( $config['apikey'] );
			}
			if ( isset( $config['debug'] ) ) {
				$this->setDebug( $config['debug'] );
			}
		}
	}

	/**
	 * Set the OMDb API key.
	 *
	 * @param string $apikey API key.
	 */
	public function setAPIKey( $apikey ) {
		$this->apikey = is_string( $apikey ) ? trim( $apikey ) : '';
	}

	/**
	 * Get the OMDb API key.
	 *
	 * @return string
	 */
	public function getAPIKey() {
		return $this->apikey;
	}

	/**
	 * Set debug mode.
	 *
	 * @param bool $debug Debug flag.
	 */
	public function setDebug( $debug = false ) {
		$this->debug = (bool) $debug;
	}

	/**
	 * Get debug mode status.
	 *
	 * @return bool
	 */
	public function getDebug() {
		return $this->debug;
	}

	/**
	 * Get the last error message.
	 *
	 * @return string
	 */
	public function getLastError() {
		return $this->last_error;
	}

	/**
	 * Perform an API request to OMDb.
	 *
	 * @param array $params Query parameters (excluding apikey).
	 * @return array Decoded response array, or empty array on failure.
	 */
	private function _call( $params = array() ) {
		$this->last_error = '';

		if ( empty( $this->apikey ) || ! is_array( $params ) ) {
			return array();
		}

		$query_args = array_merge(
			$params,
			array(
				'apikey' => $this->apikey,
				'r'      => 'json',
			)
		);

		$url = add_query_arg( $query_args, $this->api_url );

		if ( $this->debug ) {
			// Never expose the API key in debug output.
			$safe_params = $params;
			unset( $safe_params['apikey'] );
			echo '<pre>' . esc_html( add_query_arg( $safe_params, $this->api_url ) ) . '</pre>';
		}

		// Pin the request to the intended OMDb endpoint over HTTPS.
		$parsed       = wp_parse_url( $url );
		$allowed_host = wp_parse_url( $this->api_url, PHP_URL_HOST );

		if ( empty( $parsed['host'] ) || empty( $parsed['scheme'] ) || 'https' !== strtolower( $parsed['scheme'] ) || strtolower( $parsed['host'] ) !== strtolower( $allowed_host ) ) {
			return array();
		}

		$response = wp_safe_remote_get(
			$url,
			array(
				'timeout'   => (int) apply_filters( 'masvideos_omdb_request_timeout', 15 ),
				'sslverify' => true,
			)
		);

		if ( is_wp_error( $response ) ) {
			$this->last_error = $response->get_error_message();
			return array();
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		$data = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( 200 !== $code ) {
			if ( is_array( $data ) && ! empty( $data['Error'] ) ) {
				$this->last_error = (string) $data['Error'];
			}
			return array();
		}

		if ( ! is_array( $data ) ) {
			return array();
		}

		if ( isset( $data['Response'] ) && 'False' === $data['Response'] ) {
			$this->last_error = ! empty( $data['Error'] ) ? (string) $data['Error'] : __( 'Unknown OMDb API error.', 'masvideos' );
			return array();
		}

		return $data;
	}

	/**
	 * Search OMDb by keyword.
	 *
	 * @param string $keyword Search keyword.
	 * @param string $type    Optional type ('movie', 'series', 'episode').
	 * @param string $year    Optional release year.
	 * @param int    $page    Page number (1-100).
	 * @return array List of matching items.
	 */
	public function search( $keyword, $type = '', $year = '', $page = 1 ) {
		$keyword = is_string( $keyword ) ? trim( $keyword ) : '';
		if ( '' === $keyword ) {
			return array();
		}

		$params = array(
			's'    => $keyword,
			'page' => max( 1, min( 100, absint( $page ) ) ),
		);

		if ( in_array( $type, array( 'movie', 'series', 'episode' ), true ) ) {
			$params['type'] = $type;
		}

		if ( '' !== $year && preg_match( '/^\d{4}$/', (string) $year ) ) {
			$params['y'] = (string) $year;
		}

		$result = $this->_call( $params );

		return ! empty( $result['Search'] ) && is_array( $result['Search'] ) ? $result['Search'] : array();
	}

	/**
	 * Search movies by keyword.
	 *
	 * @param string $keyword Search keyword.
	 * @param string $year    Optional release year.
	 * @param int    $page    Page number.
	 * @return array
	 */
	public function searchMovies( $keyword, $year = '', $page = 1 ) {
		return $this->search( $keyword, 'movie', $year, $page );
	}

	/**
	 * Search TV shows (series) by keyword.
	 *
	 * @param string $keyword Search keyword.
	 * @param string $year    Optional release year.
	 * @param int    $page    Page number.
	 * @return array
	 */
	public function searchTVShows( $keyword, $year = '', $page = 1 ) {
		return $this->search( $keyword, 'series', $year, $page );
	}

	/**
	 * Get a single item by IMDb ID.
	 *
	 * @param string $imdb_id IMDb ID (e.g. 'tt1285016').
	 * @param string $type    Optional type ('movie', 'series', 'episode').
	 * @param string $plot    Plot length ('short' or 'full').
	 * @return array
	 */
	public function getByImdbId( $imdb_id, $type = '', $plot = 'full' ) {
		$imdb_id = is_string( $imdb_id ) ? trim( $imdb_id ) : '';
		if ( '' === $imdb_id ) {
			return array();
		}

		$params = array(
			'i'    => $imdb_id,
			'plot' => ( 'short' === $plot ) ? 'short' : 'full',
		);

		if ( in_array( $type, array( 'movie', 'series', 'episode' ), true ) ) {
			$params['type'] = $type;
		}

		return $this->_call( $params );
	}

	/**
	 * Get a single item by exact title.
	 *
	 * @param string $title Title to look up.
	 * @param string $type  Optional type ('movie', 'series', 'episode').
	 * @param string $year  Optional release year.
	 * @param string $plot  Plot length ('short' or 'full').
	 * @return array
	 */
	public function getByTitle( $title, $type = '', $year = '', $plot = 'full' ) {
		$title = is_string( $title ) ? trim( $title ) : '';
		if ( '' === $title ) {
			return array();
		}

		$params = array(
			't'    => $title,
			'plot' => ( 'short' === $plot ) ? 'short' : 'full',
		);

		if ( in_array( $type, array( 'movie', 'series', 'episode' ), true ) ) {
			$params['type'] = $type;
		}

		if ( '' !== $year && preg_match( '/^\d{4}$/', (string) $year ) ) {
			$params['y'] = (string) $year;
		}

		return $this->_call( $params );
	}

	/**
	 * Get a movie by IMDb ID.
	 *
	 * @param string $imdb_id IMDb ID.
	 * @return array
	 */
	public function getMovie( $imdb_id ) {
		return $this->getByImdbId( $imdb_id, 'movie', 'full' );
	}

	/**
	 * Get a TV show (series) by IMDb ID.
	 *
	 * @param string $imdb_id IMDb ID.
	 * @return array
	 */
	public function getTVShow( $imdb_id ) {
		return $this->getByImdbId( $imdb_id, 'series', 'full' );
	}

	/**
	 * Get episodes for a TV show season.
	 *
	 * @param string $imdb_id       Series IMDb ID.
	 * @param int    $season_number Season number (1-based).
	 * @return array
	 */
	public function getSeason( $imdb_id, $season_number ) {
		$imdb_id       = is_string( $imdb_id ) ? trim( $imdb_id ) : '';
		$season_number = absint( $season_number );

		if ( '' === $imdb_id || $season_number < 1 ) {
			return array();
		}

		return $this->_call(
			array(
				'i'      => $imdb_id,
				'Season' => $season_number,
			)
		);
	}

	/**
	 * Get a single episode by IMDb ID or by series IMDb ID + season + episode.
	 *
	 * @param string   $imdb_id        Episode or Series IMDb ID.
	 * @param int|null $season_number  Optional season number.
	 * @param int|null $episode_number Optional episode number.
	 * @return array
	 */
	public function getEpisode( $imdb_id, $season_number = null, $episode_number = null ) {
		$imdb_id = is_string( $imdb_id ) ? trim( $imdb_id ) : '';
		if ( '' === $imdb_id ) {
			return array();
		}

		$params = array(
			'i'    => $imdb_id,
			'plot' => 'full',
		);

		if ( null !== $season_number && null !== $episode_number ) {
			$params['Season']  = absint( $season_number );
			$params['Episode'] = absint( $episode_number );
		} else {
			$params['type'] = 'episode';
		}

		return $this->_call( $params );
	}
}

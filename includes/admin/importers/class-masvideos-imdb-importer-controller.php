<?php
/**
 * Class MasVideos_IMDB_Importer_Controller file.
 *
 * @package MasVideos\Admin\Importers
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'WP_Importer' ) ) {
	return;
}

/**
 * Movie & TV Show importer controller - handles OMDb (IMDb) API in admin.
 *
 * @package     MasVideos/Admin/Importers
 * @version     1.0.0
 */
class MasVideos_IMDB_Importer_Controller {

	/**
	 * API results.
	 *
	 * @var array
	 */
	protected $results = array();

	/**
	 * API results data keys for CSV header.
	 *
	 * @var array
	 */
	protected $results_csv_data_key = array();

	/**
	 * API results data rows for CSV.
	 *
	 * @var array
	 */
	protected $results_csv_data = array();

	/**
	 * API results data count.
	 *
	 * @var int|string
	 */
	protected $results_csv_data_count = '';

	/**
	 * Generated CSV file path.
	 *
	 * @var string
	 */
	protected $file = '';

	/**
	 * Importer post type ('movie' or 'tv_show').
	 *
	 * @var string
	 */
	protected $type = '';

	/**
	 * The current import step.
	 *
	 * @var string
	 */
	protected $step = '';

	/**
	 * Progress steps.
	 *
	 * @var array
	 */
	protected $steps = array();

	/**
	 * Errors.
	 *
	 * @var array
	 */
	protected $errors = array();

	/**
	 * Constructor.
	 */
	public function __construct() {
		$default_steps = array(
			'fetch'   => array(
				'name'    => __( 'Fetch OMDb API', 'masvideos' ),
				'view'    => array( $this, 'fetch_form' ),
				'handler' => array( $this, 'fetch_form_handler' ),
			),
			'results' => array(
				'name'    => __( 'Import', 'masvideos' ),
				'view'    => array( $this, 'import_form' ),
				'handler' => '',
			),
		);

		$this->steps = apply_filters( 'masvideos_imdb_importer_steps', $default_steps );

		// phpcs:disable WordPress.CSRF.NonceVerification.NoNonceVerification
		$this->step                   = isset( $_REQUEST['step'] ) ? sanitize_key( $_REQUEST['step'] ) : current( array_keys( $this->steps ) );
		$this->file                   = isset( $_REQUEST['file'] ) ? masvideos_clean( wp_unslash( $_REQUEST['file'] ) ) : '';
		$this->type                   = ! empty( $_REQUEST['type'] ) ? masvideos_clean( wp_unslash( $_REQUEST['type'] ) ) : '';
		$this->results_csv_data_count = ! empty( $_REQUEST['result_count'] ) ? masvideos_clean( wp_unslash( $_REQUEST['result_count'] ) ) : '';
		// phpcs:enable WordPress.CSRF.NonceVerification.NoNonceVerification
	}

	/**
	 * Get the URL for the next step's screen.
	 *
	 * @param string $step Slug (default: current step).
	 * @return string      URL for next step if a next step exists.
	 */
	public function get_next_step_link( $step = '' ) {
		if ( ! $step ) {
			$step = $this->step;
		}

		$keys = array_keys( $this->steps );

		if ( end( $keys ) === $step ) {
			return admin_url();
		}

		$step_index = array_search( $step, $keys, true );

		if ( false === $step_index ) {
			return '';
		}

		$params = array(
			'step'         => $keys[ $step_index + 1 ],
			'file'         => str_replace( DIRECTORY_SEPARATOR, '/', $this->file ),
			'type'         => $this->type,
			'result_count' => $this->results_csv_data_count,
			'_wpnonce'     => wp_create_nonce( 'masvideos-imdb-fetch-data' ),
		);

		return add_query_arg( $params );
	}

	/**
	 * Dispatch the output of API page.
	 */
	public function dispatch() {
		// phpcs:ignore WordPress.CSRF.NonceVerification.NoNonceVerification
		if ( ! empty( $_POST['save_step'] ) && ! empty( $this->steps[ $this->step ]['handler'] ) ) {
			call_user_func( $this->steps[ $this->step ]['handler'], $this );
		}

		if ( isset( $this->steps[ $this->step ]['view'] ) ) {
			call_user_func( $this->steps[ $this->step ]['view'], $this );
		}
	}

	/**
	 * Check whether an import type is enabled for the active post types.
	 *
	 * @param string $type Import type key.
	 * @return bool
	 */
	private function is_enabled_import( $type ) {
		return is_string( $type ) && masvideos_is_post_type_enabled( false !== strpos( $type, 'tv-show' ) ? 'tv_show' : 'movie' );
	}

	/**
	 * Output the OMDb fetch form.
	 */
	protected function fetch_form() {
		wp_enqueue_script( 'masvideos-admin-meta-boxes' );

		$type_options = apply_filters(
			'masvideos_imdb_importer_type_options',
			array(
				'search-movie'     => __( 'Search Movie', 'masvideos' ),
				'movie-by-id'      => __( 'Movie By IMDb ID', 'masvideos' ),
				'movie-by-title'   => __( 'Movie By Title', 'masvideos' ),
				'search-tv-show'   => __( 'Search TV Show', 'masvideos' ),
				'tv-show-by-id'    => __( 'TV Show By IMDb ID', 'masvideos' ),
				'tv-show-by-title' => __( 'TV Show By Title', 'masvideos' ),
			)
		);
		$type_options = array_filter( $type_options, array( $this, 'is_enabled_import' ), ARRAY_FILTER_USE_KEY );

		// phpcs:disable WordPress.CSRF.NonceVerification.Missing
		$selected_type = isset( $_POST['masvideos-imdb-type'] ) ? masvideos_clean( wp_unslash( $_POST['masvideos-imdb-type'] ) ) : key( $type_options );
		$keyword       = isset( $_POST['masvideos-imdb-search-keyword'] ) ? masvideos_clean( wp_unslash( $_POST['masvideos-imdb-search-keyword'] ) ) : '';
		$imdb_id       = isset( $_POST['masvideos-imdb-id'] ) ? masvideos_clean( wp_unslash( $_POST['masvideos-imdb-id'] ) ) : '';
		$year          = isset( $_POST['masvideos-imdb-year'] ) && '' !== $_POST['masvideos-imdb-year'] ? absint( $_POST['masvideos-imdb-year'] ) : '';
		$page          = isset( $_POST['masvideos-imdb-page-number'] ) ? max( 1, absint( $_POST['masvideos-imdb-page-number'] ) ) : 1;
		// phpcs:enable WordPress.CSRF.NonceVerification.Missing

		include dirname( __FILE__ ) . '/views/html-imdb-import-fetch-form.php';
	}

	/**
	 * Handle the fetch form submission and prepare CSV data.
	 */
	public function fetch_form_handler() {
		check_admin_referer( 'masvideos-imdb-fetch-data' );

		if ( ! current_user_can( 'import' ) ) {
			$this->errors[] = __( 'You do not have permission to import.', 'masvideos' );
			return;
		}

		$api_key = get_option( 'masvideos_omdb_api', '' );
		$type    = isset( $_POST['masvideos-imdb-type'] ) ? masvideos_clean( wp_unslash( $_POST['masvideos-imdb-type'] ) ) : '';
		$page    = isset( $_POST['masvideos-imdb-page-number'] ) ? max( 1, absint( $_POST['masvideos-imdb-page-number'] ) ) : 1;
		$imdb_id = isset( $_POST['masvideos-imdb-id'] ) ? masvideos_clean( wp_unslash( $_POST['masvideos-imdb-id'] ) ) : '';
		$keyword = isset( $_POST['masvideos-imdb-search-keyword'] ) ? masvideos_clean( wp_unslash( $_POST['masvideos-imdb-search-keyword'] ) ) : '';
		$year    = isset( $_POST['masvideos-imdb-year'] ) && '' !== $_POST['masvideos-imdb-year'] ? (string) absint( $_POST['masvideos-imdb-year'] ) : '';

		if ( empty( $api_key ) ) {
			$this->errors[] = __( 'OMDb API Key is missing. Please configure it in Customize > MAS Videos > General.', 'masvideos' );
			return;
		}

		if ( empty( $type ) || ! $this->is_enabled_import( $type ) ) {
			$this->errors[] = __( 'Invalid or disabled import type.', 'masvideos' );
			return;
		}

		include_once MASVIDEOS_ABSPATH . 'includes/integrations/omdb/class-masvideos-omdb.php';

		$this->results                = array();
		$this->results_csv_data       = array();
		$this->results_csv_data_key   = array();
		$this->results_csv_data_count = 0;

		$omdb = new MasVideos_OMDB(
			array(
				'apikey' => $api_key,
				'debug'  => false,
			)
		);

		$append_row_keys = function ( array $row ) {
			$this->results_csv_data_key = array_values(
				array_unique(
					array_merge( $this->results_csv_data_key, array_keys( $row ) )
				)
			);
		};

		$append_tv_show_rows = function ( $tv_data ) use ( $append_row_keys ) {
			if ( ! is_array( $tv_data ) || empty( $tv_data ) ) {
				return;
			}

			$episodes = array();
			if ( ! empty( $tv_data['episodes'] ) && is_array( $tv_data['episodes'] ) ) {
				$episodes = $tv_data['episodes'];
				unset( $tv_data['episodes'] );
			}

			$this->results_csv_data[] = $tv_data;
			$append_row_keys( $tv_data );

			foreach ( $episodes as $episode ) {
				if ( is_array( $episode ) && ! empty( $episode ) ) {
					$this->results_csv_data[] = $episode;
					$append_row_keys( $episode );
				}
			}
		};

		switch ( $type ) {
			case 'search-movie':
				$this->type    = 'movie';
				$this->results = $omdb->searchMovies( $keyword, $year, $page );

				foreach ( $this->results as $item ) {
					if ( empty( $item['imdbID'] ) ) {
						continue;
					}

					$movie_data = $this->handle_movie_data( $omdb, $omdb->getMovie( $item['imdbID'] ) );
					if ( ! empty( $movie_data ) ) {
						$this->results_csv_data[] = $movie_data;
						$append_row_keys( $movie_data );
					}
				}
				break;

			case 'movie-by-id':
				$this->type = 'movie';
				if ( '' !== $imdb_id ) {
					$movie_data = $this->handle_movie_data( $omdb, $omdb->getMovie( $imdb_id ) );
					if ( ! empty( $movie_data ) ) {
						$this->results_csv_data[] = $movie_data;
						$append_row_keys( $movie_data );
					}
				}
				break;

			case 'movie-by-title':
				$this->type = 'movie';
				if ( '' !== $keyword ) {
					$movie_data = $this->handle_movie_data( $omdb, $omdb->getByTitle( $keyword, 'movie', $year, 'full' ) );
					if ( ! empty( $movie_data ) ) {
						$this->results_csv_data[] = $movie_data;
						$append_row_keys( $movie_data );
					}
				}
				break;

			case 'search-tv-show':
				$this->type    = 'tv_show';
				$this->results = $omdb->searchTVShows( $keyword, $year, $page );

				foreach ( $this->results as $item ) {
					if ( empty( $item['imdbID'] ) ) {
						continue;
					}

					$tv_data = $this->handle_tv_show_data( $omdb, $omdb->getTVShow( $item['imdbID'] ) );
					$append_tv_show_rows( $tv_data );
				}
				break;

			case 'tv-show-by-id':
				$this->type = 'tv_show';
				if ( '' !== $imdb_id ) {
					$tv_data = $this->handle_tv_show_data( $omdb, $omdb->getTVShow( $imdb_id ) );
					$append_tv_show_rows( $tv_data );
				}
				break;

			case 'tv-show-by-title':
				$this->type = 'tv_show';
				if ( '' !== $keyword ) {
					$tv_data = $this->handle_tv_show_data( $omdb, $omdb->getByTitle( $keyword, 'series', $year, 'full' ) );
					$append_tv_show_rows( $tv_data );
				}
				break;
		}

		$this->results_csv_data_count = count( $this->results_csv_data );

		if ( empty( $this->results_csv_data ) ) {
			$last_error     = $omdb->getLastError();
			$this->errors[] = ! empty( $last_error ) ? $last_error : __( 'No results found from OMDb API.', 'masvideos' );
			return;
		}

		$file = $this->handle_upload();
		if ( is_wp_error( $file ) ) {
			$this->errors[] = $file->get_error_message();
			return;
		}

		$this->file = $file;

		wp_safe_redirect( esc_url_raw( $this->get_next_step_link() ) );
		exit;
	}

	/**
	 * Check if an OMDb value is usable (non-empty and not 'N/A').
	 *
	 * @param mixed $value Raw OMDb field value.
	 * @return bool
	 */
	protected function has_omdb_value( $value ) {
		if ( is_array( $value ) ) {
			return ! empty( $value );
		}

		$trimmed = is_scalar( $value ) ? trim( (string) $value ) : '';
		return '' !== $trimmed && 'N/A' !== strtoupper( $trimmed );
	}

	/**
	 * Normalize an OMDb date string (e.g. '01 Oct 2010') to Y-m-d.
	 *
	 * @param string $date_string Raw date string.
	 * @return string
	 */
	protected function format_omdb_date( $date_string ) {
		if ( ! $this->has_omdb_value( $date_string ) ) {
			return '';
		}

		$timestamp = strtotime( $date_string );
		if ( false !== $timestamp ) {
			return gmdate( 'Y-m-d', $timestamp );
		}

		return trim( (string) $date_string );
	}

	/**
	 * Normalize an OMDb poster URL to HTTPS and escape commas for CSV image parsing.
	 *
	 * The CSV importer splits image lists on unescaped commas, while Amazon/IMDb poster
	 * URLs often contain commas in crop parameters (e.g. `CR0,4,380,562_.jpg`).
	 *
	 * @param string $poster_url Raw poster URL.
	 * @return string
	 */
	protected function format_omdb_poster( $poster_url ) {
		if ( ! $this->has_omdb_value( $poster_url ) ) {
			return '';
		}

		$poster_url = trim( (string) $poster_url );
		if ( 0 === strpos( $poster_url, 'http://' ) ) {
			$poster_url = 'https://' . substr( $poster_url, 7 );
		}

		$poster_url = esc_url_raw( $poster_url );

		return str_replace( ',', '\\,', $poster_url );
	}

	/**
	 * Parse a comma-separated OMDb list (Actors, Director, Writer) into clean names.
	 *
	 * @param string $raw_list Comma-separated string.
	 * @return array
	 */
	protected function parse_omdb_list( $raw_list ) {
		if ( ! $this->has_omdb_value( $raw_list ) ) {
			return array();
		}

		$items = array_map( 'trim', explode( ',', (string) $raw_list ) );
		return array_values(
			array_filter(
				$items,
				function ( $item ) {
					return $this->has_omdb_value( $item );
				}
			)
		);
	}

	/**
	 * Populate cast and crew CSV columns from OMDb Actors, Director, and Writer fields.
	 *
	 * @param array $target CSV row array (passed by reference).
	 * @param array $data   OMDb API response data.
	 */
	protected function populate_cast_and_crew( array &$target, array $data ) {
		if ( ! masvideos_is_post_type_enabled( 'person' ) ) {
			return;
		}

		$cast_no = 1;
		if ( ! empty( $data['Actors'] ) ) {
			foreach ( $this->parse_omdb_list( $data['Actors'] ) as $actor_name ) {
				$target[ "Cast {$cast_no} Person IMDB ID" ]   = '';
				$target[ "Cast {$cast_no} Person TMDB ID" ]   = '';
				$target[ "Cast {$cast_no} Person Name" ]      = $actor_name;
				$target[ "Cast {$cast_no} Person Images" ]    = '';
				$target[ "Cast {$cast_no} Person Category" ]  = 'Acting';
				$target[ "Cast {$cast_no} Person Character" ] = '';
				$target[ "Cast {$cast_no} Position" ]         = $cast_no;
				$cast_no++;
			}
		}

		$crew_no = 1;
		if ( ! empty( $data['Director'] ) ) {
			foreach ( $this->parse_omdb_list( $data['Director'] ) as $director_name ) {
				$target[ "Crew {$crew_no} Person IMDB ID" ]  = '';
				$target[ "Crew {$crew_no} Person TMDB ID" ]  = '';
				$target[ "Crew {$crew_no} Person Name" ]     = $director_name;
				$target[ "Crew {$crew_no} Person Images" ]   = '';
				$target[ "Crew {$crew_no} Person Category" ] = 'Directing';
				$target[ "Crew {$crew_no} Person Job" ]      = 'Director';
				$target[ "Crew {$crew_no} Position" ]        = $crew_no;
				$crew_no++;
			}
		}

		if ( ! empty( $data['Writer'] ) ) {
			foreach ( $this->parse_omdb_list( $data['Writer'] ) as $writer_name ) {
				$target[ "Crew {$crew_no} Person IMDB ID" ]  = '';
				$target[ "Crew {$crew_no} Person TMDB ID" ]  = '';
				$target[ "Crew {$crew_no} Person Name" ]     = $writer_name;
				$target[ "Crew {$crew_no} Person Images" ]   = '';
				$target[ "Crew {$crew_no} Person Category" ] = 'Writing';
				$target[ "Crew {$crew_no} Person Job" ]      = 'Writer';
				$target[ "Crew {$crew_no} Position" ]        = $crew_no;
				$crew_no++;
			}
		}
	}

	/**
	 * Generate movie data array for CSV from an OMDb movie response.
	 *
	 * @param MasVideos_OMDB $omdb OMDb client instance.
	 * @param array          $data OMDb API response array.
	 * @return array
	 */
	protected function handle_movie_data( $omdb, $data ) {
		$movie = array();

		if ( ! is_array( $data ) || empty( $data ) ) {
			return $movie;
		}

		if ( ! empty( $data['Title'] ) && $this->has_omdb_value( $data['Title'] ) ) {
			$movie['Title'] = $data['Title'];
		}

		if ( ! empty( $data['Plot'] ) && $this->has_omdb_value( $data['Plot'] ) ) {
			$movie['Description'] = $data['Plot'];
		}

		if ( ! empty( $data['Released'] ) ) {
			$release_date = $this->format_omdb_date( $data['Released'] );
			if ( '' !== $release_date ) {
				$movie['Movie Release Date'] = $release_date;
			}
		}

		if ( ! empty( $data['Runtime'] ) && $this->has_omdb_value( $data['Runtime'] ) ) {
			$movie['Movie Run Time'] = $data['Runtime'];
		}

		if ( ! empty( $data['Rated'] ) && $this->has_omdb_value( $data['Rated'] ) ) {
			$movie['Movie Censor Rating'] = $data['Rated'];
		}

		if ( ! empty( $data['imdbRating'] ) && $this->has_omdb_value( $data['imdbRating'] ) && is_numeric( $data['imdbRating'] ) ) {
			$movie['Average Rating'] = $data['imdbRating'];
		}

		if ( ! empty( $data['imdbID'] ) && $this->has_omdb_value( $data['imdbID'] ) ) {
			$movie['IMDB ID'] = $data['imdbID'];
		}

		if ( ! empty( $data['Poster'] ) ) {
			$poster = $this->format_omdb_poster( $data['Poster'] );
			if ( '' !== $poster ) {
				$movie['Images'] = $poster;
			}
		}

		if ( ! empty( $data['Genre'] ) && $this->has_omdb_value( $data['Genre'] ) ) {
			$movie['Genres'] = implode( ',', $this->parse_omdb_list( $data['Genre'] ) );
		}

		$this->populate_cast_and_crew( $movie, $data );

		return apply_filters(
			'masvideos_imdb_importer_handle_movie_data',
			$movie,
			$omdb,
			$data
		);
	}

	/**
	 * Generate episode data array for CSV from an OMDb episode item.
	 *
	 * @param MasVideos_OMDB $omdb           OMDb client instance.
	 * @param array          $data           OMDb episode array.
	 * @param string         $parent_tv_show Parent TV show title.
	 * @param string         $parent_season  Parent season name.
	 * @return array
	 */
	protected function handle_episode_data( $omdb, $data, $parent_tv_show, $parent_season ) {
		$episode = array();

		if ( ! is_array( $data ) || empty( $data ) ) {
			return $episode;
		}

		if ( ! empty( $data['Title'] ) && $this->has_omdb_value( $data['Title'] ) ) {
			$episode['Title'] = $data['Title'];
		}

		if ( ! empty( $data['Plot'] ) && $this->has_omdb_value( $data['Plot'] ) ) {
			$episode['Description'] = $data['Plot'];
		}

		if ( ! empty( $data['Released'] ) ) {
			$release_date = $this->format_omdb_date( $data['Released'] );
			if ( '' !== $release_date ) {
				$episode['Episode Release Date'] = $release_date;
			}
		}

		if ( ! empty( $data['Episode'] ) && $this->has_omdb_value( $data['Episode'] ) ) {
			$episode['Episode Number'] = $data['Episode'];
		}

		if ( ! empty( $data['Runtime'] ) && $this->has_omdb_value( $data['Runtime'] ) ) {
			$episode['Episode Run Time'] = $data['Runtime'];
		}

		if ( ! empty( $data['Poster'] ) ) {
			$poster = $this->format_omdb_poster( $data['Poster'] );
			if ( '' !== $poster ) {
				$episode['Images'] = $poster;
			}
		}

		if ( ! empty( $data['imdbID'] ) && $this->has_omdb_value( $data['imdbID'] ) ) {
			$episode['IMDB ID'] = $data['imdbID'];
		}

		$episode['type']           = 'episode';
		$episode['Parent TV Show'] = $parent_tv_show;
		$episode['Parent Season']  = $parent_season;

		return apply_filters( 'masvideos_imdb_importer_handle_episode_data', $episode, $omdb, $data, $parent_tv_show, $parent_season );
	}

	/**
	 * Generate TV show data array for CSV from an OMDb series response.
	 *
	 * @param MasVideos_OMDB $omdb OMDb client instance.
	 * @param array          $data OMDb API response array.
	 * @return array
	 */
	protected function handle_tv_show_data( $omdb, $data ) {
		$tv_show  = array();
		$episodes = array();

		if ( ! is_array( $data ) || empty( $data ) ) {
			return $tv_show;
		}

		if ( ! empty( $data['Title'] ) && $this->has_omdb_value( $data['Title'] ) ) {
			$tv_show['Title'] = $data['Title'];
		}

		if ( ! empty( $data['Plot'] ) && $this->has_omdb_value( $data['Plot'] ) ) {
			$tv_show['Description'] = $data['Plot'];
		}

		if ( ! empty( $data['imdbID'] ) && $this->has_omdb_value( $data['imdbID'] ) ) {
			$tv_show['IMDB ID'] = $data['imdbID'];
		}

		if ( ! empty( $data['Poster'] ) ) {
			$poster = $this->format_omdb_poster( $data['Poster'] );
			if ( '' !== $poster ) {
				$tv_show['Images'] = $poster;
			}
		}

		if ( ! empty( $data['Genre'] ) && $this->has_omdb_value( $data['Genre'] ) ) {
			$tv_show['Genres'] = implode( ',', $this->parse_omdb_list( $data['Genre'] ) );
		}

		$this->populate_cast_and_crew( $tv_show, $data );

		$total_seasons = isset( $data['totalSeasons'] ) && is_numeric( $data['totalSeasons'] ) ? absint( $data['totalSeasons'] ) : 0;
		$max_seasons   = (int) apply_filters( 'masvideos_imdb_import_max_seasons', 50 );

		if ( $total_seasons > 0 && ! empty( $data['imdbID'] ) ) {
			$season_index = 1;

			for ( $season_num = 1; $season_num <= min( $total_seasons, $max_seasons ); $season_num++ ) {
				$season_data = $omdb->getSeason( $data['imdbID'], $season_num );
				if ( ! is_array( $season_data ) || empty( $season_data ) ) {
					continue;
				}

				/* translators: %d: Season number */
				$season_name = sprintf( __( 'Season %d', 'masvideos' ), $season_num );
				$season_year = '';

				if ( ! empty( $season_data['Episodes'][0]['Released'] ) ) {
					$first_release = $this->format_omdb_date( $season_data['Episodes'][0]['Released'] );
					if ( '' !== $first_release ) {
						$season_year = substr( $first_release, 0, 4 );
					}
				}

				$tv_show[ "Season {$season_index} name" ]        = $season_name;
				$tv_show[ "Season {$season_index} image" ]       = '';
				$tv_show[ "Season {$season_index} description" ] = '';
				$tv_show[ "Season {$season_index} position" ]    = $season_num;
				$tv_show[ "Season {$season_index} number" ]      = $season_num;
				$tv_show[ "Season {$season_index} IMDB ID" ]     = '';
				$tv_show[ "Season {$season_index} year" ]        = $season_year;

				if ( ! empty( $season_data['Episodes'] ) && is_array( $season_data['Episodes'] ) ) {
					foreach ( $season_data['Episodes'] as $episode ) {
						$episodes[] = $this->handle_episode_data(
							$omdb,
							$episode,
							$tv_show['Title'] ?? '',
							$season_name
						);
					}
				}

				$season_index++;
			}
		}

		$tv_show['episodes'] = $episodes;
		$tv_show['type']     = 'tv_show';

		return apply_filters(
			'masvideos_imdb_importer_handle_tv_show_data',
			$tv_show,
			$omdb,
			$data
		);
	}

	/**
	 * Store results in a CSV file inside the uploads directory.
	 *
	 * @return string|WP_Error File path on success, or WP_Error on failure.
	 */
	protected function handle_upload() {
		$upload_dir = wp_upload_dir( null, false );

		$file_name = 'masvideos-imdb-csv-output' . time() . '-' . wp_generate_password( 12, false ) . '.csv';
		$file      = trailingslashit( $upload_dir['path'] ) . $file_name;

		$buffer   = fopen( 'php://temp', 'r+' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- in-memory PHP stream used only for fputcsv() formatting.
		fputcsv( $buffer, $this->results_csv_data_key );
		$line_keys = array_fill_keys( $this->results_csv_data_key, '' );
		foreach ( $this->results_csv_data as $line ) {
			fputcsv( $buffer, array_merge( $line_keys, $line ) );
		}
		rewind( $buffer );
		$csv = stream_get_contents( $buffer );
		fclose( $buffer ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose

		$wp_filesystem = masvideos_wp_filesystem();
		if ( ! $wp_filesystem || false === $wp_filesystem->put_contents( $file, $csv, FS_CHMOD_FILE ) ) {
			return new WP_Error( 'masvideos_imdb_csv_write_error', __( 'Couldn\'t create the file to store the CSV, or the path is invalid.', 'masvideos' ) );
		}

		$object = array(
			'post_title'     => basename( $file ),
			'post_content'   => $upload_dir['url'] . '/' . $file_name,
			'post_mime_type' => 'text/csv',
			'guid'           => $upload_dir['url'] . '/' . $file_name,
			'context'        => 'import',
			'post_status'    => 'private',
		);

		$id = wp_insert_attachment( $object, $file );

		wp_schedule_single_event( time() + DAY_IN_SECONDS, 'importer_scheduled_cleanup', array( $id ) );

		return $file;
	}

	/**
	 * Display the import confirmation form that hands off to the CSV importer.
	 */
	protected function import_form() {
		if ( ! in_array( $this->type, array( 'movie', 'tv_show' ), true ) || ! masvideos_is_post_type_enabled( $this->type ) ) {
			return;
		}

		$action   = admin_url( 'edit.php?post_type=' . $this->type . '&page=' . $this->type . '_importer' );
		$file_url = str_replace( ABSPATH, '', $this->file );
		if ( isset( $_SERVER['DOCUMENT_ROOT'] ) ) {
			$doc_root = trailingslashit( masvideos_clean( wp_unslash( $_SERVER['DOCUMENT_ROOT'] ) ) );
			$file_url = str_replace( $doc_root, '', $file_url );
		}

		include dirname( __FILE__ ) . '/views/html-imdb-import-form.php';
	}
}

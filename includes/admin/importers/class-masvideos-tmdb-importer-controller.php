<?php
/**
 * Class MasVideos_TMDB_Importer_Controller file.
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
 * Movie importer controller - handles tmdb api in admin.
 *
 * @package     MasVideos/Admin/Importers
 * @version     1.0.0
 */
class MasVideos_TMDB_Importer_Controller {

    /**
     * API results.
     *
     * @var array
     */
    protected $results = array();

    /**
     * API results data for CSV.
     *
     * @var array
     */
    protected $results_csv_data_key = array();

    /**
     * API results data for CSV.
     *
     * @var array
     */
    protected $results_csv_data = array();

    /**
     * API results data count.
     *
     * @var int
     */
    protected $results_csv_data_count = '';

    /**
     * API results.
     *
     * @var array
     */
    protected $file = '';


    /**
     * Importer type.
     *
     * @var array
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
            'fetch'  => array(
                'name'    => __( 'Fetch TMDB API', 'masvideos' ),
                'view'    => array( $this, 'fetch_form' ),
                'handler' => array( $this, 'fetch_form_handler' ),
            ),
            'results'  => array(
                'name'    => __( 'Import', 'masvideos' ),
                'view'    => array( $this, 'import_form' ),
                'handler' => array( $this, 'import_form_handler' ),
            ),
        );

        $this->steps = apply_filters( 'masvideos_tmdb_importer_steps', $default_steps );

        // phpcs:disable WordPress.CSRF.NonceVerification.NoNonceVerification
        $this->step             = isset( $_REQUEST['step'] ) ? sanitize_key( $_REQUEST['step'] ) : current( array_keys( $this->steps ) );
        $this->file             = isset( $_REQUEST['file'] ) ? masvideos_clean( wp_unslash( $_REQUEST['file'] ) ) : '';
        $this->type             = ! empty( $_REQUEST['type'] ) ? masvideos_clean( wp_unslash( $_REQUEST['type'] ) ) : '';
        $this->results_csv_data_count = ! empty( $_REQUEST['result_count'] ) ? masvideos_clean( wp_unslash( $_REQUEST['result_count'] ) ) : '';
        // $this->results_csv_data = ! empty( $_REQUEST['results_csv_data'] ) ? masvideos_clean( wp_unslash( $_REQUEST['results_csv_data'] ) ) : array();
    }

    /**
     * Get the URL for the next step's screen.
     *
     * @param string $step  slug (default: current step).
     * @return string       URL for next step if a next step exists.
     *                      Admin URL if it's the last step.
     *                      Empty string on failure.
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
            'step'            => $keys[ $step_index + 1 ],
            'file'            => str_replace( DIRECTORY_SEPARATOR, '/', $this->file ),
            'type'            => $this->type,
            'result_count'    => $this->results_csv_data_count,
            '_wpnonce'        => wp_create_nonce( 'masvideos-tmdb-fetch-data' ), // wp_nonce_url() escapes & to &amp; breaking redirects.
        );

        return add_query_arg( $params );
    }

    /**
     * Dispatch the output of api page.
     */
    public function dispatch() {        
        // phpcs:ignore WordPress.CSRF.NonceVerification.NoNonceVerification
        if ( ! empty( $_POST['save_step'] ) && ! empty( $this->steps[ $this->step ]['handler'] ) ) {
            call_user_func( $this->steps[ $this->step ]['handler'], $this );
        }
        // $this->output_header();
        // $this->output_steps();
        $this->output_errors();
        call_user_func( $this->steps[ $this->step ]['view'], $this );
        // $this->output_footer();
    }

    /**
     * Output information about the uploading process.
     */
    protected function fetch_form() {
        $type_options = apply_filters( 'masvideos_tmdb_importer_type_options', array(
            'search-movie'          => __( 'Search Movie', 'masvideos' ),
            'movie-by-id'           => __( 'Movie By ID', 'masvideos' ),
            'latest-movie'          => __( 'Latest Movie', 'masvideos' ),
            'now-playing-movies'    => __( 'Now Playing Movies', 'masvideos' ),
            'upcoming-movies'       => __( 'Upcoming Movies', 'masvideos' ),
            'popular-movies'        => __( 'Popular Movies', 'masvideos' ),
            'top-rated-movies'      => __( 'Top Rated Movies', 'masvideos' ),
            'discover-movies'       => __( 'Discover Movies', 'masvideos' ),
            'search-tv-show'        => __( 'Search TV Show', 'masvideos' ),
            'tv-show-by-id'         => __( 'TV Show By ID', 'masvideos' ),
            'latest-tv-show'        => __( 'Latest TV Show', 'masvideos' ),
            'on-air-tv-shows'       => __( 'ON Air TV Shows', 'masvideos' ),
            'on-air-today-tv-shows' => __( 'ON Air Today TV Shows', 'masvideos' ),
            'popular-tv-shows'      => __( 'Popular TV Shows', 'masvideos' ),
            'top-rated-tv-shows'    => __( 'Top Rated TV Shows', 'masvideos' ),
            'discover-tv-shows'     => __( 'Discover TV Shows', 'masvideos' ),
        ) );
        $type_options = array_filter( $type_options, array( $this, 'is_enabled_import' ), ARRAY_FILTER_USE_KEY );
        include dirname( __FILE__ ) . '/views/html-tmdb-import-fetch-form.php';
    }

    private function is_enabled_import( $type ) {
        return is_string( $type ) && masvideos_is_post_type_enabled( false !== strpos( $type, 'tv-show' ) ? 'tv_show' : 'movie' );
    }

    /**
     * Handle the upload form and store options.
     */
    public function fetch_form_handler() {
        check_admin_referer( 'masvideos-tmdb-fetch-data' );

        $api_key  = get_option( 'masvideos_tmdb_api', '' );
        $raw_lang = isset( $_POST['masvideos-tmdb-language'] )
            ? masvideos_clean( wp_unslash( $_POST['masvideos-tmdb-language'] ) )
            : '';
        $language = $this->normalize_tmdb_language( $raw_lang );

        $type     = isset( $_POST['masvideos-tmdb-type'] ) ? masvideos_clean( wp_unslash( $_POST['masvideos-tmdb-type'] ) ) : '';
        $page     = isset( $_POST['masvideos-tmdb-page-number'] ) ? absint( $_POST['masvideos-tmdb-page-number'] ) : 1;
        $tmdb_id  = isset( $_POST['masvideos-tmdb-id'] ) ? absint( $_POST['masvideos-tmdb-id'] ) : 0;
        $keyword  = isset( $_POST['masvideos-tmdb-search-keyword'] ) ? masvideos_clean( wp_unslash( $_POST['masvideos-tmdb-search-keyword'] ) ) : '';

        if ( empty( $api_key ) || empty( $type ) || ! $this->is_enabled_import( $type ) ) {
            return;
        }

        include_once MASVIDEOS_ABSPATH . 'includes/integrations/tmdb/class-masvideos-tmdb.php';

        $this->results                = array();
        $this->results_csv_data       = array();
        $this->results_csv_data_key   = array();
        $this->results_csv_data_count = 0;

        $tmdb = new MasVideos_TMDB( array(
            'apikey'   => $api_key,
            'lang'     => $language,
            'timezone' => 'Europe/London',
            'adult'    => false,
            'debug'    => false,
            'appender' => array(
                'movie'      => array( 'account_states', 'alternative_titles', 'credits', 'images', 'keywords', 'release_dates', 'videos', 'translations', 'similar', 'reviews', 'lists', 'changes', 'rating' ),
                'tvshow'     => array( 'account_states', 'alternative_titles', 'changes', 'content_rating', 'credits', 'external_ids', 'images', 'keywords', 'rating', 'similar', 'translations', 'videos' ),
                'season'     => array( 'changes', 'account_states', 'credits', 'external_ids', 'images', 'videos' ),
                'episode'    => array( 'changes', 'account_states', 'credits', 'external_ids', 'images', 'rating', 'videos' ),
                'person'     => array( 'movie_credits', 'tv_credits', 'combined_credits', 'external_ids', 'images', 'tagged_images', 'changes' ),
                'collection' => array( 'images' ),
                'company'    => array( 'movies' ),
            ),
        ) );

        /**
         * Helper: normalize TMDB results
         */
        $normalize_results = static function ( $data ) {
            return is_array( $data ) ? $data : array();
        };

        /**
         * Helper: push TV show + episodes into CSV buffers.
         */
        $append_tv_show_rows = function ( $tv_data, array &$episode_keys ) {
            if ( ! is_array( $tv_data ) ) {
                return;
            }

            $episodes = array();
            if ( ! empty( $tv_data['episodes'] ) && is_array( $tv_data['episodes'] ) ) {
                $episodes = $tv_data['episodes'];
                unset( $tv_data['episodes'] );
            }

            $this->results_csv_data[] = $tv_data;

            foreach ( $episodes as $episode ) {
                if ( is_array( $episode ) ) {
                    $this->results_csv_data[] = $episode;
                    if ( count( $episode_keys ) < count( $episode ) ) {
                        $episode_keys = array_keys( $episode );
                    }
                }
            }

            if ( count( $this->results_csv_data_key ) < count( $tv_data ) ) {
                $this->results_csv_data_key = array_keys( $tv_data );
            }
        };

        switch ( $type ) {

            /* ================= MOVIES ================= */

            case 'now-playing-movies':
            case 'upcoming-movies':
            case 'popular-movies':
            case 'top-rated-movies':
            case 'discover-movies':

                $this->type = 'movie';

                $method_map = array(
                    'now-playing-movies' => 'getNowPlayingMovies',
                    'upcoming-movies'    => 'getUpcomingMovies',
                    'popular-movies'     => 'getPopularMovies',
                    'top-rated-movies'   => 'getTopRatedMovies',
                    'discover-movies'    => 'getDiscoverMovies',
                );

                $method       = $method_map[ $type ];
                $this->results = $normalize_results( $tmdb->$method( $page ) );

                foreach ( $this->results as $movie ) {
                    if ( empty( $movie['id'] ) ) {
                        continue;
                    }

                    $movie_data = $this->handle_movie_data( $tmdb, $tmdb->getMovie( $movie['id'] ) );
                    if ( ! is_array( $movie_data ) ) {
                        continue;
                    }

                    $this->results_csv_data[] = $movie_data;

                    if ( count( $this->results_csv_data_key ) < count( $movie_data ) ) {
                        $this->results_csv_data_key = array_keys( $movie_data );
                    }
                }

                break;

            case 'latest-movie':

                $this->type = 'movie';
                $movie      = $tmdb->getLatestMovie();

                if ( is_array( $movie ) && ! empty( $movie['id'] ) ) {
                    $movie_data = $this->handle_movie_data( $tmdb, $tmdb->getMovie( $movie['id'] ) );
                    if ( is_array( $movie_data ) ) {
                        $this->results_csv_data[]     = $movie_data;
                        $this->results_csv_data_key  = array_keys( $movie_data );
                    }
                }
                break;

            case 'movie-by-id':

                $this->type = 'movie';

                if ( $tmdb_id ) {
                    $movie_data = $this->handle_movie_data( $tmdb, $tmdb->getMovie( $tmdb_id ) );
                    if ( is_array( $movie_data ) ) {
                        $this->results_csv_data[]    = $movie_data;
                        $this->results_csv_data_key = array_keys( $movie_data );
                    }
                }
                break;

            case 'search-movie':

                $this->type    = 'movie';
                $this->results = $normalize_results( $tmdb->searchMovie( $keyword ) );

                foreach ( $this->results as $movie ) {
                    if ( empty( $movie['id'] ) ) {
                        continue;
                    }

                    $movie_data = $this->handle_movie_data( $tmdb, $tmdb->getMovie( $movie['id'] ) );
                    if ( is_array( $movie_data ) ) {
                        $this->results_csv_data[] = $movie_data;

                        if ( count( $this->results_csv_data_key ) < count( $movie_data ) ) {
                            $this->results_csv_data_key = array_keys( $movie_data );
                        }
                    }
                }
                break;

            /* ================= TV SHOWS ================= */

            case 'search-tv-show':

                $this->type    = 'tv_show';
                $this->results = $normalize_results( $tmdb->searchTVShow( $keyword ) );

                $episode_keys = array();

                foreach ( $this->results as $tv_show ) {
                    if ( empty( $tv_show['id'] ) ) {
                        continue;
                    }

                    $tv_data = $this->handle_tv_show_data( $tmdb, $tmdb->getTVShow( $tv_show['id'] ) );
                    $append_tv_show_rows( $tv_data, $episode_keys );
                }

                $this->results_csv_data_key = array_unique(
                    array_merge( $this->results_csv_data_key, $episode_keys )
                );

                break;

            case 'tv-show-by-id':

                $this->type = 'tv_show';

                if ( $tmdb_id ) {
                    $episode_keys = array();
                    $tv_data      = $this->handle_tv_show_data( $tmdb, $tmdb->getTVShow( $tmdb_id ) );
                    $append_tv_show_rows( $tv_data, $episode_keys );

                    $this->results_csv_data_key = array_unique(
                        array_merge( $this->results_csv_data_key, $episode_keys )
                    );
                }
                break;

            case 'latest-tv-show':

                $this->type  = 'tv_show';
                $tv_show     = $tmdb->getLatestTVShow();
                $episode_keys = array();

                if ( is_array( $tv_show ) && ! empty( $tv_show['id'] ) ) {
                    $tv_data = $this->handle_tv_show_data( $tmdb, $tmdb->getTVShow( $tv_show['id'] ) );
                    $append_tv_show_rows( $tv_data, $episode_keys );

                    $this->results_csv_data_key = array_unique(
                        array_merge( $this->results_csv_data_key, $episode_keys )
                    );
                }
                break;

            case 'on-air-tv-shows':
            case 'on-air-today-tv-shows':
            case 'popular-tv-shows':
            case 'top-rated-tv-shows':
            case 'discover-tv-shows':

                $this->type = 'tv_show';

                $method_map = array(
                    'on-air-tv-shows'         => 'getOnTheAirTVShows',
                    'on-air-today-tv-shows'   => 'getAiringTodayTVShows',
                    'popular-tv-shows'        => 'getPopularTVShows',
                    'top-rated-tv-shows'      => 'getTopRatedTVShows',
                    'discover-tv-shows'       => 'getDiscoverTVShows',
                );

                $method        = $method_map[ $type ];
                $this->results = $normalize_results( $tmdb->$method( $page ) );

                $episode_keys = array();

                foreach ( $this->results as $tv_show ) {
                    if ( empty( $tv_show['id'] ) ) {
                        continue;
                    }

                    $tv_data = $this->handle_tv_show_data( $tmdb, $tmdb->getTVShow( $tv_show['id'] ) );
                    if ( ! is_array( $tv_data ) ) {
                        continue;
                    }

                    $episodes = array();
                    if ( ! empty( $tv_data['episodes'] ) && is_array( $tv_data['episodes'] ) ) {
                        $episodes = $tv_data['episodes'];
                        unset( $tv_data['episodes'] );
                    }

                    $this->results_csv_data[] = $tv_data;

                    foreach ( $episodes as $episode ) {
                        if ( is_array( $episode ) ) {
                            $this->results_csv_data[] = $episode;
                            if ( count( $episode_keys ) < count( $episode ) ) {
                                $episode_keys = array_keys( $episode );
                            }
                        }
                    }

                    if ( count( $this->results_csv_data_key ) < count( $tv_data ) ) {
                        $this->results_csv_data_key = array_keys( $tv_data );
                    }
                }

                $this->results_csv_data_key = array_unique(
                    array_merge( $this->results_csv_data_key, $episode_keys )
                );

                break;
        }

        $this->results_csv_data_count = count( $this->results_csv_data );

        if ( empty( $this->results_csv_data ) ) {
            return;
        }

        $file = $this->handle_upload();
        if ( is_wp_error( $file ) ) {
            return;
        }

        $this->file = $file;

        wp_safe_redirect( esc_url_raw( $this->get_next_step_link() ) );
        exit;
    }

    /**
     * Normalize a WordPress locale string into a TMDB-compatible language tag.
     *
     * WordPress locales can be empty (for default en_US in wp_dropdown_languages()),
     * use underscores (e.g. `de_DE`), or include variant suffixes (e.g. `de_DE_formal`,
     * `de_CH_informal`, `pt_PT_ao90`) that TMDB rejects and falls back to English for.
     *
     * @param string $locale Raw locale value from the importer form.
     * @return string TMDB-compatible language code (e.g. `en`, `de-DE`).
     */
    protected function normalize_tmdb_language( $locale ) {
        if ( ! is_string( $locale ) ) {
            return 'en';
        }

        $parts = explode( '-', str_replace( '_', '-', trim( $locale ) ) );
        if ( ! preg_match( '/^[a-z]{2,3}$/iD', $parts[0] ) ) {
            return 'en';
        }

        $language = strtolower( $parts[0] );
        // A script subtag can precede the region (e.g. zh_Hant_TW).
        $index = isset( $parts[1] ) && preg_match( '/^[a-z]{4}$/iD', $parts[1] ) ? 2 : 1;
        if ( isset( $parts[ $index ] ) && preg_match( '/^[a-z]{2}$/iD', $parts[ $index ] ) ) {
            return $language . '-' . strtoupper( $parts[ $index ] );
        }

        return $language;
    }

    /**
     * Generate movie data array for CSV.
     */
    protected function handle_movie_data( $tmdb, $data ) {

        // Always initialize
        $movie = array();

        // Safety: TMDB can return null/false
        if ( ! is_array( $data ) ) {
            return $movie;
        }

        foreach ( $data as $key => $values ) {

            /* ================= SCALAR VALUES ================= */
            if ( ! is_array( $values ) ) {

                switch ( $key ) {

                    case 'title':
                        $movie['Title'] = $values;
                        break;

                    case 'tagline':
                        $movie['Short description'] = $values;
                        break;

                    case 'overview':
                        $movie['Description'] = $values;
                        break;

                    case 'release_date':
                        $movie['Movie Release Date'] = $values;
                        break;

                    case 'runtime':
                        $movie['Movie Run Time'] = $values;
                        break;

                    case 'status':
                        $movie['movie_status'] = $values;
                        break;

                    case 'homepage':
                        $movie['Movie Choice']        = 'movie_url';
                        $movie['Movie Link']          = $values;
                        $movie['Is Affiliate URL ?']  = 1;
                        break;

                    case 'poster_path':
                    case 'backdrop_path':
                        $movie['Images'] = ! empty( $values )
                            ? $tmdb->getImageURL() . $values
                            : '';
                        break;

                    case 'id':
                        $movie['TMDB ID'] = $values;
                        break;

                    case 'imdb_id':
                        $movie['IMDB ID'] = $values;
                        break;

                    default:
                        $movie[ $key ] = $values;
                        break;
                }

                continue;
            }

            /* ================= ARRAY VALUES ================= */

            if ( $key === 'credits' && masvideos_is_post_type_enabled( 'person' ) ) {

                $offset = max(
                    1,
                    (int) apply_filters(
                        'masvideos_tmdb_import_movie_cast_crew_offset',
                        1
                    )
                );

                $limit = 15;

                /* ---------- CAST ---------- */
                if ( ! empty( $values['cast'] ) && is_array( $values['cast'] ) ) {

                    for ( $i = $offset - 1; $i < min( $limit + $offset - 1, count( $values['cast'] ) ); $i++ ) {

                        if ( empty( $values['cast'][ $i ] ) ) {
                            continue;
                        }

                        $cast_no = $i + 1;

                        $movie["Cast {$cast_no} Person IMDB ID"]   = '';
                        $movie["Cast {$cast_no} Person TMDB ID"]   = $values['cast'][ $i ]['id'] ?? '';
                        $movie["Cast {$cast_no} Person Name"]      = $values['cast'][ $i ]['name'] ?? '';
                        $movie["Cast {$cast_no} Person Images"]    =
                            ! empty( $values['cast'][ $i ]['profile_path'] )
                                ? $tmdb->getImageURL() . $values['cast'][ $i ]['profile_path']
                                : '';
                        $movie["Cast {$cast_no} Person Category"]  = 'Acting';
                        $movie["Cast {$cast_no} Person Character"] = $values['cast'][ $i ]['character'] ?? '';
                        $movie["Cast {$cast_no} Position"]         =
                            $values['cast'][ $i ]['order'] ?? $cast_no;
                    }
                }

                /* ---------- CREW ---------- */
                if ( ! empty( $values['crew'] ) && is_array( $values['crew'] ) ) {

                    for ( $i = $offset - 1; $i < min( $limit + $offset - 1, count( $values['crew'] ) ); $i++ ) {

                        if ( empty( $values['crew'][ $i ] ) ) {
                            continue;
                        }

                        $crew_no = $i + 1;

                        $movie["Crew {$crew_no} Person IMDB ID"]  = '';
                        $movie["Crew {$crew_no} Person TMDB ID"]  = $values['crew'][ $i ]['id'] ?? '';
                        $movie["Crew {$crew_no} Person Name"]     = $values['crew'][ $i ]['name'] ?? '';
                        $movie["Crew {$crew_no} Person Images"]   =
                            ! empty( $values['crew'][ $i ]['profile_path'] )
                                ? $tmdb->getImageURL() . $values['crew'][ $i ]['profile_path']
                                : '';
                        $movie["Crew {$crew_no} Person Category"] = $values['crew'][ $i ]['department'] ?? '';
                        $movie["Crew {$crew_no} Person Job"]      = $values['crew'][ $i ]['job'] ?? '';
                        $movie["Crew {$crew_no} Position"]        =
                            $values['crew'][ $i ]['order'] ?? $crew_no;
                    }
                }

            } elseif ( $key === 'genres' && is_array( $values ) ) {

                $movie['Genres'] = implode( ',', array_column( $values, 'name' ) );
            }
        }

        return apply_filters(
            'masvideos_tmdb_importer_handle_movie_data',
            $movie,
            $tmdb,
            $data
        );
    }


    /**
     * Generate movie data array for CSV.
     */
    protected function handle_episode_data( $tmdb, $data, $parent_tv_show, $parent_season ) {
        foreach ( $data as $key => $values ) {
            if( ! is_array( $values ) ) {
                switch( $key ) {
                    case 'name' :
                        $episode['Title'] = $values;
                        break;
                    case 'overview' :
                        $episode['Description'] = $values;
                        break;
                    case 'air_date' :
                        $episode['Episode Release Date'] = $values;
                        break;
                    case 'episode_number' :
                        $episode['Episode Number'] = $values;
                        break;
                    case 'still_path' :
                        $episode['Images'] = ! empty( $values ) ? $tmdb->getImageURL() . $values : $values;
                        break;
                    case 'id' :
                        $episode['TMDB ID'] = $values;
                        break;
                    case 'imdb_id' :
                        $episode['IMDB ID'] = $values;
                        break;
                    default :
                        $episode[$key] = $values;
                        break;
                }
            } elseif( $key == 'genres' ) {
                $episode['Genres'] = implode( ",", array_column( $values, 'name') );
            }
        }

        $episode['type'] = 'episode';
        $episode['Parent TV Show'] = $parent_tv_show;
        $episode['Parent Season'] = $parent_season;
        
        return apply_filters( 'masvideos_tmdb_importer_handle_episode_data', $episode, $tmdb, $data, $parent_tv_show, $parent_season );
    }

    /**
     * Generate movie data array for CSV.
     */
    protected function handle_tv_show_data( $tmdb, $data ) {

        $tv_show  = array();
        $episodes = array();

        if ( ! is_array( $data ) ) {
            return $tv_show;
        }

        foreach ( $data as $key => $values ) {

            /* ================= SCALAR VALUES ================= */
            if ( ! is_array( $values ) ) {

                switch ( $key ) {
                    case 'name':
                        $tv_show['Title'] = $values;
                        break;

                    case 'overview':
                        $tv_show['Description'] = $values;
                        break;

                    case 'status':
                        $tv_show['tv_show_status'] = $values;
                        break;

                    case 'homepage':
                        $tv_show['TV Show Choice'] = 'tv_show_url';
                        $tv_show['TV Show Link']   = $values;
                        break;

                    case 'poster_path':
                    case 'backdrop_path':
                        $tv_show['Images'] = ! empty( $values )
                            ? $tmdb->getImageURL() . $values
                            : '';
                        break;

                    case 'id':
                        $tv_show['TMDB ID'] = $values;
                        break;

                    case 'imdb_id':
                        $tv_show['IMDB ID'] = $values;
                        break;

                    case 'type':
                        $tv_show['tv_show_type'] = $values;
                        break;

                    default:
                        $tv_show[ $key ] = $values;
                        break;
                }

                continue;
            }

            /* ================= ARRAY VALUES ================= */

            if ( $key === 'credits' && masvideos_is_post_type_enabled( 'person' ) ) {

                $offset = max( 1, (int) apply_filters(
                    'masvideos_tmdb_import_tv_show_cast_crew_offset',
                    1
                ) );

                $limit = 15;

                /* ---------- CAST ---------- */
                if ( ! empty( $values['cast'] ) && is_array( $values['cast'] ) ) {

                    for ( $i = $offset - 1; $i < min( $limit + $offset - 1, count( $values['cast'] ) ); $i++ ) {

                        if ( empty( $values['cast'][ $i ] ) ) {
                            continue;
                        }

                        $cast_no = $i + 1;

                        $tv_show["Cast {$cast_no} Person IMDB ID"]     = '';
                        $tv_show["Cast {$cast_no} Person TMDB ID"]     = $values['cast'][ $i ]['id'] ?? '';
                        $tv_show["Cast {$cast_no} Person Name"]        = $values['cast'][ $i ]['name'] ?? '';
                        $tv_show["Cast {$cast_no} Person Images"]      =
                            ! empty( $values['cast'][ $i ]['profile_path'] )
                                ? $tmdb->getImageURL() . $values['cast'][ $i ]['profile_path']
                                : '';
                        $tv_show["Cast {$cast_no} Person Category"]    = 'Acting';
                        $tv_show["Cast {$cast_no} Person Character"]   = $values['cast'][ $i ]['character'] ?? '';
                        $tv_show["Cast {$cast_no} Position"]           =
                            $values['cast'][ $i ]['order'] ?? $cast_no;
                    }
                }

                /* ---------- CREW ---------- */
                if ( ! empty( $values['crew'] ) && is_array( $values['crew'] ) ) {

                    for ( $i = $offset - 1; $i < min( $limit + $offset - 1, count( $values['crew'] ) ); $i++ ) {

                        if ( empty( $values['crew'][ $i ] ) ) {
                            continue;
                        }

                        $crew_no = $i + 1;

                        $tv_show["Crew {$crew_no} Person IMDB ID"]   = '';
                        $tv_show["Crew {$crew_no} Person TMDB ID"]   = $values['crew'][ $i ]['id'] ?? '';
                        $tv_show["Crew {$crew_no} Person Name"]      = $values['crew'][ $i ]['name'] ?? '';
                        $tv_show["Crew {$crew_no} Person Images"]    =
                            ! empty( $values['crew'][ $i ]['profile_path'] )
                                ? $tmdb->getImageURL() . $values['crew'][ $i ]['profile_path']
                                : '';
                        $tv_show["Crew {$crew_no} Person Category"]  = $values['crew'][ $i ]['department'] ?? '';
                        $tv_show["Crew {$crew_no} Person Job"]       = $values['crew'][ $i ]['job'] ?? '';
                        $tv_show["Crew {$crew_no} Position"]         =
                            $values['crew'][ $i ]['order'] ?? $crew_no;
                    }
                }

            } elseif ( $key === 'genres' ) {

                if ( is_array( $values ) ) {
                    $tv_show['Genres'] = implode( ',', array_column( $values, 'name' ) );
                }

            } elseif ( $key === 'seasons' && ! empty( $data['id'] ) ) {

                $i = 1;

                foreach ( $values as $season ) {

                    if ( empty( $season['season_number'] ) ) {
                        continue;
                    }

                    $season_data = $tmdb->getSeason( $data['id'], $season['season_number'] );

                    if ( ! is_array( $season_data ) ) {
                        continue;
                    }

                    $tv_show["Season {$i} name"]        = $season_data['name'] ?? '';
                    $tv_show["Season {$i} image"]       =
                        ! empty( $season_data['poster_path'] )
                            ? $tmdb->getImageURL() . $season_data['poster_path']
                            : '';
                    $tv_show["Season {$i} description"] = $season_data['overview'] ?? '';
                    $tv_show["Season {$i} position"]    = $season_data['season_number'] ?? '';
                    $tv_show["Season {$i} number"]      = $season_data['season_number'] ?? '';
                    $tv_show["Season {$i} IMDB ID"]     = '';
                    $tv_show["Season {$i} TMDB ID"]     = $season_data['id'] ?? '';
                    $tv_show["Season {$i} year"]        = $season_data['air_date'] ?? '';

                    if ( ! empty( $season_data['episodes'] ) && is_array( $season_data['episodes'] ) ) {
                        foreach ( $season_data['episodes'] as $episode ) {
                            $episodes[] = $this->handle_episode_data(
                                $tmdb,
                                $episode,
                                $tv_show['Title'] ?? '',
                                $season_data['name'] ?? ''
                            );
                        }
                    }

                    $i++;
                }
            }
        }

        $tv_show['episodes'] = $episodes;
        $tv_show['type']     = 'tv_show';

        return apply_filters(
            'masvideos_tmdb_importer_handle_tv_show_data',
            $tv_show,
            $tmdb,
            $data
        );
    }

    /**
     * Store results in CSV file.
     */
    protected function handle_upload() {
        $upload_dir = wp_upload_dir( null, false );

        // Unique, non-guessable name so the (publicly reachable) uploads URL cannot be predicted;
        // time() replaces date('U') (identical epoch value, timezone-independent).
        $file_name = 'masvideos-tmdb-csv-output' . time() . '-' . wp_generate_password( 12, false ) . '.csv';
        $file      = trailingslashit( $upload_dir['path'] ) . $file_name;

        // Build the CSV in an in-memory stream so fputcsv()'s exact quoting is preserved, then write the
        // whole file once through WP_Filesystem rather than with direct fopen()/fwrite() to disk.
        $buffer = fopen( 'php://temp', 'r+' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- in-memory PHP stream (not a filesystem write); used only to reuse fputcsv() CSV formatting.
        fputcsv( $buffer, $this->results_csv_data_key );
        $lineKeys = array_fill_keys( $this->results_csv_data_key, '' );
        foreach ( $this->results_csv_data as $line ) {
            // Using array_merge is important to maintain the order of keys acording to the first element
            fputcsv( $buffer, array_merge( $lineKeys, $line ) );
        }
        rewind( $buffer );
        $csv = stream_get_contents( $buffer );
        fclose( $buffer ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- closing the in-memory stream above.

        $wp_filesystem = masvideos_wp_filesystem();
        if ( ! $wp_filesystem || false === $wp_filesystem->put_contents( $file, $csv, FS_CHMOD_FILE ) ) {
            die( esc_html__( 'Couldn\'t create the file to store the CSV, or the path is invalid.', 'masvideos' ) );
        }

        // Construct the object array.
        $object = array(
            'post_title'     => basename( $file ),
            'post_content'   => $upload_dir['url'] . '/' . $file_name,
            'post_mime_type' => 'text/csv',
            'guid'           => $upload_dir['url'] . '/' . $file_name,
            'context'        => 'import',
            'post_status'    => 'private',
        );

        // Save the data.
        $id = wp_insert_attachment( $object, $file );

        /*
         * Schedule a cleanup for one day from now in case of failed
         * import or missing wp_import_cleanup() call.
         */
        wp_schedule_single_event( time() + DAY_IN_SECONDS, 'importer_scheduled_cleanup', array( $id ) );

        return $file;
    }

    /**
     * Add error message.
     *
     * @param string $message Error message.
     */
    protected function add_error( $message ) {
        $this->errors[] = $message;
    }

    /**
     * Output error messages.
     */
    protected function output_errors() {
        if ( empty( $this->errors ) ) {
            return;
        }

        foreach ( $this->errors as $error ) {
            echo '<div class="notice notice-error"><p>' . esc_html( $error ) . '</p></div>';
        }
    }

    /**
     * Validate that the CSV file exists inside the WordPress uploads directory.
     *
     * @param string $file File path.
     * @return string|WP_Error Validated real file path or WP_Error.
     */
    public function validate_import_file( $file ) {
        if ( empty( $file ) || ! is_string( $file ) || false !== stripos( $file, '://' ) ) {
            return new WP_Error( 'masvideos_tmdb_invalid_file', __( 'Invalid import file path.', 'masvideos' ) );
        }

        if ( ! is_file( $file ) || ! is_readable( $file ) ) {
            return new WP_Error( 'masvideos_tmdb_missing_file', __( 'The TMDB import file could not be found.', 'masvideos' ) );
        }

        $filetype = wp_check_filetype(
            $file,
            array(
                'csv' => 'text/csv',
                'txt' => 'text/plain',
            )
        );

        if ( empty( $filetype['type'] ) ) {
            return new WP_Error( 'masvideos_tmdb_invalid_filetype', __( 'Invalid file type. Only CSV files are supported.', 'masvideos' ) );
        }

        $upload_dir  = wp_upload_dir( null, false );
        $real_base   = ! empty( $upload_dir['basedir'] ) ? realpath( $upload_dir['basedir'] ) : false;
        $real_file   = realpath( $file );

        if ( ! $real_base || ! $real_file || 0 !== strpos( $real_file, trailingslashit( $real_base ) ) ) {
            return new WP_Error( 'masvideos_tmdb_outside_uploads', __( 'Import file must reside inside the uploads directory.', 'masvideos' ) );
        }

        return $real_file;
    }

    /**
     * Read CSV rows and build preview items for the interactive preview screen.
     *
     * @param string $file Validated CSV file path.
     * @return array|WP_Error Array with 'headers', 'rows', and 'preview_items', or WP_Error.
     */
    public function read_csv_preview_items( $file ) {
        $handle = fopen( $file, 'r' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- reading local CSV file.
        if ( false === $handle ) {
            return new WP_Error( 'masvideos_tmdb_read_error', __( 'Unable to open the TMDB CSV file for reading.', 'masvideos' ) );
        }

        $headers = fgetcsv( $handle );
        if ( ! is_array( $headers ) || empty( $headers ) ) {
            fclose( $handle ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
            return new WP_Error( 'masvideos_tmdb_empty_csv', __( 'The TMDB CSV file is empty.', 'masvideos' ) );
        }

        $rows          = array();
        $episode_count = array();
        $header_count  = count( $headers );

        while ( false !== ( $raw_row = fgetcsv( $handle ) ) ) {
            if ( ! is_array( $raw_row ) || ( 1 === count( $raw_row ) && null === $raw_row[0] ) ) {
                continue;
            }

            if ( count( $raw_row ) < $header_count ) {
                $raw_row = array_pad( $raw_row, $header_count, '' );
            } elseif ( count( $raw_row ) > $header_count ) {
                $raw_row = array_slice( $raw_row, 0, $header_count );
            }

            $row    = array_combine( $headers, $raw_row );
            $rows[] = $row;

            if ( isset( $row['type'] ) && 'episode' === $row['type'] && ! empty( $row['Parent TV Show'] ) ) {
                $parent_title = $row['Parent TV Show'];
                if ( ! isset( $episode_count[ $parent_title ] ) ) {
                    $episode_count[ $parent_title ] = 0;
                }
                $episode_count[ $parent_title ]++;
            }
        }

        fclose( $handle ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose

        $preview_items = array();
        foreach ( $rows as $index => $row ) {
            if ( 'tv_show' === $this->type && isset( $row['type'] ) && 'episode' === $row['type'] ) {
                continue;
            }

            $tmdb_id     = isset( $row['TMDB ID'] ) ? trim( (string) $row['TMDB ID'] ) : '';
            $existing_id = 0;

            if ( '' !== $tmdb_id ) {
                if ( 'movie' === $this->type && function_exists( 'masvideos_get_movie_id_by_tmdb_id' ) ) {
                    $existing_id = absint( masvideos_get_movie_id_by_tmdb_id( $tmdb_id ) );
                } elseif ( 'tv_show' === $this->type && function_exists( 'masvideos_get_tv_show_id_by_tmdb_id' ) ) {
                    $existing_id = absint( masvideos_get_tv_show_id_by_tmdb_id( $tmdb_id ) );
                }
            }

            $title = isset( $row['Title'] ) ? $row['Title'] : '';

            $preview_items[] = array(
                'row_index'     => $index,
                'title'         => $title,
                'tagline'       => isset( $row['Short description'] ) ? $row['Short description'] : '',
                'description'   => isset( $row['Description'] ) ? $row['Description'] : '',
                'release_date'  => isset( $row['Movie Release Date'] ) ? $row['Movie Release Date'] : '',
                'runtime'       => isset( $row['Movie Run Time'] ) ? $row['Movie Run Time'] : '',
                'genres'        => isset( $row['Genres'] ) ? $row['Genres'] : '',
                'image'         => isset( $row['Images'] ) ? $row['Images'] : '',
                'tmdb_id'       => $tmdb_id,
                'imdb_id'       => isset( $row['IMDB ID'] ) ? $row['IMDB ID'] : '',
                'episode_count' => ( 'tv_show' === $this->type && isset( $episode_count[ $title ] ) ) ? $episode_count[ $title ] : 0,
                'existing_id'   => $existing_id,
                'edit_link'     => $existing_id ? get_edit_post_link( $existing_id, 'raw' ) : '',
            );
        }

        return array(
            'headers'       => $headers,
            'rows'          => $rows,
            'preview_items' => $preview_items,
        );
    }

    /**
     * Filter CSV rows to selected items and apply any inline edits.
     *
     * @param array  $headers          CSV column headers.
     * @param array  $rows             Parsed CSV rows.
     * @param array  $selected_indices Selected row indices.
     * @param array  $edited_items     Edited field values keyed by row index.
     * @param string $type             Importer type ('movie' or 'tv_show').
     * @return array Filtered and updated CSV rows.
     */
    public function build_filtered_csv_rows( array $headers, array $rows, array $selected_indices, array $edited_items, $type = 'movie' ) {
        $selected_map           = array_flip( array_map( 'absint', $selected_indices ) );
        $editable_columns       = array(
            'Title',
            'Short description',
            'Description',
            'Movie Release Date',
            'Movie Run Time',
            'Genres',
            'Images',
        );
        $selected_tv_show_map   = array();
        $filtered_rows          = array();

        foreach ( $rows as $index => $row ) {
            $is_episode = ( 'tv_show' === $type && isset( $row['type'] ) && 'episode' === $row['type'] );
            if ( $is_episode ) {
                continue;
            }

            if ( ! isset( $selected_map[ $index ] ) ) {
                continue;
            }

            $original_title = isset( $row['Title'] ) ? $row['Title'] : '';

            if ( isset( $edited_items[ $index ] ) && is_array( $edited_items[ $index ] ) ) {
                foreach ( $editable_columns as $column ) {
                    if ( array_key_exists( $column, $edited_items[ $index ] ) && in_array( $column, $headers, true ) ) {
                        $row[ $column ] = $edited_items[ $index ][ $column ];
                    }
                }
            }

            if ( 'tv_show' === $type && '' !== $original_title ) {
                $selected_tv_show_map[ $original_title ] = isset( $row['Title'] ) ? $row['Title'] : $original_title;
            }

            $filtered_rows[] = $row;
        }

        if ( 'tv_show' === $type && ! empty( $selected_tv_show_map ) ) {
            foreach ( $rows as $row ) {
                if ( ! isset( $row['type'] ) || 'episode' !== $row['type'] ) {
                    continue;
                }

                $parent_title = isset( $row['Parent TV Show'] ) ? $row['Parent TV Show'] : '';
                if ( isset( $selected_tv_show_map[ $parent_title ] ) ) {
                    $row['Parent TV Show'] = $selected_tv_show_map[ $parent_title ];
                    $filtered_rows[]       = $row;
                }
            }
        }

        return $filtered_rows;
    }

    /**
     * Write CSV rows to disk via WP_Filesystem.
     *
     * @param string $file    Target CSV file path.
     * @param array  $headers CSV column headers.
     * @param array  $rows    CSV data rows.
     * @return true|WP_Error
     */
    protected function write_csv_file( $file, array $headers, array $rows ) {
        $buffer = fopen( 'php://temp', 'r+' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- in-memory stream for fputcsv formatting.
        fputcsv( $buffer, $headers );

        $line_keys = array_fill_keys( $headers, '' );
        foreach ( $rows as $row ) {
            fputcsv( $buffer, array_merge( $line_keys, $row ) );
        }

        rewind( $buffer );
        $csv = stream_get_contents( $buffer );
        fclose( $buffer ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose

        $wp_filesystem = masvideos_wp_filesystem();
        if ( ! $wp_filesystem || false === $wp_filesystem->put_contents( $file, $csv, FS_CHMOD_FILE ) ) {
            return new WP_Error( 'masvideos_tmdb_write_error', __( 'Could not update the TMDB CSV file for import.', 'masvideos' ) );
        }

        return true;
    }

    /**
     * Handle the interactive preview & selection form submission.
     */
    public function import_form_handler() {
        check_admin_referer( 'masvideos-tmdb-import-data' );

        if ( ! in_array( $this->type, array( 'movie', 'tv_show' ), true ) || ! masvideos_is_post_type_enabled( $this->type ) || ! current_user_can( 'import' ) ) {
            $this->add_error( __( 'You do not have permission to import this content.', 'masvideos' ) );
            return;
        }

        $validated_file = $this->validate_import_file( $this->file );
        if ( is_wp_error( $validated_file ) ) {
            $this->add_error( $validated_file->get_error_message() );
            return;
        }

        $selected_indices = isset( $_POST['selected_items'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['selected_items'] ) ) : array();
        if ( empty( $selected_indices ) ) {
            $this->add_error( __( 'Please select at least one item to import.', 'masvideos' ) );
            return;
        }

        $parsed = $this->read_csv_preview_items( $validated_file );
        if ( is_wp_error( $parsed ) ) {
            $this->add_error( $parsed->get_error_message() );
            return;
        }

        $raw_items    = isset( $_POST['items'] ) && is_array( $_POST['items'] ) ? wp_unslash( $_POST['items'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
        $edited_items = array();

        foreach ( $raw_items as $row_index => $fields ) {
            if ( ! is_array( $fields ) ) {
                continue;
            }
            $idx                  = absint( $row_index );
            $edited_items[ $idx ] = array();

            if ( isset( $fields['Title'] ) ) {
                $edited_items[ $idx ]['Title'] = sanitize_text_field( $fields['Title'] );
            }
            if ( isset( $fields['Short description'] ) ) {
                $edited_items[ $idx ]['Short description'] = sanitize_text_field( $fields['Short description'] );
            }
            if ( isset( $fields['Description'] ) ) {
                $edited_items[ $idx ]['Description'] = wp_kses_post( $fields['Description'] );
            }
            if ( isset( $fields['Movie Release Date'] ) ) {
                $edited_items[ $idx ]['Movie Release Date'] = sanitize_text_field( $fields['Movie Release Date'] );
            }
            if ( isset( $fields['Movie Run Time'] ) ) {
                $edited_items[ $idx ]['Movie Run Time'] = sanitize_text_field( $fields['Movie Run Time'] );
            }
            if ( isset( $fields['Genres'] ) ) {
                $edited_items[ $idx ]['Genres'] = sanitize_text_field( $fields['Genres'] );
            }
            if ( isset( $fields['Images'] ) ) {
                $edited_items[ $idx ]['Images'] = esc_url_raw( $fields['Images'] );
            }
        }

        $filtered_rows = $this->build_filtered_csv_rows(
            $parsed['headers'],
            $parsed['rows'],
            $selected_indices,
            $edited_items,
            $this->type
        );

        if ( empty( $filtered_rows ) ) {
            $this->add_error( __( 'No matching items were found to import.', 'masvideos' ) );
            return;
        }

        $written = $this->write_csv_file( $validated_file, $parsed['headers'], $filtered_rows );
        if ( is_wp_error( $written ) ) {
            $this->add_error( $written->get_error_message() );
            return;
        }

        $update_existing = ! empty( $_POST['update_existing'] ) ? 1 : 0;

        $params = array(
            'step'            => 'mapping',
            'file'            => str_replace( DIRECTORY_SEPARATOR, '/', $validated_file ),
            'delimiter'       => ',',
            'update_existing' => $update_existing,
            'map_preferences' => 0,
            '_wpnonce'        => wp_create_nonce( 'masvideos-csv-importer' ), // wp_nonce_url() escapes & to &amp; breaking redirects.
        );

        $redirect_url = add_query_arg(
            $params,
            admin_url( 'edit.php?post_type=' . $this->type . '&page=' . $this->type . '_importer' )
        );

        wp_safe_redirect( esc_url_raw( $redirect_url ) );
        exit;
    }

    /**
     * Import the results.
     */
    protected function import_form() {
        if ( ! in_array( $this->type, array( 'movie', 'tv_show' ), true ) || ! masvideos_is_post_type_enabled( $this->type ) ) {
            return;
        }

        $preview_items = array();
        $validated_file = $this->validate_import_file( $this->file );

        if ( is_wp_error( $validated_file ) ) {
            $this->add_error( $validated_file->get_error_message() );
            $this->output_errors();
        } else {
            $parsed = $this->read_csv_preview_items( $validated_file );
            if ( is_wp_error( $parsed ) ) {
                $this->add_error( $parsed->get_error_message() );
                $this->output_errors();
            } else {
                $preview_items = $parsed['preview_items'];
            }
        }

        $fetch_url = admin_url( 'admin.php?page=tmdb_importer' );
        wp_enqueue_script( 'masvideos-tmdb-import' );

        include dirname( __FILE__ ) . '/views/html-tmdb-import-form.php';
    }
}
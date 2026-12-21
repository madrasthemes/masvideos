<?php
/**
 * Init MasVideos YouTube Data API v3 integration.
 *
 * @package MasVideos/Integrations
 */

defined( 'ABSPATH' ) || exit;

/**
 * MasVideos_YouTube Class.
 */
class MasVideos_YouTube {

    /**
     * YouTube Data API v3 base URL.
     *
     * @var string
     */
    private $api_url = 'https://www.googleapis.com/youtube/v3/';

    /**
     * YouTube Data API key.
     *
     * @var string
     */
    private $api_key = '';

    /**
     * Last error message from an API request.
     *
     * @var string
     */
    private $last_error = '';

    /**
     * Constructor.
     *
     * @param array|string $config Configuration array with 'apikey', or raw API key string.
     */
    public function __construct( $config = array() ) {
        if ( is_string( $config ) ) {
            $this->api_key = trim( $config );
        } elseif ( is_array( $config ) && ! empty( $config['apikey'] ) ) {
            $this->api_key = trim( (string) $config['apikey'] );
        }
    }

    /**
     * Set the API key.
     *
     * @param string $api_key YouTube Data API v3 key.
     */
    public function set_api_key( $api_key ) {
        $this->api_key = trim( (string) $api_key );
    }

    /**
     * Get the last error message.
     *
     * @return string
     */
    public function get_last_error() {
        return $this->last_error;
    }

    /**
     * Perform a GET request against the YouTube Data API v3.
     *
     * @param string $endpoint API endpoint name (e.g. 'videos', 'search', 'playlistItems').
     * @param array  $params   Query parameters.
     * @return array Decoded JSON response array, or empty array on failure.
     */
    protected function request( $endpoint, $params = array() ) {
        $this->last_error = '';

        if ( '' === $this->api_key ) {
            $this->last_error = __( 'YouTube API key is missing.', 'masvideos' );
            return array();
        }

        // Pin endpoint to a safe identifier so host/path injection is impossible.
        $endpoint = preg_replace( '/[^a-zA-Z0-9_-]/', '', (string) $endpoint );
        if ( '' === $endpoint ) {
            $this->last_error = __( 'Invalid YouTube API endpoint.', 'masvideos' );
            return array();
        }

        $query_args = array_merge(
            array_filter(
                (array) $params,
                static function ( $value ) {
                    return '' !== $value && null !== $value;
                }
            ),
            array( 'key' => $this->api_key )
        );

        $url = add_query_arg( $query_args, $this->api_url . $endpoint );

        $response = wp_safe_remote_get(
            $url,
            array(
                'timeout'            => 15,
                'sslverify'          => true,
                'reject_unsafe_urls' => true,
            )
        );

        if ( is_wp_error( $response ) ) {
            $this->last_error = $this->redact_api_key( $response->get_error_message() );
            return array();
        }

        $code = wp_remote_retrieve_response_code( $response );
        $body = wp_remote_retrieve_body( $response );
        $data = json_decode( $body, true );

        if ( 200 !== (int) $code ) {
            if ( is_array( $data ) && ! empty( $data['error']['message'] ) ) {
                $this->last_error = $this->redact_api_key( wp_strip_all_tags( (string) $data['error']['message'] ) );
            } else {
                /* translators: %d: HTTP status code */
                $this->last_error = sprintf( __( 'YouTube API returned HTTP %d.', 'masvideos' ), (int) $code );
            }
            return array();
        }

        return is_array( $data ) ? $data : array();
    }

    /**
     * Strip the API key from any error string before storing or displaying it.
     *
     * @param string $message Raw error message.
     * @return string
     */
    private function redact_api_key( $message ) {
        $message = (string) $message;
        if ( '' !== $this->api_key ) {
            $message = str_replace( $this->api_key, '[REDACTED]', $message );
        }
        return $message;
    }

    /**
     * Fetch a single video by ID or URL.
     *
     * @param string $video_id_or_url YouTube video ID or URL.
     * @return array Video item array, or empty array if not found.
     */
    public function get_video( $video_id_or_url ) {
        $video_id = self::extract_video_id( $video_id_or_url );
        if ( '' === $video_id ) {
            $this->last_error = __( 'Invalid YouTube video ID or URL.', 'masvideos' );
            return array();
        }

        $items = $this->get_videos( array( $video_id ) );
        return ! empty( $items[0] ) ? $items[0] : array();
    }

    /**
     * Fetch full video details for one or more YouTube video IDs.
     *
     * @param array|string $video_ids Array or comma-separated list of video IDs.
     * @return array List of YouTube video resource arrays.
     */
    public function get_videos( $video_ids ) {
        if ( is_string( $video_ids ) ) {
            $video_ids = array_filter( array_map( 'trim', explode( ',', $video_ids ) ) );
        }

        if ( ! is_array( $video_ids ) || empty( $video_ids ) ) {
            return array();
        }

        $clean_ids = array();
        foreach ( $video_ids as $id ) {
            $extracted = self::extract_video_id( $id );
            if ( '' !== $extracted ) {
                $clean_ids[] = $extracted;
            }
        }
        $clean_ids = array_values( array_unique( $clean_ids ) );

        if ( empty( $clean_ids ) ) {
            return array();
        }

        $items = array();
        foreach ( array_chunk( $clean_ids, 50 ) as $chunk ) {
            $data = $this->request(
                'videos',
                array(
                    'part' => 'snippet,contentDetails,statistics,status',
                    'id'   => implode( ',', $chunk ),
                )
            );

            if ( ! empty( $data['items'] ) && is_array( $data['items'] ) ) {
                $items = array_merge( $items, $data['items'] );
            }
        }

        return $items;
    }

    /**
     * Search YouTube videos by keyword.
     *
     * @param string $keyword Search query.
     * @param array  $args    Optional args: maxResults, pageToken, regionCode, relevanceLanguage, order.
     * @return array{items: array, nextPageToken: string, prevPageToken: string}
     */
    public function search_videos( $keyword, $args = array() ) {
        $keyword = trim( (string) $keyword );
        if ( '' === $keyword ) {
            $this->last_error = __( 'Search keyword is required.', 'masvideos' );
            return array(
                'items'         => array(),
                'nextPageToken' => '',
                'prevPageToken' => '',
            );
        }

        $params = array(
            'part'       => 'snippet',
            'type'       => 'video',
            'q'          => $keyword,
            'maxResults' => $this->clamp_max_results( isset( $args['maxResults'] ) ? $args['maxResults'] : 20 ),
        );

        if ( ! empty( $args['pageToken'] ) ) {
            $params['pageToken'] = sanitize_text_field( $args['pageToken'] );
        }
        if ( ! empty( $args['regionCode'] ) && preg_match( '/^[A-Za-z]{2}$/', $args['regionCode'] ) ) {
            $params['regionCode'] = strtoupper( $args['regionCode'] );
        }
        if ( ! empty( $args['relevanceLanguage'] ) && preg_match( '/^[a-z]{2,3}$/i', $args['relevanceLanguage'] ) ) {
            $params['relevanceLanguage'] = strtolower( $args['relevanceLanguage'] );
        }
        if ( ! empty( $args['order'] ) && in_array( $args['order'], array( 'date', 'rating', 'relevance', 'title', 'viewCount' ), true ) ) {
            $params['order'] = $args['order'];
        }

        $data = $this->request( 'search', $params );
        if ( empty( $data['items'] ) || ! is_array( $data['items'] ) ) {
            return array(
                'items'         => array(),
                'nextPageToken' => isset( $data['nextPageToken'] ) ? (string) $data['nextPageToken'] : '',
                'prevPageToken' => isset( $data['prevPageToken'] ) ? (string) $data['prevPageToken'] : '',
            );
        }

        $video_ids = array();
        foreach ( $data['items'] as $item ) {
            if ( ! empty( $item['id']['videoId'] ) ) {
                $video_ids[] = $item['id']['videoId'];
            }
        }

        return array(
            'items'         => $this->get_videos( $video_ids ),
            'nextPageToken' => isset( $data['nextPageToken'] ) ? (string) $data['nextPageToken'] : '',
            'prevPageToken' => isset( $data['prevPageToken'] ) ? (string) $data['prevPageToken'] : '',
        );
    }

    /**
     * Fetch uploaded videos for a YouTube channel (by channel ID, @handle, or URL).
     *
     * @param string $channel_input Channel ID, @handle, or channel URL.
     * @param array  $args          Optional args: maxResults, pageToken.
     * @return array{items: array, nextPageToken: string, prevPageToken: string}
     */
    public function get_channel_videos( $channel_input, $args = array() ) {
        $identifier = self::extract_channel_identifier( $channel_input );
        if ( empty( $identifier['value'] ) ) {
            $this->last_error = __( 'Invalid YouTube channel ID, handle, or URL.', 'masvideos' );
            return array(
                'items'         => array(),
                'nextPageToken' => '',
                'prevPageToken' => '',
            );
        }

        $channel_params = array(
            'part' => 'contentDetails',
        );
        if ( 'handle' === $identifier['type'] ) {
            $channel_params['forHandle'] = $identifier['value'];
        } elseif ( 'username' === $identifier['type'] ) {
            $channel_params['forUsername'] = $identifier['value'];
        } else {
            $channel_params['id'] = $identifier['value'];
        }

        $channel_data = $this->request( 'channels', $channel_params );
        $uploads_id   = '';
        if ( ! empty( $channel_data['items'][0]['contentDetails']['relatedPlaylists']['uploads'] ) ) {
            $uploads_id = $channel_data['items'][0]['contentDetails']['relatedPlaylists']['uploads'];
        }

        if ( '' === $uploads_id ) {
            if ( '' === $this->last_error ) {
                $this->last_error = __( 'Could not find uploads playlist for the specified YouTube channel.', 'masvideos' );
            }
            return array(
                'items'         => array(),
                'nextPageToken' => '',
                'prevPageToken' => '',
            );
        }

        return $this->get_playlist_videos( $uploads_id, $args );
    }

    /**
     * Fetch videos from a YouTube playlist (by playlist ID or URL).
     *
     * @param string $playlist_input Playlist ID or URL.
     * @param array  $args           Optional args: maxResults, pageToken.
     * @return array{items: array, nextPageToken: string, prevPageToken: string}
     */
    public function get_playlist_videos( $playlist_input, $args = array() ) {
        $playlist_id = self::extract_playlist_id( $playlist_input );
        if ( '' === $playlist_id ) {
            $this->last_error = __( 'Invalid YouTube playlist ID or URL.', 'masvideos' );
            return array(
                'items'         => array(),
                'nextPageToken' => '',
                'prevPageToken' => '',
            );
        }

        $params = array(
            'part'       => 'snippet,contentDetails',
            'playlistId' => $playlist_id,
            'maxResults' => $this->clamp_max_results( isset( $args['maxResults'] ) ? $args['maxResults'] : 20 ),
        );

        if ( ! empty( $args['pageToken'] ) ) {
            $params['pageToken'] = sanitize_text_field( $args['pageToken'] );
        }

        $data = $this->request( 'playlistItems', $params );
        if ( empty( $data['items'] ) || ! is_array( $data['items'] ) ) {
            return array(
                'items'         => array(),
                'nextPageToken' => isset( $data['nextPageToken'] ) ? (string) $data['nextPageToken'] : '',
                'prevPageToken' => isset( $data['prevPageToken'] ) ? (string) $data['prevPageToken'] : '',
            );
        }

        $video_ids = array();
        foreach ( $data['items'] as $item ) {
            if ( ! empty( $item['contentDetails']['videoId'] ) ) {
                $video_ids[] = $item['contentDetails']['videoId'];
            } elseif ( ! empty( $item['snippet']['resourceId']['videoId'] ) ) {
                $video_ids[] = $item['snippet']['resourceId']['videoId'];
            }
        }

        return array(
            'items'         => $this->get_videos( $video_ids ),
            'nextPageToken' => isset( $data['nextPageToken'] ) ? (string) $data['nextPageToken'] : '',
            'prevPageToken' => isset( $data['prevPageToken'] ) ? (string) $data['prevPageToken'] : '',
        );
    }

    /**
     * Fetch most popular YouTube videos.
     *
     * @param array $args Optional args: maxResults, pageToken, regionCode, videoCategoryId.
     * @return array{items: array, nextPageToken: string, prevPageToken: string}
     */
    public function get_popular_videos( $args = array() ) {
        $params = array(
            'part'       => 'snippet,contentDetails,statistics,status',
            'chart'      => 'mostPopular',
            'maxResults' => $this->clamp_max_results( isset( $args['maxResults'] ) ? $args['maxResults'] : 20 ),
            'regionCode' => 'US',
        );

        if ( ! empty( $args['regionCode'] ) && preg_match( '/^[A-Za-z]{2}$/', $args['regionCode'] ) ) {
            $params['regionCode'] = strtoupper( $args['regionCode'] );
        }
        if ( ! empty( $args['videoCategoryId'] ) ) {
            $params['videoCategoryId'] = absint( $args['videoCategoryId'] );
        }
        if ( ! empty( $args['pageToken'] ) ) {
            $params['pageToken'] = sanitize_text_field( $args['pageToken'] );
        }

        $data = $this->request( 'videos', $params );

        return array(
            'items'         => ! empty( $data['items'] ) && is_array( $data['items'] ) ? $data['items'] : array(),
            'nextPageToken' => isset( $data['nextPageToken'] ) ? (string) $data['nextPageToken'] : '',
            'prevPageToken' => isset( $data['prevPageToken'] ) ? (string) $data['prevPageToken'] : '',
        );
    }

    /**
     * Fetch YouTube video categories for a region as id => title map.
     *
     * @param string $region_code Two-letter ISO 3166-1 alpha-2 region code.
     * @return array<string, string>
     */
    public function get_video_categories( $region_code = 'US' ) {
        $region_code = preg_match( '/^[A-Za-z]{2}$/', (string) $region_code ) ? strtoupper( $region_code ) : 'US';

        $data = $this->request(
            'videoCategories',
            array(
                'part'       => 'snippet',
                'regionCode' => $region_code,
            )
        );

        $categories = array();
        if ( ! empty( $data['items'] ) && is_array( $data['items'] ) ) {
            foreach ( $data['items'] as $item ) {
                if ( ! empty( $item['id'] ) && ! empty( $item['snippet']['title'] ) ) {
                    $categories[ (string) $item['id'] ] = (string) $item['snippet']['title'];
                }
            }
        }

        return $categories;
    }

    /**
     * Clamp maxResults to YouTube API allowed range (1..50).
     *
     * @param int $max_results Requested count.
     * @return int
     */
    private function clamp_max_results( $max_results ) {
        $max_results = absint( $max_results );
        if ( $max_results < 1 ) {
            return 20;
        }
        return min( $max_results, 50 );
    }

    /**
     * Extract a YouTube video ID from a raw ID or YouTube URL.
     *
     * @param string $input Raw video ID or URL.
     * @return string Video ID or empty string if invalid.
     */
    public static function extract_video_id( $input ) {
        $input = trim( (string) $input );
        if ( '' === $input ) {
            return '';
        }

        // Standard 11-character (or general safe) YouTube video ID.
        if ( preg_match( '/^[a-zA-Z0-9_-]{11}$/', $input ) ) {
            return $input;
        }

        $parsed = wp_parse_url( $input );
        if ( ! is_array( $parsed ) || empty( $parsed['host'] ) ) {
            return '';
        }

        $host = strtolower( $parsed['host'] );
        $path = isset( $parsed['path'] ) ? trim( $parsed['path'], '/' ) : '';

        if ( in_array( $host, array( 'youtu.be', 'www.youtu.be' ), true ) ) {
            $segments = explode( '/', $path );
            return isset( $segments[0] ) && preg_match( '/^[a-zA-Z0-9_-]{11}$/', $segments[0] ) ? $segments[0] : '';
        }

        $youtube_hosts = array( 'youtube.com', 'www.youtube.com', 'm.youtube.com', 'music.youtube.com', 'www.youtube-nocookie.com', 'youtube-nocookie.com' );
        if ( in_array( $host, $youtube_hosts, true ) ) {
            if ( ! empty( $parsed['query'] ) ) {
                parse_str( $parsed['query'], $query );
                if ( ! empty( $query['v'] ) && preg_match( '/^[a-zA-Z0-9_-]{11}$/', $query['v'] ) ) {
                    return $query['v'];
                }
            }

            if ( preg_match( '#^(?:embed|shorts|v|live)/([a-zA-Z0-9_-]{11})(?:$|[/?])#', $path, $matches ) ) {
                return $matches[1];
            }
        }

        return '';
    }

    /**
     * Extract a YouTube playlist ID from a raw ID or URL.
     *
     * @param string $input Raw playlist ID or URL.
     * @return string Playlist ID or empty string if invalid.
     */
    public static function extract_playlist_id( $input ) {
        $input = trim( (string) $input );
        if ( '' === $input ) {
            return '';
        }

        if ( preg_match( '/^[a-zA-Z0-9_-]{10,64}$/', $input ) ) {
            return $input;
        }

        $parsed = wp_parse_url( $input );
        if ( is_array( $parsed ) && ! empty( $parsed['query'] ) ) {
            parse_str( $parsed['query'], $query );
            if ( ! empty( $query['list'] ) && preg_match( '/^[a-zA-Z0-9_-]{10,64}$/', $query['list'] ) ) {
                return $query['list'];
            }
        }

        return '';
    }

    /**
     * Extract a YouTube channel identifier (ID, @handle, or legacy username) from input or URL.
     *
     * @param string $input Raw channel ID, @handle, or URL.
     * @return array{type: string, value: string}
     */
    public static function extract_channel_identifier( $input ) {
        $input = trim( (string) $input );
        if ( '' === $input ) {
            return array(
                'type'  => '',
                'value' => '',
            );
        }

        // Handle like @GoogleDevelopers.
        if ( 0 === strpos( $input, '@' ) && preg_match( '/^@[a-zA-Z0-9_.-]{3,30}$/', $input ) ) {
            return array(
                'type'  => 'handle',
                'value' => $input,
            );
        }

        // Channel ID like UC_x5XG1OV2P6uZZ5FSM9Ttw.
        if ( preg_match( '/^UC[a-zA-Z0-9_-]{22}$/', $input ) ) {
            return array(
                'type'  => 'id',
                'value' => $input,
            );
        }

        $parsed = wp_parse_url( $input );
        if ( is_array( $parsed ) && ! empty( $parsed['host'] ) ) {
            $host = strtolower( $parsed['host'] );
            $path = isset( $parsed['path'] ) ? trim( $parsed['path'], '/' ) : '';
            if ( in_array( $host, array( 'youtube.com', 'www.youtube.com', 'm.youtube.com' ), true ) ) {
                if ( preg_match( '#^channel/(UC[a-zA-Z0-9_-]{22})(?:$|[/?])#', $path, $matches ) ) {
                    return array(
                        'type'  => 'id',
                        'value' => $matches[1],
                    );
                }
                if ( preg_match( '#^(@[a-zA-Z0-9_.-]{3,30})(?:$|[/?])#', $path, $matches ) ) {
                    return array(
                        'type'  => 'handle',
                        'value' => $matches[1],
                    );
                }
                if ( preg_match( '#^user/([a-zA-Z0-9_.-]+)(?:$|[/?])#', $path, $matches ) ) {
                    return array(
                        'type'  => 'username',
                        'value' => $matches[1],
                    );
                }
            }
        }

        return array(
            'type'  => '',
            'value' => '',
        );
    }
}

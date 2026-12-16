<?php
/**
 * Admin View: Fetch OMDb data (IMDb Importer)
 *
 * @package MasVideos/Admin
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$api_key = get_option( 'masvideos_omdb_api', '' );
?>
<form class="masvideos-imdb-form-content masvideos-imdb-fetch-data" enctype="multipart/form-data" method="post">
	<header>
		<h2><?php esc_html_e( 'Fetch OMDb API', 'masvideos' ); ?></h2>
		<p><?php esc_html_e( 'This tool allows you to fetch IMDb movie and TV show data from the OMDb API.', 'masvideos' ); ?></p>
	</header>

	<?php if ( empty( $api_key ) ) : ?>
		<div class="notice notice-warning inline">
			<p>
				<?php
				printf(
					/* translators: %s: Customizer URL */
					wp_kses_post( __( 'OMDb API Key is not configured. Please add your OMDb API Key in <a href="%s">Customize &rsaquo; MAS Videos &rsaquo; General</a>.', 'masvideos' ) ),
					esc_url( admin_url( 'customize.php?autofocus[section]=masvideos_general' ) )
				);
				?>
			</p>
		</div>
	<?php endif; ?>

	<?php if ( ! empty( $this->errors ) ) : ?>
		<div class="notice notice-error inline">
			<?php foreach ( $this->errors as $error ) : ?>
				<p><?php echo esc_html( $error ); ?></p>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>

	<section>
		<div class="options_group">
			<p class="form-field masvideos-imdb-type_field">
				<label for="masvideos-imdb-type"><?php esc_html_e( 'Type:', 'masvideos' ); ?></label>
				<?php if ( ! empty( $type_options ) ) : ?>
					<select id="masvideos-imdb-type" name="masvideos-imdb-type" class="show_hide_select">
						<?php foreach ( $type_options as $key => $value ) : ?>
							<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $selected_type, $key ); ?>>
								<?php echo esc_html( $value ); ?>
							</option>
						<?php endforeach; ?>
					</select>
				<?php endif; ?>
			</p>
			<p class="form-field masvideos-imdb-search-keyword_field show_if_search-movie show_if_search-tv-show show_if_movie-by-title show_if_tv-show-by-title hide">
				<label for="masvideos-imdb-search-keyword"><?php esc_html_e( 'Title / Keyword:', 'masvideos' ); ?></label>
				<input type="text" class="short" name="masvideos-imdb-search-keyword" id="masvideos-imdb-search-keyword" value="<?php echo esc_attr( $keyword ); ?>" placeholder="" style="width: auto;">
			</p>
			<p class="form-field masvideos-imdb-id_field show_if_movie-by-id show_if_tv-show-by-id hide" style="display: none;">
				<label for="masvideos-imdb-id"><?php esc_html_e( 'IMDb ID:', 'masvideos' ); ?></label>
				<input type="text" class="short" name="masvideos-imdb-id" id="masvideos-imdb-id" value="<?php echo esc_attr( $imdb_id ); ?>" placeholder="tt1285016" style="width: auto;">
			</p>
			<p class="form-field masvideos-imdb-year_field show_if_search-movie show_if_search-tv-show show_if_movie-by-title show_if_tv-show-by-title hide">
				<label for="masvideos-imdb-year"><?php esc_html_e( 'Year (optional):', 'masvideos' ); ?></label>
				<input type="number" class="short" name="masvideos-imdb-year" id="masvideos-imdb-year" value="<?php echo esc_attr( $year ); ?>" placeholder="" min="1888" max="2100" style="width: auto;">
			</p>
			<p class="form-field masvideos-imdb-page-number_field show_if_search-movie show_if_search-tv-show hide">
				<label for="masvideos-imdb-page-number"><?php esc_html_e( 'Page Number:', 'masvideos' ); ?></label>
				<input type="number" class="short" name="masvideos-imdb-page-number" id="masvideos-imdb-page-number" value="<?php echo esc_attr( $page ); ?>" min="1" max="100" placeholder="" style="width: auto;">
			</p>
		</div>
	</section>
	<div class="masvideos-actions">
		<button type="submit" class="button button-primary button-next" value="<?php esc_attr_e( 'Continue', 'masvideos' ); ?>" name="save_step"><?php esc_html_e( 'Continue', 'masvideos' ); ?></button>
		<?php wp_nonce_field( 'masvideos-imdb-fetch-data' ); ?>
	</div>
</form>

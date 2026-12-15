<?php
/**
 * Admin View: Interactive TMDB preview and import form.
 *
 * @package MasVideos/Admin
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$is_movie       = ( 'movie' === $this->type );
$total_items    = count( $preview_items );
$existing_count = 0;
foreach ( $preview_items as $preview_item ) {
	if ( ! empty( $preview_item['existing_id'] ) ) {
		$existing_count++;
	}
}
?>
<style>
	.masvideos-tmdb-import-data {
		max-width: 1400px;
		margin: 16px 20px 24px 0;
	}
	.masvideos-tmdb-header {
		margin-bottom: 16px;
	}
	.masvideos-tmdb-header h2 {
		margin: 0 0 4px;
		font-size: 20px;
	}
	.masvideos-tmdb-toolbar {
		display: flex;
		flex-wrap: wrap;
		align-items: center;
		justify-content: space-between;
		gap: 12px;
		background: #fff;
		border: 1px solid #c3c4c7;
		border-radius: 4px;
		padding: 12px 16px;
		margin-bottom: 16px;
		position: sticky;
		top: 32px;
		z-index: 20;
		box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
	}
	.masvideos-tmdb-toolbar-group {
		display: flex;
		flex-wrap: wrap;
		align-items: center;
		gap: 8px;
	}
	.masvideos-tmdb-search-input {
		min-width: 220px;
	}
	.masvideos-tmdb-selected-badge {
		font-weight: 600;
		color: #1d2327;
		margin-right: 4px;
	}
	.masvideos-tmdb-preview-grid {
		display: grid;
		grid-template-columns: repeat(auto-fill, minmax(380px, 1fr));
		gap: 16px;
		margin-bottom: 20px;
	}
	.masvideos-tmdb-preview-card {
		background: #fff;
		border: 1px solid #c3c4c7;
		border-radius: 4px;
		display: flex;
		flex-direction: column;
		overflow: hidden;
		transition: opacity 0.15s ease, border-color 0.15s ease;
	}
	.masvideos-tmdb-preview-card.is-deselected {
		opacity: 0.55;
		border-color: #dcdcde;
		background: #f9f9f9;
	}
	.masvideos-tmdb-card-header {
		display: flex;
		align-items: center;
		justify-content: space-between;
		gap: 8px;
		padding: 10px 12px;
		background: #f6f7f7;
		border-bottom: 1px solid #dcdcde;
	}
	.masvideos-tmdb-card-select {
		display: flex;
		align-items: center;
		gap: 8px;
		font-weight: 600;
		font-size: 13px;
		margin: 0;
		cursor: pointer;
		min-width: 0;
	}
	.masvideos-tmdb-card-title-text {
		overflow: hidden;
		text-overflow: ellipsis;
		white-space: nowrap;
	}
	.masvideos-tmdb-card-badges {
		display: flex;
		align-items: center;
		gap: 6px;
		flex-shrink: 0;
	}
	.masvideos-tmdb-badge {
		display: inline-block;
		padding: 2px 6px;
		border-radius: 3px;
		font-size: 11px;
		line-height: 1.4;
		background: #e2e4e7;
		color: #1d2327;
		text-decoration: none;
	}
	.masvideos-tmdb-badge-existing {
		background: #fcf0f1;
		color: #8a2424;
		border: 1px solid #f0c2c4;
	}
	.masvideos-tmdb-badge-episodes {
		background: #e7f3ff;
		color: #0a4b78;
	}
	.masvideos-tmdb-card-body {
		display: flex;
		gap: 12px;
		padding: 12px;
	}
	.masvideos-tmdb-poster-wrap {
		width: 110px;
		flex-shrink: 0;
	}
	.masvideos-tmdb-poster-box {
		width: 110px;
		aspect-ratio: 2 / 3;
		background: #f0f0f1;
		border: 1px solid #dcdcde;
		border-radius: 3px;
		overflow: hidden;
		display: flex;
		align-items: center;
		justify-content: center;
	}
	.masvideos-tmdb-poster-img {
		width: 100%;
		height: 100%;
		object-fit: cover;
		display: block;
	}
	.masvideos-tmdb-poster-empty {
		font-size: 11px;
		color: #646970;
		text-align: center;
		padding: 8px;
	}
	.masvideos-tmdb-fields {
		flex: 1;
		min-width: 0;
		display: flex;
		flex-direction: column;
		gap: 8px;
	}
	.masvideos-tmdb-field-row {
		display: flex;
		gap: 8px;
	}
	.masvideos-tmdb-field {
		flex: 1;
		min-width: 0;
	}
	.masvideos-tmdb-field label {
		display: block;
		font-size: 11px;
		font-weight: 600;
		color: #50575e;
		margin-bottom: 2px;
	}
	.masvideos-tmdb-field input[type="text"],
	.masvideos-tmdb-field input[type="number"],
	.masvideos-tmdb-field input[type="url"],
	.masvideos-tmdb-field textarea {
		width: 100%;
		box-sizing: border-box;
		font-size: 12px;
	}
	.masvideos-tmdb-footer-actions {
		display: flex;
		align-items: center;
		justify-content: space-between;
		gap: 12px;
		padding-top: 8px;
	}
	@media (max-width: 600px) {
		.masvideos-tmdb-preview-grid {
			grid-template-columns: 1fr;
		}
		.masvideos-tmdb-card-body {
			flex-direction: column;
		}
		.masvideos-tmdb-poster-wrap,
		.masvideos-tmdb-poster-box {
			width: 140px;
		}
	}
</style>

<form class="masvideos-tmdb-form-content masvideos-tmdb-import-data" method="post">
	<header class="masvideos-tmdb-header">
		<h2>
			<?php
			if ( $is_movie ) {
				esc_html_e( 'Preview & Import Movies', 'masvideos' );
			} else {
				esc_html_e( 'Preview & Import TV Shows', 'masvideos' );
			}
			?>
		</h2>
		<p>
			<?php
			if ( $is_movie ) {
				echo esc_html(
					sprintf(
						/* translators: %d: number of movies found */
						_n( '%d movie fetched from TMDB. Review cover images, edit details if needed, and choose which movies to import.', '%d movies fetched from TMDB. Review cover images, edit details if needed, and choose which movies to import.', $total_items, 'masvideos' ),
						$total_items
					)
				);
			} else {
				echo esc_html(
					sprintf(
						/* translators: %d: number of TV shows found */
						_n( '%d TV show fetched from TMDB. Review cover images, edit details if needed, and choose which TV shows to import.', '%d TV shows fetched from TMDB. Review cover images, edit details if needed, and choose which TV shows to import.', $total_items, 'masvideos' ),
						$total_items
					)
				);
			}
			?>
		</p>
	</header>

	<?php if ( ! empty( $preview_items ) ) : ?>
		<div class="masvideos-tmdb-toolbar">
			<div class="masvideos-tmdb-toolbar-group">
				<button type="button" class="button masvideos-tmdb-select-all"><?php esc_html_e( 'Select All', 'masvideos' ); ?></button>
				<button type="button" class="button masvideos-tmdb-deselect-all"><?php esc_html_e( 'Deselect All', 'masvideos' ); ?></button>
				<?php if ( $existing_count > 0 ) : ?>
					<button type="button" class="button masvideos-tmdb-select-new"><?php esc_html_e( 'Select New Only', 'masvideos' ); ?></button>
				<?php endif; ?>
				<input type="search" class="regular-text masvideos-tmdb-search-input" placeholder="<?php esc_attr_e( 'Filter by title, genre, or TMDB ID...', 'masvideos' ); ?>" />
			</div>

			<div class="masvideos-tmdb-toolbar-group">
				<span class="masvideos-tmdb-selected-badge">
					<?php esc_html_e( 'Selected:', 'masvideos' ); ?>
					<span class="masvideos-tmdb-selected-count"><?php echo esc_html( $total_items . ' / ' . $total_items ); ?></span>
				</span>
				<label>
					<input type="checkbox" name="update_existing" value="1" checked="checked" />
					<?php esc_html_e( 'Update existing', 'masvideos' ); ?>
				</label>
				<button type="submit" class="button button-primary button-next masvideos-tmdb-submit-btn" value="1" name="save_step">
					<?php esc_html_e( 'Continue to Import', 'masvideos' ); ?>
				</button>
			</div>
		</div>

		<div class="masvideos-tmdb-preview-grid">
			<?php foreach ( $preview_items as $item ) : ?>
				<?php
				$idx         = absint( $item['row_index'] );
				$has_image   = ! empty( $item['image'] );
				$is_existing = ! empty( $item['existing_id'] );
				?>
				<div class="masvideos-tmdb-preview-card" data-tmdb-id="<?php echo esc_attr( $item['tmdb_id'] ); ?>" data-existing="<?php echo $is_existing ? '1' : '0'; ?>">
					<div class="masvideos-tmdb-card-header">
						<label class="masvideos-tmdb-card-select">
							<input type="checkbox" class="masvideos-tmdb-item-checkbox" name="selected_items[]" value="<?php echo esc_attr( $idx ); ?>" checked="checked" />
							<span class="masvideos-tmdb-card-title-text"><?php echo esc_html( $item['title'] ); ?></span>
						</label>
						<div class="masvideos-tmdb-card-badges">
							<?php if ( ! empty( $item['tmdb_id'] ) ) : ?>
								<span class="masvideos-tmdb-badge">TMDB #<?php echo esc_html( $item['tmdb_id'] ); ?></span>
							<?php endif; ?>
							<?php if ( ! $is_movie && ! empty( $item['episode_count'] ) ) : ?>
								<span class="masvideos-tmdb-badge masvideos-tmdb-badge-episodes">
									<?php
									echo esc_html(
										sprintf(
											/* translators: %d: number of episodes */
											_n( '%d Episode', '%d Episodes', absint( $item['episode_count'] ), 'masvideos' ),
											absint( $item['episode_count'] )
										)
									);
									?>
								</span>
							<?php endif; ?>
							<?php if ( $is_existing ) : ?>
								<?php if ( ! empty( $item['edit_link'] ) ) : ?>
									<a href="<?php echo esc_url( $item['edit_link'] ); ?>" target="_blank" rel="noopener noreferrer" class="masvideos-tmdb-badge masvideos-tmdb-badge-existing">
										<?php esc_html_e( 'Already Imported', 'masvideos' ); ?>
									</a>
								<?php else : ?>
									<span class="masvideos-tmdb-badge masvideos-tmdb-badge-existing">
										<?php esc_html_e( 'Already Imported', 'masvideos' ); ?>
									</span>
								<?php endif; ?>
							<?php endif; ?>
						</div>
					</div>

					<div class="masvideos-tmdb-card-body">
						<div class="masvideos-tmdb-poster-wrap">
							<div class="masvideos-tmdb-poster-box">
								<img
									class="masvideos-tmdb-poster-img"
									src="<?php echo $has_image ? esc_url( $item['image'] ) : ''; ?>"
									alt="<?php echo esc_attr( $item['title'] ); ?>"
									loading="lazy"
									<?php echo $has_image ? '' : 'style="display:none;"'; ?>
								/>
								<span class="masvideos-tmdb-poster-empty" <?php echo $has_image ? 'style="display:none;"' : ''; ?>>
									<?php esc_html_e( 'No Poster', 'masvideos' ); ?>
								</span>
							</div>
						</div>

						<div class="masvideos-tmdb-fields">
							<div class="masvideos-tmdb-field">
								<label for="tmdb-item-title-<?php echo esc_attr( $idx ); ?>"><?php esc_html_e( 'Title', 'masvideos' ); ?></label>
								<input type="text" id="tmdb-item-title-<?php echo esc_attr( $idx ); ?>" class="masvideos-tmdb-field-title" name="items[<?php echo esc_attr( $idx ); ?>][Title]" value="<?php echo esc_attr( $item['title'] ); ?>" />
							</div>

							<?php if ( $is_movie ) : ?>
								<div class="masvideos-tmdb-field-row">
									<div class="masvideos-tmdb-field">
										<label for="tmdb-item-release-<?php echo esc_attr( $idx ); ?>"><?php esc_html_e( 'Release Date', 'masvideos' ); ?></label>
										<input type="text" id="tmdb-item-release-<?php echo esc_attr( $idx ); ?>" name="items[<?php echo esc_attr( $idx ); ?>][Movie Release Date]" value="<?php echo esc_attr( $item['release_date'] ); ?>" placeholder="YYYY-MM-DD" />
									</div>
									<div class="masvideos-tmdb-field">
										<label for="tmdb-item-runtime-<?php echo esc_attr( $idx ); ?>"><?php esc_html_e( 'Runtime (min)', 'masvideos' ); ?></label>
										<input type="number" id="tmdb-item-runtime-<?php echo esc_attr( $idx ); ?>" name="items[<?php echo esc_attr( $idx ); ?>][Movie Run Time]" value="<?php echo esc_attr( $item['runtime'] ); ?>" />
									</div>
								</div>
							<?php endif; ?>

							<div class="masvideos-tmdb-field">
								<label for="tmdb-item-genres-<?php echo esc_attr( $idx ); ?>"><?php esc_html_e( 'Genres', 'masvideos' ); ?></label>
								<input type="text" id="tmdb-item-genres-<?php echo esc_attr( $idx ); ?>" class="masvideos-tmdb-field-genres" name="items[<?php echo esc_attr( $idx ); ?>][Genres]" value="<?php echo esc_attr( $item['genres'] ); ?>" />
							</div>

							<div class="masvideos-tmdb-field">
								<label for="tmdb-item-image-<?php echo esc_attr( $idx ); ?>"><?php esc_html_e( 'Cover Image URL', 'masvideos' ); ?></label>
								<input type="url" id="tmdb-item-image-<?php echo esc_attr( $idx ); ?>" class="masvideos-tmdb-field-image" name="items[<?php echo esc_attr( $idx ); ?>][Images]" value="<?php echo esc_attr( $item['image'] ); ?>" />
							</div>

							<?php if ( $is_movie ) : ?>
								<div class="masvideos-tmdb-field">
									<label for="tmdb-item-tagline-<?php echo esc_attr( $idx ); ?>"><?php esc_html_e( 'Short Description', 'masvideos' ); ?></label>
									<input type="text" id="tmdb-item-tagline-<?php echo esc_attr( $idx ); ?>" name="items[<?php echo esc_attr( $idx ); ?>][Short description]" value="<?php echo esc_attr( $item['tagline'] ); ?>" />
								</div>
							<?php endif; ?>

							<div class="masvideos-tmdb-field">
								<label for="tmdb-item-desc-<?php echo esc_attr( $idx ); ?>"><?php esc_html_e( 'Description', 'masvideos' ); ?></label>
								<textarea id="tmdb-item-desc-<?php echo esc_attr( $idx ); ?>" rows="3" name="items[<?php echo esc_attr( $idx ); ?>][Description]"><?php echo esc_textarea( $item['description'] ); ?></textarea>
							</div>
						</div>
					</div>
				</div>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>

	<div class="masvideos-actions masvideos-tmdb-footer-actions">
		<a href="<?php echo esc_url( $fetch_url ); ?>" class="button"><?php esc_html_e( 'Back to Fetch TMDB', 'masvideos' ); ?></a>
		<?php if ( ! empty( $preview_items ) ) : ?>
			<button type="submit" class="button button-primary button-next masvideos-tmdb-submit-btn" value="1" name="save_step">
				<?php esc_html_e( 'Continue to Import', 'masvideos' ); ?>
			</button>
		<?php endif; ?>
		<?php wp_nonce_field( 'masvideos-tmdb-import-data' ); ?>
	</div>
</form>

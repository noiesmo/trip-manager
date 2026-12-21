<?php
/**
 * Shortcode Directory for Noiesmo Adventure Manager.
 *
 * @package NoiesmoAdventureManager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Render a shortcode directory row.
 *
 * @param string $shortcode   Shortcode text.
 * @param string $description Description.
 */
function noiesmo_shortcode_directory_row( $shortcode, $description ) {
	?>
	<tr>
		<td>
			<code><?php echo esc_html( $shortcode ); ?></code>
			<button type="button" class="button button-small noiesmo-copy-shortcode"
				data-shortcode="<?php echo esc_attr( $shortcode ); ?>">Copy</button>
		</td>
		<td><?php echo esc_html( $description ); ?></td>
	</tr>
	<?php
}

/**
 * Display the shortcode directory.
 */
function noiesmo_render_shortcode_directory() {

	if ( ! current_user_can( 'edit_posts' ) ) {
		return;
	}

	$adventures = get_posts(
		array(
			'post_type'      => 'lap_adventure',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'orderby'        => 'title',
			'order'          => 'ASC',
		)
	);

	$previous_trips = get_posts(
		array(
			'post_type'      => 'lap_previous_trip',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'orderby'        => 'title',
			'order'          => 'ASC',
		)
	);
	?>
	<div class="noiesmo-shortcode-directory">
		<h2>Shortcode Directory</h2>
		<p>Copy these shortcodes into WordPress pages or posts. Adventure IDs are read directly from the database.</p>

		<style>
			.noiesmo-shortcode-directory {
				margin-top: 24px;
			}
			.noiesmo-shortcode-directory table {
				margin-top: 10px;
			}
			.noiesmo-shortcode-directory td {
				vertical-align: middle;
			}
			.noiesmo-shortcode-directory code {
				white-space: normal;
				word-break: break-word;
				margin-right: 8px;
			}
			.noiesmo-shortcode-directory h3 {
				margin-top: 24px;
			}
		</style>

		<h3>General Shortcodes</h3>
		<table class="widefat striped">
			<thead>
				<tr><th>Shortcode</th><th>Description</th></tr>
			</thead>
			<tbody>
				<?php
				noiesmo_shortcode_directory_row(
					'[aussie_lap_countdowns]',
					'Countdowns for all published adventures. Add adventure="ID" to select one adventure.'
				);
				noiesmo_shortcode_directory_row(
					'[aussie_lap_facebook_feed page="feed-name"]',
					'Displays a configured Facebook feed. Replace feed-name with a configured feed key.'
				);
				?>
			</tbody>
		</table>

		<?php if ( defined( 'AUSSIE_LAP_FACEBOOK_FEEDS' ) && is_array( AUSSIE_LAP_FACEBOOK_FEEDS ) && AUSSIE_LAP_FACEBOOK_FEEDS ) : ?>
			<h4>Configured Facebook Feeds</h4>
			<table class="widefat striped">
				<thead><tr><th>Shortcode</th><th>Feed key</th></tr></thead>
				<tbody>
					<?php foreach ( array_keys( AUSSIE_LAP_FACEBOOK_FEEDS ) as $feed_key ) : ?>
						<?php
						$feed_key = sanitize_key( $feed_key );
						if ( '' === $feed_key ) {
							continue;
						}
						$feed_shortcode = '[aussie_lap_facebook_feed page="' . $feed_key . '"]';
						?>
						<tr>
							<td>
								<code><?php echo esc_html( $feed_shortcode ); ?></code>
								<button type="button" class="button button-small noiesmo-copy-shortcode"
									data-shortcode="<?php echo esc_attr( $feed_shortcode ); ?>">Copy</button>
							</td>
							<td><?php echo esc_html( $feed_key ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		<?php endif; ?>

		<h3>Adventure Shortcodes</h3>

		<?php if ( $adventures ) : ?>
			<?php foreach ( $adventures as $adventure ) : ?>
				<?php
				$adventure_id = absint( $adventure->ID );
				$details      = get_post_meta( $adventure_id, '_aussie_lap_adventure_details', true );
				$details      = is_array( $details ) ? $details : array();
				$type         = isset( $details['adventure_type'] ) ? sanitize_key( $details['adventure_type'] ) : '';

				if ( ! in_array( $type, array( 'touring', 'camping', 'cruise', 'other' ), true ) ) {
					$map_type = isset( $details['map_type'] ) ? sanitize_key( $details['map_type'] ) : '';
					$type     = ( 'cruise' === $map_type ) ? 'cruise' : 'touring';
				}

				$edit_link = get_edit_post_link( $adventure_id, 'raw' );
				?>
				<h4>
					<?php echo esc_html( get_the_title( $adventure_id ) ); ?>
					— ID <?php echo esc_html( (string) $adventure_id ); ?>
					(<?php echo esc_html( ucfirst( $type ) ); ?>)
					<?php if ( $edit_link ) : ?>
						<a href="<?php echo esc_url( $edit_link ); ?>">Edit Adventure</a>
					<?php endif; ?>
				</h4>

				<table class="widefat striped">
					<thead><tr><th>Shortcode</th><th>Description</th></tr></thead>
					<tbody>
						<?php
						noiesmo_shortcode_directory_row(
							'[aussie_lap_itinerary adventure="' . $adventure_id . '"]',
							'Itinerary. Optional: accordion="true" enables accordion presentation.'
						);
						noiesmo_shortcode_directory_row(
							'[aussie_lap_route_map adventure="' . $adventure_id . '"]',
							'Route map for this adventure.'
						);
						noiesmo_shortcode_directory_row(
							'[aussie_lap_gallery adventure="' . $adventure_id . '"]',
							'Photo gallery. Optional: stop_id="STOP_ID" for a stop belonging to this adventure.'
						);
						noiesmo_shortcode_directory_row(
							'[aussie_lap_updates adventure="' . $adventure_id . '"]',
							'Updates for this adventure.'
						);
						noiesmo_shortcode_directory_row(
							'[aussie_lap_places adventure="' . $adventure_id . '"]',
							'Places associated with this adventure.'
						);
						noiesmo_shortcode_directory_row(
							'[aussie_lap_venues adventure="' . $adventure_id . '"]',
							'Venues associated with this adventure.'
						);
						noiesmo_shortcode_directory_row(
							'[aussie_lap_places_venues adventure="' . $adventure_id . '"]',
							'Combined places and venues listing.'
						);
						noiesmo_shortcode_directory_row(
							'[aussie_lap_countdowns adventure="' . $adventure_id . '"]',
							'Countdown for this adventure.'
						);

						if ( 'camping' === $type ) {
							noiesmo_shortcode_directory_row(
								'[camping_adventure adventure="' . $adventure_id . '"]',
								'Camping information for this camping adventure.'
							);

							noiesmo_shortcode_directory_row(
								'[camping_equipment adventure="' . $adventure_id . '"]',
								'Equipment details for this camping adventure.'
							);
						}

						if ( 'cruise' === $type ) {
							noiesmo_shortcode_directory_row(
								'[aussie_lap_cruise_overview adventure="' . $adventure_id . '"]',
								'Cruise overview for this cruise adventure.'
							);
						}
						?>
					</tbody>
				</table>
			<?php endforeach; ?>
		<?php else : ?>
			<p>No adventures found.</p>
		<?php endif; ?>

		<h3>Previous Adventures</h3>
		<?php if ( $previous_trips ) : ?>
			<table class="widefat striped">
				<thead><tr><th>Shortcode</th><th>Previous adventure</th></tr></thead>
				<tbody>
					<?php foreach ( $previous_trips as $previous_trip ) : ?>
						<?php
						$trip_slug = get_post_field( 'post_name', $previous_trip->ID );
						$shortcode = '[aussie_lap_previous_adventures trip="' . sanitize_title( $trip_slug ) . '"]';
						?>
						<tr>
							<td>
								<code><?php echo esc_html( $shortcode ); ?></code>
								<button type="button" class="button button-small noiesmo-copy-shortcode"
									data-shortcode="<?php echo esc_attr( $shortcode ); ?>">Copy</button>
							</td>
							<td><?php echo esc_html( $previous_trip->post_title ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		<?php else : ?>
			<p>No published previous adventures found.</p>
		<?php endif; ?>

		<p class="noiesmo-copy-status" role="status" aria-live="polite"></p>
	</div>

	<script>
	document.addEventListener('click', function (event) {
		const button = event.target.closest('.noiesmo-copy-shortcode');

		if (!button) {
			return;
		}

		const value = button.getAttribute('data-shortcode');
		const status = document.querySelector('.noiesmo-copy-status');

		function copied() {
			if (status) {
				status.textContent = 'Shortcode copied to clipboard.';
			}
		}

		function fallbackCopy() {
			const textarea = document.createElement('textarea');
			textarea.value = value;
			textarea.setAttribute('readonly', '');
			textarea.style.position = 'absolute';
			textarea.style.left = '-9999px';
			document.body.appendChild(textarea);
			textarea.select();

			try {
				if (document.execCommand('copy')) {
					copied();
				} else if (status) {
					status.textContent = 'Copy failed. Please select the shortcode manually.';
				}
			} catch (error) {
				if (status) {
					status.textContent = 'Copy failed. Please select the shortcode manually.';
				}
			}

			document.body.removeChild(textarea);
		}

		if (navigator.clipboard && window.isSecureContext) {
			navigator.clipboard.writeText(value).then(copied).catch(fallbackCopy);
		} else {
			fallbackCopy();
		}
	});
	</script>
	<?php
}

/**
 * Register the Shortcode Directory admin page.
 */
function noiesmo_shortcode_directory_admin_menu() {
	add_submenu_page(
		'aussie-lap-manager',
		'Shortcode Directory',
		'Shortcode Directory',
		'edit_posts',
		'aussie-lap-shortcodes',
		'noiesmo_shortcode_directory_admin_page'
	);
}
add_action( 'admin_menu', 'noiesmo_shortcode_directory_admin_menu' );

/**
 * Display the Shortcode Directory admin page.
 */
function noiesmo_shortcode_directory_admin_page() {

	if ( ! current_user_can( 'edit_posts' ) ) {
		return;
	}

	?>
	<div class="wrap">
		<h1>Shortcode Directory</h1>
		<?php noiesmo_render_shortcode_directory(); ?>
	</div>
	<?php
}

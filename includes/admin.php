<?php
/**
 * Settings page.
 *
 * @package DES_Latest_Video_Showcase
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action(
	'admin_menu',
	function () {
		$hook = add_options_page(
			'DES Latest Video Showcase',
			__( 'Video Showcase', 'des-latest-video-showcase' ),
			'manage_options',
			'dlvs',
			'dlvs_admin_page'
		);
		add_action(
			'admin_print_styles-' . $hook,
			function () {
				wp_enqueue_style( 'dlvs-admin', DLVS_URL . 'assets/admin.css', array(), DLVS_VERSION );
			}
		);
	}
);

add_filter(
	'plugin_action_links_' . plugin_basename( DLVS_FILE ),
	function ( $links ) {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'options-general.php?page=dlvs' ) ) . '">' . esc_html__( 'Settings', 'des-latest-video-showcase' ) . '</a>' );
		return $links;
	}
);

foreach ( array( 'add', 'remove', 'check', 'save' ) as $dlvs_action ) {
	add_action( 'admin_post_dlvs_' . $dlvs_action, 'dlvs_admin_' . $dlvs_action );
}

/**
 * Stops anyone who may not change settings.
 *
 * @param string $action Action name.
 */
function dlvs_admin_guard( $action ) {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You are not allowed to change these settings.', 'des-latest-video-showcase' ), '', array( 'response' => 403 ) );
	}
	check_admin_referer( $action );
}

/**
 * Goes back to the settings page with a message.
 *
 * @param string $type success, warning or error.
 * @param string $text Message.
 */
function dlvs_admin_back( $type, $text ) {
	set_transient( 'dlvs_message_' . get_current_user_id(), array( $type, $text ), MINUTE_IN_SECONDS );
	wp_safe_redirect( admin_url( 'options-general.php?page=dlvs' ) );
	exit;
}

/**
 * Adds a channel and checks it at once.
 */
function dlvs_admin_add() {
	dlvs_admin_guard( 'dlvs_add' );
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Checked in dlvs_admin_guard().
	$input   = isset( $_POST['channel'] ) ? sanitize_text_field( rawurldecode( wp_unslash( $_POST['channel'] ) ) ) : ''; // phpcs:ignore WordPress.Security
	$channel = dlvs_find_channel( $input );
	if ( is_wp_error( $channel ) ) {
		dlvs_admin_back( 'error', $channel->get_error_message() );
	}
	$settings = dlvs_settings();
	if ( in_array( $channel['id'], wp_list_pluck( $settings['channels'], 'id' ), true ) ) {
		/* translators: %s: channel name */
		dlvs_admin_back( 'warning', sprintf( __( '%s is already in the list.', 'des-latest-video-showcase' ), $channel['name'] ) );
	}
	$settings['channels'][] = $channel;
	update_option( 'dlvs_settings', dlvs_clean_settings( $settings ) );
	dlvs_reschedule();
	dlvs_check_channels( $channel['id'] );
	/* translators: %s: channel name */
	dlvs_admin_back( 'success', sprintf( __( '%s was added.', 'des-latest-video-showcase' ), $channel['name'] ) );
}

/**
 * Removes a channel.
 */
function dlvs_admin_remove() {
	dlvs_admin_guard( 'dlvs_remove' );
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Checked in dlvs_admin_guard().
	$id       = isset( $_POST['channel'] ) ? sanitize_text_field( wp_unslash( $_POST['channel'] ) ) : '';
	$settings = dlvs_settings();
	foreach ( $settings['channels'] as $i => $channel ) {
		if ( $channel['id'] === $id ) {
			unset( $settings['channels'][ $i ] );
		}
	}
	update_option( 'dlvs_settings', dlvs_clean_settings( $settings ) );
	$cache = dlvs_cache();
	unset( $cache[ $id ] );
	update_option( 'dlvs_cache', $cache, false );
	dlvs_reschedule();
	dlvs_admin_back( 'success', __( 'The channel was removed.', 'des-latest-video-showcase' ) );
}

/**
 * Checks all channels now.
 */
function dlvs_admin_check() {
	dlvs_admin_guard( 'dlvs_check' );
	if ( dlvs_check_channels() ) {
		dlvs_admin_back( 'success', __( 'All channels were checked.', 'des-latest-video-showcase' ) );
	}
	dlvs_admin_back( 'warning', __( 'YouTube did not answer for every channel. The last known videos stay on your site and the plugin tries again in an hour.', 'des-latest-video-showcase' ) );
}

/**
 * Saves the other settings.
 */
function dlvs_admin_save() {
	dlvs_admin_guard( 'dlvs_save' );
	$settings = dlvs_settings();
	// phpcs:disable WordPress.Security.NonceVerification.Missing -- Checked in dlvs_admin_guard().
	foreach ( array( 'frequency', 'hour', 'category', 'hide', 'accent', 'highlight' ) as $key ) {
		$settings[ $key ] = isset( $_POST[ $key ] ) ? sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) : 0;
	}
	// phpcs:enable
	update_option( 'dlvs_settings', dlvs_clean_settings( $settings ) );
	dlvs_reschedule();
	dlvs_admin_back( 'success', __( 'Settings saved.', 'des-latest-video-showcase' ) );
}

/**
 * Start of a form.
 *
 * @param string $action Action name.
 */
function dlvs_form( $action ) {
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"' . ( 'add' === $action ? ' class="dlvs-add"' : '' ) . '>';
	echo '<input type="hidden" name="action" value="dlvs_' . esc_attr( $action ) . '">';
	wp_nonce_field( 'dlvs_' . $action, '_wpnonce', false );
}

/**
 * The page.
 */
function dlvs_admin_page() {
	$settings = dlvs_settings();
	$cache    = dlvs_cache();
	$format   = get_option( 'date_format' ) . ' ' . get_option( 'time_format' );
	$message  = get_transient( 'dlvs_message_' . get_current_user_id() );
	?>
	<div class="wrap dlvs-admin">
		<h1>DES Latest Video Showcase</h1>
		<?php
		if ( is_array( $message ) ) {
			delete_transient( 'dlvs_message_' . get_current_user_id() );
			echo '<div class="notice is-dismissible notice-' . esc_attr( $message[0] ) . '" role="status"><p>' . esc_html( $message[1] ) . '</p></div>';
		}
		?>

		<h2><?php esc_html_e( 'YouTube channels', 'des-latest-video-showcase' ); ?></h2>
		<?php dlvs_form( 'add' ); ?>
			<label for="dlvs-channel"><?php esc_html_e( 'Channel name or address', 'des-latest-video-showcase' ); ?></label>
			<input type="text" id="dlvs-channel" name="channel" placeholder="@channelname" required aria-describedby="dlvs-channel-help">
			<?php submit_button( __( 'Add channel', 'des-latest-video-showcase' ), 'primary', '', false ); ?>
		</form>
		<p class="description" id="dlvs-channel-help"><?php esc_html_e( 'You do not need an API key.', 'des-latest-video-showcase' ); ?></p>

		<?php if ( $settings['channels'] ) : ?>
			<table class="widefat striped dlvs-channels">
				<thead><tr>
					<th scope="col"><?php esc_html_e( 'Channel', 'des-latest-video-showcase' ); ?></th>
					<th scope="col" colspan="2"><?php esc_html_e( 'Newest full video', 'des-latest-video-showcase' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Last check', 'des-latest-video-showcase' ); ?></th>
					<th scope="col"><span class="screen-reader-text"><?php esc_html_e( 'Remove', 'des-latest-video-showcase' ); ?></span></th>
				</tr></thead>
				<tbody>
				<?php
				foreach ( $settings['channels'] as $channel ) :
					$state = isset( $cache[ $channel['id'] ] ) ? $cache[ $channel['id'] ] : array();
					$video = isset( $state['lists']['long'][0] ) ? $state['lists']['long'][0] : null;
					?>
					<tr>
						<td><strong><?php echo esc_html( $channel['name'] ); ?></strong><br><span class="dlvs-id"><?php echo esc_html( $channel['id'] ); ?></span></td>
						<td class="dlvs-pic">
							<?php if ( $video ) : ?>
								<img src="<?php echo esc_url( 'https://i.ytimg.com/vi/' . $video['id'] . '/mqdefault.jpg' ); ?>" alt="" width="96" height="54">
							<?php endif; ?>
						</td>
						<td><?php echo esc_html( $video ? $video['title'] : __( 'No full video found', 'des-latest-video-showcase' ) ); ?></td>
						<td>
							<?php
							if ( empty( $state['checked'] ) ) {
								esc_html_e( 'Not checked yet', 'des-latest-video-showcase' );
							} else {
								echo esc_html( wp_date( $format, $state['checked'] ) ) . '<br>';
								echo empty( $state['ok'] )
									? '<span class="dlvs-bad">' . esc_html__( 'YouTube did not answer', 'des-latest-video-showcase' ) . '</span>'
									: '<span class="dlvs-good">' . esc_html__( 'Up to date', 'des-latest-video-showcase' ) . '</span>';
							}
							?>
						</td>
						<td>
							<?php dlvs_form( 'remove' ); ?>
								<input type="hidden" name="channel" value="<?php echo esc_attr( $channel['id'] ); ?>">
								<?php /* translators: %s: channel name */ ?>
								<button type="submit" class="button-link button-link-delete" aria-label="<?php echo esc_attr( sprintf( __( 'Remove %s', 'des-latest-video-showcase' ), $channel['name'] ) ); ?>"><?php esc_html_e( 'Remove', 'des-latest-video-showcase' ); ?></button>
							</form>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
			<div class="dlvs-actions">
				<?php dlvs_form( 'check' ); ?>
					<?php submit_button( __( 'Check now', 'des-latest-video-showcase' ), 'secondary', '', false ); ?>
				</form>
				<?php
				$next = wp_next_scheduled( 'dlvs_check' );
				if ( $next ) {
					/* translators: %s: date and time */
					echo '<p class="description">' . esc_html( sprintf( __( 'Next automatic check: %s. It runs with the first visit after this time.', 'des-latest-video-showcase' ), wp_date( $format, $next ) ) ) . '</p>';
				}
				?>
			</div>
		<?php endif; ?>

		<?php dlvs_form( 'save' ); ?>
			<h2><?php esc_html_e( 'Automatic check', 'des-latest-video-showcase' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="dlvs-frequency"><?php esc_html_e( 'How often', 'des-latest-video-showcase' ); ?></label></th>
					<td><select id="dlvs-frequency" name="frequency">
						<?php
						$choices = array(
							'daily'      => __( 'Once a day', 'des-latest-video-showcase' ),
							'twicedaily' => __( 'Twice a day', 'des-latest-video-showcase' ),
							'hourly'     => __( 'Every hour', 'des-latest-video-showcase' ),
						);
						foreach ( $choices as $value => $label ) {
							echo '<option value="' . esc_attr( $value ) . '"' . selected( $settings['frequency'], $value, false ) . '>' . esc_html( $label ) . '</option>';
						}
						?>
					</select></td>
				</tr>
				<tr>
					<th scope="row"><label for="dlvs-hour"><?php esc_html_e( 'Time of day', 'des-latest-video-showcase' ); ?></label></th>
					<td><select id="dlvs-hour" name="hour" aria-describedby="dlvs-hour-help">
						<?php
						for ( $hour = 0; $hour < 24; $hour++ ) {
							echo '<option value="' . (int) $hour . '"' . selected( $settings['hour'], $hour, false ) . '>' . esc_html( sprintf( '%02d:00', $hour ) ) . '</option>';
						}
						?>
					</select>
					<p class="description" id="dlvs-hour-help"><?php esc_html_e( 'Choose a time after your usual upload time.', 'des-latest-video-showcase' ); ?></p></td>
				</tr>
			</table>

			<h2><?php esc_html_e( 'Category showcase', 'des-latest-video-showcase' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="dlvs-category"><?php esc_html_e( 'Category', 'des-latest-video-showcase' ); ?></label></th>
					<td>
						<?php
						wp_dropdown_categories(
							array(
								'name'             => 'category',
								'id'               => 'dlvs-category',
								'selected'         => (int) $settings['category'],
								'show_option_none' => esc_html__( 'Not used', 'des-latest-video-showcase' ),
								'option_none_value' => 0,
								'hide_empty'       => 0,
								'hierarchical'     => 1,
								'orderby'          => 'name',
							)
						);
						?>
						<p><label><input type="checkbox" name="hide" value="1" aria-describedby="dlvs-hide-help" <?php checked( $settings['hide'], 1 ); ?>> <?php esc_html_e( 'Do not list these posts in the main blog feed', 'des-latest-video-showcase' ); ?></label></p>
						<p class="description" id="dlvs-hide-help"><?php esc_html_e( 'The posts stay published. In most themes sliders and featured areas still show them, and so do the category page, search and RSS. A post that is also in another category leaves the feed too.', 'des-latest-video-showcase' ); ?></p>
					</td>
				</tr>
			</table>

			<h2><?php esc_html_e( 'Colors', 'des-latest-video-showcase' ); ?></h2>
			<p class="dlvs-colors">
				<label><input type="color" name="accent" value="<?php echo esc_attr( $settings['accent'] ); ?>"> <?php esc_html_e( 'Play button and beads', 'des-latest-video-showcase' ); ?></label>
				<label><input type="color" name="highlight" value="<?php echo esc_attr( $settings['highlight'] ); ?>"> <?php esc_html_e( 'Newest post and pointer', 'des-latest-video-showcase' ); ?></label>
			</p>
			<?php submit_button( __( 'Save settings', 'des-latest-video-showcase' ) ); ?>
		</form>

		<h2><?php esc_html_e( 'Put it on your site', 'des-latest-video-showcase' ); ?></h2>
		<p><?php esc_html_e( 'In the editor or under Appearance → Widgets, add the block "Latest channel videos" or "Category showcase". Where blocks are not available, use these shortcodes:', 'des-latest-video-showcase' ); ?></p>
		<p class="dlvs-codes">
			<code>[des_videos type="long" count="1"]</code><br>
			<code>[des_videos type="shorts" count="4"]</code><br>
			<code>[des_showcase count="5" look="beads"]</code>
		</p>
	</div>
	<?php
}

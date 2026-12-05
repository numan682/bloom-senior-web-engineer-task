<?php
/**
 * Plugin Name:       Bloom Intake Form
 * Description:       New client intake form for Bloom Home Services. Saves enquiries, emails the team and syncs them to HubSpot.
 * Version:           1.2.0
 * Requires at least: 6.4
 * Requires PHP:      8.1
 * Author:            Bloom Home Services
 * Text Domain:       bloom-intake
 */

defined( 'ABSPATH' ) || exit;

define( 'BLOOM_INTAKE_VERSION', '1.2.0' );
define( 'BLOOM_INTAKE_DB_VERSION', '2' );
define( 'BLOOM_INTAKE_MAX_ATTEMPTS', 5 );

// The HubSpot token and notify email are set under Enquiries → Settings.
// BLOOM_HUBSPOT_TOKEN and BLOOM_NOTIFY_EMAIL in wp-config.php (or a BLOOM_HUBSPOT_TOKEN
// environment variable) override the settings page.
if ( ! defined( 'BLOOM_PHONE' ) ) {
	define( 'BLOOM_PHONE', '1800 160 401' );
}


/* -------------------------------------------------------------------------
 * Helpers
 * ---------------------------------------------------------------------- */

function bloom_intake_table(): string {
	global $wpdb;
	return $wpdb->prefix . 'bloom_enquiries';
}

function bloom_intake_capability(): string {
	return apply_filters( 'bloom_intake_capability', 'manage_options' );
}

/**
 * Where the HubSpot token comes from: 'constant' (wp-config.php), 'env', 'option' (settings page) or '' (not set).
 */
function bloom_intake_hubspot_token_source(): string {
	if ( defined( 'BLOOM_HUBSPOT_TOKEN' ) && '' !== (string) BLOOM_HUBSPOT_TOKEN ) {
		return 'constant';
	}
	if ( '' !== (string) getenv( 'BLOOM_HUBSPOT_TOKEN' ) ) {
		return 'env';
	}
	if ( '' !== (string) get_option( 'bloom_intake_hubspot_token', '' ) ) {
		return 'option';
	}
	return '';
}

function bloom_intake_hubspot_token(): string {
	switch ( bloom_intake_hubspot_token_source() ) {
		case 'constant':
			return (string) BLOOM_HUBSPOT_TOKEN;
		case 'env':
			return (string) getenv( 'BLOOM_HUBSPOT_TOKEN' );
		case 'option':
			return (string) get_option( 'bloom_intake_hubspot_token', '' );
	}
	return '';
}

/**
 * Who receives new enquiry emails: wp-config.php, then the settings page, then the site admin email.
 */
function bloom_intake_notify_email(): string {
	if ( defined( 'BLOOM_NOTIFY_EMAIL' ) && is_email( BLOOM_NOTIFY_EMAIL ) ) {
		return (string) BLOOM_NOTIFY_EMAIL;
	}
	$email = (string) get_option( 'bloom_intake_notify_email', '' );
	return is_email( $email ) ? $email : (string) get_option( 'admin_email' );
}

/**
 * Allowed values for the select fields. The stored value is the English label,
 * which matches what version 1.0 saved, so old and new rows look the same.
 */
function bloom_intake_choices( string $field ): array {
	$choices = array(
		'funding_status' => array(
			'Not yet assessed'  => __( 'Not yet assessed', 'bloom-intake' ),
			'Assessment booked' => __( 'Assessment booked', 'bloom-intake' ),
			'Approved'          => __( 'Approved', 'bloom-intake' ),
		),
		'funding_type'   => array(
			'Support at Home' => __( 'Support at Home', 'bloom-intake' ),
			'Private'         => __( 'Private', 'bloom-intake' ),
			'Other'           => __( 'Other', 'bloom-intake' ),
		),
		'call_time'      => array(
			'Morning'   => __( 'Morning', 'bloom-intake' ),
			'Afternoon' => __( 'Afternoon', 'bloom-intake' ),
		),
	);
	return $choices[ $field ] ?? array();
}

/**
 * Turns an Australian phone number into +61 format, or returns '' if it is not valid.
 * Accepts mobiles and landlines, with or without spaces, brackets, +61 or a missing leading 0.
 */
function bloom_intake_normalise_phone( string $phone ): string {
	$digits = preg_replace( '/\D+/', '', $phone );

	if ( 11 === strlen( $digits ) && str_starts_with( $digits, '61' ) ) {
		$digits = '0' . substr( $digits, 2 );
	} elseif ( 9 === strlen( $digits ) ) {
		$digits = '0' . $digits;
	}

	if ( ! preg_match( '/^0[23478]\d{8}$/', $digits ) ) {
		return '';
	}
	return '+61' . substr( $digits, 1 );
}


/* -------------------------------------------------------------------------
 * Database table: created on activation, upgraded when the version changes
 * ---------------------------------------------------------------------- */

function bloom_intake_install(): void {
	global $wpdb;
	$table           = bloom_intake_table();
	$charset_collate = $wpdb->get_charset_collate();
	$old_version     = get_option( 'bloom_intake_db_version', '' );

	// dbDelta is fussy: one column per line, two spaces after PRIMARY KEY.
	$sql = "CREATE TABLE $table (
		id mediumint(9) NOT NULL AUTO_INCREMENT,
		name varchar(100) NOT NULL,
		email varchar(100) NOT NULL,
		phone varchar(20) NOT NULL,
		postcode varchar(10),
		funding_status varchar(50),
		funding_type varchar(50),
		call_time varchar(50),
		consent tinyint(1) NOT NULL DEFAULT 0,
		hubspot_status varchar(20) NOT NULL DEFAULT 'pending',
		hubspot_attempts tinyint(3) unsigned NOT NULL DEFAULT 0,
		hubspot_error varchar(255) NOT NULL DEFAULT '',
		created_at datetime DEFAULT CURRENT_TIMESTAMP,
		PRIMARY KEY  (id),
		KEY hubspot_status (hubspot_status)
	) $charset_collate;";

	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	dbDelta( $sql );

	if ( '' === $old_version ) {
		// Rows saved by 1.0 were already sent to HubSpot (or failed at the time). Don't resend them.
		$wpdb->query( "UPDATE $table SET hubspot_status = 'legacy' WHERE hubspot_status = 'pending'" );

		// 1.0 stored phone as an integer, which dropped the leading 0. Put it back where we safely can.
		// Numbers that overflowed (2147483647) or were cut off at a space cannot be repaired here.
		$wpdb->query( "UPDATE $table SET phone = CONCAT('+61', phone) WHERE phone REGEXP '^[23478][0-9]{8}$'" );
	}

	if ( ! wp_next_scheduled( 'bloom_intake_retry_hubspot' ) ) {
		wp_schedule_event( time() + HOUR_IN_SECONDS, 'hourly', 'bloom_intake_retry_hubspot' );
	}

	update_option( 'bloom_intake_db_version', BLOOM_INTAKE_DB_VERSION );
}
register_activation_hook( __FILE__, 'bloom_intake_install' );

// The plugin is updated by replacing files, which doesn't fire the activation hook. A cheap option check covers that.
function bloom_intake_maybe_upgrade(): void {
	if ( get_option( 'bloom_intake_db_version' ) !== BLOOM_INTAKE_DB_VERSION ) {
		bloom_intake_install();
	}
}
add_action( 'plugins_loaded', 'bloom_intake_maybe_upgrade' );

function bloom_intake_deactivate(): void {
	wp_clear_scheduled_hook( 'bloom_intake_retry_hubspot' );
	wp_unschedule_hook( 'bloom_intake_sync_enquiry' );
}
register_deactivation_hook( __FILE__, 'bloom_intake_deactivate' );


/* -------------------------------------------------------------------------
 * Assets: only loaded on pages that show the form
 * ---------------------------------------------------------------------- */

function bloom_intake_assets(): void {
	$url = plugin_dir_url( __FILE__ );
	wp_register_style( 'bloom-intake', $url . 'bloom-intake.css', array(), BLOOM_INTAKE_VERSION );
	wp_register_script(
		'bloom-intake',
		$url . 'bloom-intake.js',
		array(),
		BLOOM_INTAKE_VERSION,
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);

	// Load the CSS in the <head> when we already know the page has the form, so it doesn't jump on load.
	$post = get_post();
	if ( is_singular() && $post && has_shortcode( $post->post_content, 'bloom_intake' ) ) {
		wp_enqueue_style( 'bloom-intake' );
	}
}
add_action( 'wp_enqueue_scripts', 'bloom_intake_assets' );


/* -------------------------------------------------------------------------
 * Shortcode: [bloom_intake]
 * ---------------------------------------------------------------------- */

/**
 * Holds validation errors and the visitor's values between handling the POST and drawing the form.
 */
function bloom_intake_state( ?array $new_state = null ): array {
	static $state = array(
		'errors' => array(),
		'values' => array(),
	);
	if ( null !== $new_state ) {
		$state = $new_state;
	}
	return $state;
}

/**
 * Prints the error message under a field, if that field has an error.
 */
function bloom_intake_error_message( array $errors, string $field ): void {
	if ( isset( $errors[ $field ] ) ) {
		echo '<span class="bloom-error" id="bloom-' . esc_attr( $field ) . '-error">' . esc_html( $errors[ $field ] ) . '</span>';
	}
}

/**
 * Marks a field as invalid for screen readers and links it to its error message.
 */
function bloom_intake_error_attributes( array $errors, string $field ): void {
	if ( isset( $errors[ $field ] ) ) {
		echo ' aria-invalid="true" aria-describedby="bloom-' . esc_attr( $field ) . '-error"';
	}
}

function bloom_intake_shortcode(): string {
	wp_enqueue_style( 'bloom-intake' );
	wp_enqueue_script( 'bloom-intake' );

	$state    = bloom_intake_state();
	$errors   = $state['errors'];
	$values   = $state['values'];
	$sent     = isset( $_GET['bloom_sent'] ) && empty( $errors );
	$approved = 'Approved' === ( $values['funding_status'] ?? '' );

	ob_start();
	?>
	<div class="bloom-intake" id="bloom-intake">
		<?php if ( $sent ) : ?>
			<div class="bloom-success" role="status">
				<?php esc_html_e( 'Thank you. We have your details and a Care Adviser will call you soon.', 'bloom-intake' ); ?>
			</div>
		<?php endif; ?>

		<?php if ( $errors ) : ?>
			<div class="bloom-error-summary" role="alert">
				<?php echo esc_html( $errors['form'] ?? __( 'Please check the highlighted fields and try again.', 'bloom-intake' ) ); ?>
			</div>
		<?php endif; ?>

		<form method="post" action="#bloom-intake" class="bloom-form" novalidate>
			<?php wp_nonce_field( 'bloom_intake_submit', 'bloom_intake_nonce' ); ?>

			<p class="bloom-field">
				<label for="bloom-name"><?php esc_html_e( 'Full name', 'bloom-intake' ); ?></label>
				<input type="text" id="bloom-name" name="bloom[name]" autocomplete="name" required maxlength="100"
					value="<?php echo esc_attr( $values['name'] ?? '' ); ?>"<?php bloom_intake_error_attributes( $errors, 'name' ); ?>>
				<?php bloom_intake_error_message( $errors, 'name' ); ?>
			</p>

			<p class="bloom-field">
				<label for="bloom-email"><?php esc_html_e( 'Email', 'bloom-intake' ); ?></label>
				<input type="email" id="bloom-email" name="bloom[email]" autocomplete="email" required maxlength="100"
					value="<?php echo esc_attr( $values['email'] ?? '' ); ?>"<?php bloom_intake_error_attributes( $errors, 'email' ); ?>>
				<?php bloom_intake_error_message( $errors, 'email' ); ?>
			</p>

			<p class="bloom-field">
				<label for="bloom-phone"><?php esc_html_e( 'Phone', 'bloom-intake' ); ?></label>
				<input type="tel" id="bloom-phone" name="bloom[phone]" autocomplete="tel" required maxlength="20"
					value="<?php echo esc_attr( $values['phone'] ?? '' ); ?>"<?php bloom_intake_error_attributes( $errors, 'phone' ); ?>>
				<?php bloom_intake_error_message( $errors, 'phone' ); ?>
			</p>

			<p class="bloom-field">
				<label for="bloom-postcode"><?php esc_html_e( 'Postcode', 'bloom-intake' ); ?></label>
				<input type="text" id="bloom-postcode" name="bloom[postcode]" autocomplete="postal-code" inputmode="numeric" maxlength="4"
					value="<?php echo esc_attr( $values['postcode'] ?? '' ); ?>"<?php bloom_intake_error_attributes( $errors, 'postcode' ); ?>>
				<?php bloom_intake_error_message( $errors, 'postcode' ); ?>
			</p>

			<p class="bloom-field">
				<label for="bloom-funding-status"><?php esc_html_e( 'Funding status', 'bloom-intake' ); ?></label>
				<select id="bloom-funding-status" name="bloom[funding_status]"<?php bloom_intake_error_attributes( $errors, 'funding_status' ); ?>>
					<?php foreach ( bloom_intake_choices( 'funding_status' ) as $value => $label ) : ?>
						<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $values['funding_status'] ?? '', $value ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
				<?php bloom_intake_error_message( $errors, 'funding_status' ); ?>
			</p>

			<p class="bloom-field bloom-field--funding-type"<?php echo $approved ? '' : ' hidden'; ?>>
				<label for="bloom-funding-type"><?php esc_html_e( 'Funding type', 'bloom-intake' ); ?></label>
				<select id="bloom-funding-type" name="bloom[funding_type]"<?php bloom_intake_error_attributes( $errors, 'funding_type' ); ?>>
					<option value=""><?php esc_html_e( 'Please choose', 'bloom-intake' ); ?></option>
					<?php foreach ( bloom_intake_choices( 'funding_type' ) as $value => $label ) : ?>
						<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $values['funding_type'] ?? '', $value ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
				<?php bloom_intake_error_message( $errors, 'funding_type' ); ?>
			</p>
			<noscript><style>.bloom-field--funding-type[hidden] { display: block; }</style></noscript>

			<p class="bloom-field">
				<label for="bloom-call-time"><?php esc_html_e( 'Best time to call', 'bloom-intake' ); ?></label>
				<select id="bloom-call-time" name="bloom[call_time]"<?php bloom_intake_error_attributes( $errors, 'call_time' ); ?>>
					<?php foreach ( bloom_intake_choices( 'call_time' ) as $value => $label ) : ?>
						<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $values['call_time'] ?? '', $value ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
				<?php bloom_intake_error_message( $errors, 'call_time' ); ?>
			</p>

			<p class="bloom-field bloom-field--consent">
				<input type="checkbox" id="bloom-consent" name="bloom[consent]" value="1" required
					<?php checked( ! empty( $values['consent'] ) ); ?><?php bloom_intake_error_attributes( $errors, 'consent' ); ?>>
				<label for="bloom-consent"><?php esc_html_e( 'I agree to be contacted by Bloom Home Services', 'bloom-intake' ); ?></label>
				<?php bloom_intake_error_message( $errors, 'consent' ); ?>
			</p>

			<p class="bloom-hp" aria-hidden="true">
				<label for="bloom-website">Leave this empty</label>
				<input type="text" id="bloom-website" name="bloom[website]" tabindex="-1" autocomplete="off">
			</p>

			<p><button type="submit" name="bloom_intake_submit" value="1" class="bloom-submit"><?php esc_html_e( 'Send', 'bloom-intake' ); ?></button></p>
		</form>
	</div>
	<?php
	return (string) ob_get_clean();
}
add_shortcode( 'bloom_intake', 'bloom_intake_shortcode' );


/* -------------------------------------------------------------------------
 * Handle submission
 * ---------------------------------------------------------------------- */

/**
 * Returns one posted field as clean text, or '' if it is missing or not a string.
 */
function bloom_intake_clean_text( array $input, string $key ): string {
	if ( isset( $input[ $key ] ) && is_string( $input[ $key ] ) ) {
		return sanitize_text_field( $input[ $key ] );
	}
	return '';
}

/**
 * Cleans the posted fields and checks them. Returns [ clean data, values to show again, errors ].
 */
function bloom_intake_validate( array $input ): array {
	$values = array(
		'name'           => bloom_intake_clean_text( $input, 'name' ),
		'email'          => bloom_intake_clean_text( $input, 'email' ),
		'phone'          => bloom_intake_clean_text( $input, 'phone' ),
		'postcode'       => bloom_intake_clean_text( $input, 'postcode' ),
		'funding_status' => bloom_intake_clean_text( $input, 'funding_status' ),
		'funding_type'   => bloom_intake_clean_text( $input, 'funding_type' ),
		'call_time'      => bloom_intake_clean_text( $input, 'call_time' ),
		'consent'        => empty( $input['consent'] ) ? 0 : 1,
	);
	$errors = array();

	if ( '' === $values['name'] || mb_strlen( $values['name'] ) > 100 ) {
		$errors['name'] = __( 'Please enter your full name.', 'bloom-intake' );
	}

	$email = sanitize_email( $values['email'] );
	if ( ! is_email( $email ) || strlen( $email ) > 100 ) {
		$errors['email'] = __( 'Please enter a valid email address.', 'bloom-intake' );
	}

	$phone = bloom_intake_normalise_phone( $values['phone'] );
	if ( '' === $phone ) {
		$errors['phone'] = __( 'Please enter an Australian phone number, for example 0412 345 678.', 'bloom-intake' );
	}

	if ( '' !== $values['postcode'] && ! preg_match( '/^\d{4}$/', $values['postcode'] ) ) {
		$errors['postcode'] = __( 'Postcodes have 4 digits.', 'bloom-intake' );
	}

	if ( ! isset( bloom_intake_choices( 'funding_status' )[ $values['funding_status'] ] ) ) {
		$errors['funding_status'] = __( 'Please choose your funding status.', 'bloom-intake' );
	}

	// Funding type only applies when funding is approved. Anything sent otherwise is thrown away.
	$funding_type = null;
	if ( 'Approved' === $values['funding_status'] ) {
		if ( isset( bloom_intake_choices( 'funding_type' )[ $values['funding_type'] ] ) ) {
			$funding_type = $values['funding_type'];
		} else {
			$errors['funding_type'] = __( 'Please choose your funding type.', 'bloom-intake' );
		}
	}

	if ( ! isset( bloom_intake_choices( 'call_time' )[ $values['call_time'] ] ) ) {
		$errors['call_time'] = __( 'Please choose the best time to call.', 'bloom-intake' );
	}

	if ( ! $values['consent'] ) {
		$errors['consent'] = __( 'Please tick the box so we are allowed to contact you.', 'bloom-intake' );
	}

	$data = array(
		'name'           => $values['name'],
		'email'          => $email,
		'phone'          => $phone,
		'postcode'       => $values['postcode'],
		'funding_status' => $values['funding_status'],
		'funding_type'   => $funding_type,
		'call_time'      => $values['call_time'],
		'consent'        => $values['consent'],
	);

	return array( $data, $values, $errors );
}

function bloom_intake_handle_submit(): void {
	if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || ! isset( $_POST['bloom_intake_submit'] ) ) {
		return;
	}

	$input = isset( $_POST['bloom'] ) && is_array( $_POST['bloom'] ) ? wp_unslash( $_POST['bloom'] ) : array();

	// Bots fill in the hidden field. Pretend it worked and save nothing.
	if ( ! empty( $input['website'] ) ) {
		bloom_intake_redirect_success();
	}

	[ $data, $values, $errors ] = bloom_intake_validate( $input );

	$nonce = isset( $_POST['bloom_intake_nonce'] ) ? sanitize_key( wp_unslash( $_POST['bloom_intake_nonce'] ) ) : '';
	if ( ! wp_verify_nonce( $nonce, 'bloom_intake_submit' ) ) {
		$errors['form'] = __( 'The form timed out. Please check your details and press Send again.', 'bloom-intake' );
	}

	if ( $errors ) {
		bloom_intake_state( array( 'errors' => $errors, 'values' => $values ) );
		return;
	}

	global $wpdb;
	$saved = $wpdb->insert(
		bloom_intake_table(),
		$data,
		array( '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%d' )
	);
	$id    = $saved ? (int) $wpdb->insert_id : 0;

	// The email goes first and does not depend on HubSpot, so the team always hears about the enquiry.
	$mailed = bloom_intake_notify_team( $data, $id );

	if ( ! $id ) {
		error_log( 'Bloom intake: could not save enquiry: ' . $wpdb->last_error );
		if ( ! $mailed ) {
			bloom_intake_state(
				array(
					'errors' => array(
						/* translators: %s: phone number */
						'form' => sprintf( __( 'Sorry, something went wrong on our side. Please call us on %s.', 'bloom-intake' ), BLOOM_PHONE ),
					),
					'values' => $values,
				)
			);
			return;
		}
	} else {
		// HubSpot is synced in the background, so a slow or broken HubSpot never blocks the visitor.
		wp_schedule_single_event( time(), 'bloom_intake_sync_enquiry', array( $id ) );
	}

	bloom_intake_redirect_success();
}
add_action( 'template_redirect', 'bloom_intake_handle_submit' );

/**
 * Post/Redirect/Get: refreshing the thank-you page does not send the form again.
 */
function bloom_intake_redirect_success(): void {
	wp_safe_redirect( add_query_arg( 'bloom_sent', '1' ) . '#bloom-intake', 303 );
	exit;
}

function bloom_intake_notify_team( array $data, int $id ): bool {
	$lines = array(
		'Name: ' . $data['name'],
		'Email: ' . $data['email'],
		'Phone: ' . $data['phone'],
		'Postcode: ' . $data['postcode'],
		'Funding: ' . $data['funding_status'] . ( $data['funding_type'] ? ' / ' . $data['funding_type'] : '' ),
		'Best time to call: ' . $data['call_time'],
		'',
		$id ? 'Saved as enquiry #' . $id . ': ' . admin_url( 'admin.php?page=bloom-enquiries' ) : 'WARNING: this enquiry could not be saved to the website database.',
	);

	return wp_mail(
		bloom_intake_notify_email(),
		'New enquiry: ' . $data['name'],
		implode( "\n", $lines ),
		array( 'Reply-To: ' . $data['email'] )
	);
}


/* -------------------------------------------------------------------------
 * HubSpot sync (runs in WP-Cron, retried hourly if HubSpot is down)
 * ---------------------------------------------------------------------- */

function bloom_intake_sync_enquiry( int $id ): void {
	global $wpdb;
	$table = bloom_intake_table();
	$row   = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $table WHERE id = %d", $id ) );

	if ( ! $row || 'synced' === $row->hubspot_status ) {
		return;
	}

	// No token yet: leave it pending without using up a retry.
	if ( '' === bloom_intake_hubspot_token() ) {
		return;
	}

	$result = bloom_intake_send_to_hubspot( $row );

	if ( true === $result ) {
		$wpdb->update( $table, array( 'hubspot_status' => 'synced', 'hubspot_error' => '' ), array( 'id' => $id ) );
		return;
	}

	$wpdb->update(
		$table,
		array(
			'hubspot_status'   => 'failed',
			'hubspot_attempts' => (int) $row->hubspot_attempts + 1,
			'hubspot_error'    => mb_substr( $result->get_error_message(), 0, 255 ),
		),
		array( 'id' => $id )
	);
}
add_action( 'bloom_intake_sync_enquiry', 'bloom_intake_sync_enquiry' );

function bloom_intake_retry_hubspot(): void {
	global $wpdb;
	$table = bloom_intake_table();
	$ids   = $wpdb->get_col(
		$wpdb->prepare(
			"SELECT id FROM $table
			 WHERE hubspot_status IN ('pending', 'failed') AND hubspot_attempts < %d
			   AND created_at < NOW() - INTERVAL 5 MINUTE
			 ORDER BY id LIMIT 20",
			BLOOM_INTAKE_MAX_ATTEMPTS
		)
	);
	foreach ( $ids as $id ) {
		bloom_intake_sync_enquiry( (int) $id );
	}
}
add_action( 'bloom_intake_retry_hubspot', 'bloom_intake_retry_hubspot' );

/**
 * Creates the contact, or updates it if the email is already in HubSpot,
 * so a repeat enquiry doesn't fail with "contact already exists".
 *
 * @return true|WP_Error
 */
function bloom_intake_send_to_hubspot( object $row ) {
	$parts = explode( ' ', trim( $row->name ), 2 );

	// array_filter drops empty values so we never blank out a field that is already filled in HubSpot.
	$properties = array_filter(
		array(
			'email'     => $row->email,
			'firstname' => $parts[0],
			'lastname'  => $parts[1] ?? '',
			'phone'     => $row->phone,
			'zip'       => $row->postcode,
		)
	);

	$response = wp_remote_post(
		'https://api.hubapi.com/crm/v3/objects/contacts/batch/upsert',
		array(
			'timeout' => 10,
			'headers' => array(
				'Authorization' => 'Bearer ' . bloom_intake_hubspot_token(),
				'Content-Type'  => 'application/json',
			),
			'body'    => wp_json_encode(
				array(
					'inputs' => array(
						array(
							'idProperty' => 'email',
							'id'         => $row->email,
							'properties' => $properties,
						),
					),
				)
			),
		)
	);

	if ( is_wp_error( $response ) ) {
		return $response;
	}

	$code = (int) wp_remote_retrieve_response_code( $response );
	if ( 200 === $code || 201 === $code ) {
		return true;
	}

	return new WP_Error( 'bloom_hubspot', 'HubSpot HTTP ' . $code . ': ' . mb_substr( wp_remote_retrieve_body( $response ), 0, 200 ) );
}


/* -------------------------------------------------------------------------
 * Admin page: list enquiries
 * ---------------------------------------------------------------------- */

function bloom_intake_admin_menu(): void {
	add_menu_page(
		__( 'Enquiries', 'bloom-intake' ),
		__( 'Enquiries', 'bloom-intake' ),
		bloom_intake_capability(),
		'bloom-enquiries',
		'bloom_intake_admin_page',
		'dashicons-email-alt'
	);
}
add_action( 'admin_menu', 'bloom_intake_admin_menu' );

function bloom_intake_admin_page(): void {
	if ( ! current_user_can( bloom_intake_capability() ) ) {
		wp_die( esc_html__( 'You are not allowed to view enquiries.', 'bloom-intake' ), 403 );
	}

	global $wpdb;
	$table    = bloom_intake_table();
	$per_page = 50;
	$paged    = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1;
	$search   = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';

	$where = '';
	$args  = array();
	if ( '' !== $search ) {
		$like  = '%' . $wpdb->esc_like( $search ) . '%';
		$where = 'WHERE name LIKE %s OR email LIKE %s OR phone LIKE %s';
		$args  = array( $like, $like, $like );
	}

	$total = (int) ( $args
		? $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $table $where", $args ) )
		: $wpdb->get_var( "SELECT COUNT(*) FROM $table" ) );

	$rows = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT * FROM $table $where ORDER BY id DESC LIMIT %d OFFSET %d",
			array_merge( $args, array( $per_page, ( $paged - 1 ) * $per_page ) )
		)
	);

	$failed = (int) $wpdb->get_var( "SELECT COUNT(*) FROM $table WHERE hubspot_status = 'failed'" );

	$export_url = wp_nonce_url( admin_url( 'admin-post.php?action=bloom_intake_export' ), 'bloom_intake_export' );
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Enquiries', 'bloom-intake' ); ?></h1>

		<?php if ( '' === bloom_intake_hubspot_token() ) : ?>
			<div class="notice notice-warning"><p>
				<?php esc_html_e( 'HubSpot is not connected. Enquiries are still saved and emailed, and will sync once it is.', 'bloom-intake' ); ?>
				<?php if ( current_user_can( 'manage_options' ) ) : ?>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=bloom-intake-settings' ) ); ?>"><?php esc_html_e( 'Add the HubSpot token in Settings', 'bloom-intake' ); ?></a>
				<?php endif; ?>
			</p></div>
		<?php endif; ?>
		<?php if ( $failed ) : ?>
			<div class="notice notice-error"><p>
				<?php
				/* translators: %d: number of enquiries */
				echo esc_html( sprintf( _n( '%d enquiry has not reached HubSpot yet. It is retried every hour.', '%d enquiries have not reached HubSpot yet. They are retried every hour.', $failed, 'bloom-intake' ), $failed ) );
				?>
			</p></div>
		<?php endif; ?>

		<form method="get">
			<input type="hidden" name="page" value="bloom-enquiries">
			<label class="screen-reader-text" for="bloom-search"><?php esc_html_e( 'Search enquiries', 'bloom-intake' ); ?></label>
			<input type="search" id="bloom-search" name="s" value="<?php echo esc_attr( $search ); ?>">
			<button class="button"><?php esc_html_e( 'Search', 'bloom-intake' ); ?></button>
			<a class="button" href="<?php echo esc_url( $export_url ); ?>"><?php esc_html_e( 'Export CSV', 'bloom-intake' ); ?></a>
		</form>

		<table class="widefat striped">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Name', 'bloom-intake' ); ?></th>
					<th><?php esc_html_e( 'Email', 'bloom-intake' ); ?></th>
					<th><?php esc_html_e( 'Phone', 'bloom-intake' ); ?></th>
					<th><?php esc_html_e( 'Postcode', 'bloom-intake' ); ?></th>
					<th><?php esc_html_e( 'Funding', 'bloom-intake' ); ?></th>
					<th><?php esc_html_e( 'Call', 'bloom-intake' ); ?></th>
					<th><?php esc_html_e( 'HubSpot', 'bloom-intake' ); ?></th>
					<th><?php esc_html_e( 'Date', 'bloom-intake' ); ?></th>
				</tr>
			</thead>
			<tbody>
			<?php if ( ! $rows ) : ?>
				<tr><td colspan="8"><?php esc_html_e( 'No enquiries found.', 'bloom-intake' ); ?></td></tr>
			<?php endif; ?>
			<?php foreach ( $rows as $row ) : ?>
				<tr>
					<td><?php echo esc_html( $row->name ); ?></td>
					<td><a href="<?php echo esc_url( 'mailto:' . $row->email ); ?>"><?php echo esc_html( $row->email ); ?></a></td>
					<td>
						<?php echo esc_html( $row->phone ); ?>
						<?php if ( ! str_starts_with( (string) $row->phone, '+61' ) ) : ?>
							<br><small><?php esc_html_e( 'Saved by the old form and may be wrong. Check the HubSpot contact.', 'bloom-intake' ); ?></small>
						<?php endif; ?>
					</td>
					<td><?php echo esc_html( $row->postcode ); ?></td>
					<td><?php echo esc_html( trim( $row->funding_status . ' / ' . $row->funding_type, ' /' ) ); ?></td>
					<td><?php echo esc_html( $row->call_time ); ?></td>
					<td title="<?php echo esc_attr( $row->hubspot_error ); ?>"><?php echo esc_html( $row->hubspot_status ); ?></td>
					<td><?php echo esc_html( $row->created_at ); ?></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>

		<?php
		echo wp_kses_post(
			(string) paginate_links(
				array(
					'base'    => add_query_arg( 'paged', '%#%' ),
					'format'  => '',
					'current' => $paged,
					'total'   => (int) ceil( $total / $per_page ),
				)
			)
		);
		?>
	</div>
	<?php
}


/* -------------------------------------------------------------------------
 * CSV export (admins only, through admin-post.php)
 * ---------------------------------------------------------------------- */

/**
 * Stops spreadsheet apps running a cell as a formula (CSV injection).
 */
function bloom_intake_csv_cell( $value ): string {
	$value = (string) $value;
	if ( '' !== $value && in_array( $value[0], array( '=', '+', '-', '@', "\t", "\r" ), true ) ) {
		$value = "'" . $value;
	}
	return $value;
}

function bloom_intake_export(): void {
	if ( ! current_user_can( bloom_intake_capability() ) ) {
		wp_die( esc_html__( 'You are not allowed to export enquiries.', 'bloom-intake' ), 403 );
	}
	check_admin_referer( 'bloom_intake_export' );

	global $wpdb;
	$table   = bloom_intake_table();
	$columns = array( 'id', 'name', 'email', 'phone', 'postcode', 'funding_status', 'funding_type', 'call_time', 'consent', 'hubspot_status', 'created_at' );

	nocache_headers();
	header( 'Content-Type: text/csv; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename=bloom-enquiries-' . gmdate( 'Y-m-d' ) . '.csv' );

	$out = fopen( 'php://output', 'w' );
	fputcsv( $out, $columns, ',', '"', '' );

	// Read in batches so a big table doesn't run out of memory.
	$last_id = 0;
	do {
		$rows = $wpdb->get_results(
			$wpdb->prepare( 'SELECT ' . implode( ', ', $columns ) . " FROM $table WHERE id > %d ORDER BY id LIMIT 500", $last_id ),
			ARRAY_A
		);
		foreach ( $rows as $row ) {
			fputcsv( $out, array_map( 'bloom_intake_csv_cell', $row ), ',', '"', '' );
			$last_id = (int) $row['id'];
		}
	} while ( count( $rows ) === 500 );

	fclose( $out );
	exit;
}
add_action( 'admin_post_bloom_intake_export', 'bloom_intake_export' );


/* -------------------------------------------------------------------------
 * Settings page: HubSpot token and notify email (Enquiries → Settings)
 * ---------------------------------------------------------------------- */

function bloom_intake_settings_menu(): void {
	// Secrets: always administrators only, even if the enquiry list is opened up to editors.
	add_submenu_page(
		'bloom-enquiries',
		__( 'Bloom Intake settings', 'bloom-intake' ),
		__( 'Settings', 'bloom-intake' ),
		'manage_options',
		'bloom-intake-settings',
		'bloom_intake_settings_page'
	);
}
add_action( 'admin_menu', 'bloom_intake_settings_menu' );

function bloom_intake_register_settings(): void {
	register_setting(
		'bloom_intake_settings',
		'bloom_intake_hubspot_token',
		array(
			'type'              => 'string',
			'sanitize_callback' => 'bloom_intake_sanitize_token',
			'default'           => '',
		)
	);
	register_setting(
		'bloom_intake_settings',
		'bloom_intake_notify_email',
		array(
			'type'              => 'string',
			'sanitize_callback' => 'bloom_intake_sanitize_notify_email',
			'default'           => '',
		)
	);
}
add_action( 'admin_init', 'bloom_intake_register_settings' );

/**
 * The saved token is never printed back into the page, so the field is always empty.
 * Empty means "keep the saved token"; the Remove box clears it.
 */
function bloom_intake_sanitize_token( $value ): string {
	// options.php has already checked the nonce and the manage_options capability.
	if ( ! empty( $_POST['bloom_intake_remove_token'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
		return '';
	}
	$value = preg_replace( '/\s+/', '', sanitize_text_field( (string) $value ) );
	return '' === $value ? (string) get_option( 'bloom_intake_hubspot_token', '' ) : $value;
}

function bloom_intake_sanitize_notify_email( $value ): string {
	$value = sanitize_email( (string) $value );
	if ( '' !== $value && ! is_email( $value ) ) {
		add_settings_error( 'bloom_intake_notify_email', 'invalid', __( 'That notify email address is not valid, so it was not saved.', 'bloom-intake' ) );
		return (string) get_option( 'bloom_intake_notify_email', '' );
	}
	return $value;
}

/** Shows only the last 4 characters, so an admin can tell which token is in use. */
function bloom_intake_mask_token( string $token ): string {
	return '…' . substr( $token, -4 );
}

function bloom_intake_settings_page(): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You are not allowed to change these settings.', 'bloom-intake' ), 403 );
	}

	$source   = bloom_intake_hubspot_token_source();
	$locked   = in_array( $source, array( 'constant', 'env' ), true );
	$saved    = (string) get_option( 'bloom_intake_hubspot_token', '' );
	$test_url = wp_nonce_url( admin_url( 'admin-post.php?action=bloom_intake_test_hubspot' ), 'bloom_intake_test_hubspot' );
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Bloom Intake settings', 'bloom-intake' ); ?></h1>
		<?php settings_errors(); ?>
		<?php bloom_intake_test_result_notice(); ?>

		<form method="post" action="options.php">
			<?php settings_fields( 'bloom_intake_settings' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="bloom_intake_hubspot_token"><?php esc_html_e( 'HubSpot private app token', 'bloom-intake' ); ?></label></th>
					<td>
						<?php if ( $locked ) : ?>
							<p>
								<?php
								echo esc_html(
									sprintf(
										/* translators: 1: where the token is set, 2: last 4 characters of the token */
										__( 'Set in %1$s (%2$s). Remove it there to manage it here.', 'bloom-intake' ),
										'constant' === $source ? 'wp-config.php' : __( 'a server environment variable', 'bloom-intake' ),
										bloom_intake_mask_token( bloom_intake_hubspot_token() )
									)
								);
								?>
							</p>
						<?php else : ?>
							<input type="password" class="regular-text" id="bloom_intake_hubspot_token" name="bloom_intake_hubspot_token" value="" autocomplete="off" spellcheck="false"
								placeholder="<?php echo esc_attr( $saved ? sprintf( /* translators: %s: last 4 characters */ __( 'Saved (%s). Leave blank to keep it.', 'bloom-intake' ), bloom_intake_mask_token( $saved ) ) : 'pat-...' ); ?>">
							<?php if ( $saved ) : ?>
								<p><label><input type="checkbox" name="bloom_intake_remove_token" value="1"> <?php esc_html_e( 'Remove the saved token', 'bloom-intake' ); ?></label></p>
							<?php endif; ?>
							<p class="description">
								<?php esc_html_e( 'HubSpot → Settings → Integrations → Private Apps. Scopes: crm.objects.contacts.read and crm.objects.contacts.write. For extra safety, put it in wp-config.php instead: define( \'BLOOM_HUBSPOT_TOKEN\', \'pat-...\' );', 'bloom-intake' ); ?>
							</p>
						<?php endif; ?>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="bloom_intake_notify_email"><?php esc_html_e( 'Send new enquiries to', 'bloom-intake' ); ?></label></th>
					<td>
						<?php if ( defined( 'BLOOM_NOTIFY_EMAIL' ) && is_email( BLOOM_NOTIFY_EMAIL ) ) : ?>
							<p><?php echo esc_html( sprintf( /* translators: %s: email address */ __( '%s (set in wp-config.php)', 'bloom-intake' ), BLOOM_NOTIFY_EMAIL ) ); ?></p>
						<?php else : ?>
							<input type="email" class="regular-text" id="bloom_intake_notify_email" name="bloom_intake_notify_email"
								value="<?php echo esc_attr( (string) get_option( 'bloom_intake_notify_email', '' ) ); ?>"
								placeholder="<?php echo esc_attr( (string) get_option( 'admin_email' ) ); ?>">
							<p class="description"><?php esc_html_e( 'Leave blank to use the site admin email.', 'bloom-intake' ); ?></p>
						<?php endif; ?>
					</td>
				</tr>
			</table>
			<?php submit_button(); ?>
		</form>

		<h2><?php esc_html_e( 'Check the HubSpot connection', 'bloom-intake' ); ?></h2>
		<p><?php esc_html_e( 'Save the token first, then test it. This reads one contact; it does not change anything in HubSpot.', 'bloom-intake' ); ?></p>
		<p><a class="button" href="<?php echo esc_url( $test_url ); ?>"><?php esc_html_e( 'Test connection', 'bloom-intake' ); ?></a></p>
	</div>
	<?php
}

/**
 * Test connection: one read-only request to HubSpot, then back to the settings page with the result.
 */
function bloom_intake_test_hubspot(): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You are not allowed to do this.', 'bloom-intake' ), 403 );
	}
	check_admin_referer( 'bloom_intake_test_hubspot' );

	$token = bloom_intake_hubspot_token();
	if ( '' === $token ) {
		$result = 'missing';
	} else {
		$response = wp_remote_get(
			'https://api.hubapi.com/crm/v3/objects/contacts?limit=1',
			array(
				'timeout' => 10,
				'headers' => array( 'Authorization' => 'Bearer ' . $token ),
			)
		);
		$result = is_wp_error( $response ) ? 'unreachable' : (string) wp_remote_retrieve_response_code( $response );
	}

	wp_safe_redirect( add_query_arg( 'bloom_test', $result, admin_url( 'admin.php?page=bloom-intake-settings' ) ), 303 );
	exit;
}
add_action( 'admin_post_bloom_intake_test_hubspot', 'bloom_intake_test_hubspot' );

function bloom_intake_test_result_notice(): void {
	if ( ! isset( $_GET['bloom_test'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only picks which message to show.
		return;
	}
	$result = sanitize_key( wp_unslash( $_GET['bloom_test'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended

	$messages = array(
		'200'         => array( 'success', __( 'Connected to HubSpot. New enquiries will sync. (This test checks read access; make sure crm.objects.contacts.write is ticked too.)', 'bloom-intake' ) ),
		'401'         => array( 'error', __( 'HubSpot rejected the token (401). It is wrong, expired or has been rotated. Copy it again from the private app.', 'bloom-intake' ) ),
		'403'         => array( 'error', __( 'The token works but is missing a scope (403). Tick crm.objects.contacts.read and crm.objects.contacts.write on the private app.', 'bloom-intake' ) ),
		'429'         => array( 'warning', __( 'HubSpot rate limit reached (429). Try again in a minute.', 'bloom-intake' ) ),
		'missing'     => array( 'warning', __( 'No token is set yet.', 'bloom-intake' ) ),
		'unreachable' => array( 'error', __( 'Could not reach HubSpot. The server may be blocking outgoing connections; ask your host.', 'bloom-intake' ) ),
	);

	/* translators: %s: HTTP status code */
	[ $type, $message ] = $messages[ $result ] ?? array( 'error', sprintf( __( 'HubSpot returned HTTP %s.', 'bloom-intake' ), $result ) );

	printf( '<div class="notice notice-%1$s"><p>%2$s</p></div>', esc_attr( $type ), esc_html( $message ) );
}

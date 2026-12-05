<?php
/**
 * Plugin Name: Bloom Intake Form
 * Description: New client intake form for Bloom Home Services. Saves enquiries and sends them to HubSpot.
 * Version: 1.0.0
 * Author: Previous Developer
 *
 * NOTE FOR CANDIDATES: This plugin was written by a previous developer and is live on the
 * Bloom website. The client says "it mostly works" but they have had complaints.
 * Your job: review it, fix it and improve it. See TASK-BRIEF in the brief document.
 */

// HubSpot settings
$hubspot_token = 'pat-na1-1a2b3c4d-5e6f-7a8b-9c0d-ef1234567890';
define( 'BLOOM_NOTIFY_EMAIL', 'intake@bloomhomeservices.example' );


/* -------------------------------------------------------------------------
 * Database table
 * ---------------------------------------------------------------------- */

function create_table() {
	global $wpdb;
	$table = $wpdb->prefix . 'bloom_enquiries';

	$sql = "CREATE TABLE $table (
		id mediumint(9) NOT NULL AUTO_INCREMENT,
		name varchar(100) NOT NULL,
		email varchar(100) NOT NULL,
		phone int(11) NOT NULL,
		postcode varchar(10),
		funding_status varchar(50),
		funding_type varchar(50),
		call_time varchar(50),
		created_at datetime DEFAULT CURRENT_TIMESTAMP,
		PRIMARY KEY  (id)
	);";

	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	dbDelta( $sql );
}
add_action( 'init', 'create_table' );


/* -------------------------------------------------------------------------
 * Assets
 * ---------------------------------------------------------------------- */

function bloom_assets() {
	wp_enqueue_script( 'jquery-cdn', 'https://code.jquery.com/jquery-1.12.4.min.js' );
	wp_enqueue_style( 'bloom-intake', plugin_dir_url( __FILE__ ) . 'bloom-intake.css' );
	wp_enqueue_script( 'bloom-intake', plugin_dir_url( __FILE__ ) . 'bloom-intake.js' );
}
add_action( 'wp_enqueue_scripts', 'bloom_assets' );


/* -------------------------------------------------------------------------
 * Shortcode: [bloom_intake]
 * ---------------------------------------------------------------------- */

function bloom_form() {
	if ( isset( $_GET['sent'] ) ) {
		echo '<div class="bloom-success">Thanks ' . $_GET['name'] . '! We will call you soon.</div>';
	}
	?>
	<form method="post" class="bloom-form">
		<label>Full name</label>
		<input type="text" name="name">

		<label>Email</label>
		<input type="text" name="email">

		<label>Phone</label>
		<input type="text" name="phone">

		<label>Postcode</label>
		<input type="text" name="postcode">

		<label>Funding status</label>
		<select name="funding_status">
			<option>Not yet assessed</option>
			<option>Assessment booked</option>
			<option>Approved</option>
		</select>

		<!-- TODO: funding type should only show when status = Approved -->
		<label>Funding type</label>
		<select name="funding_type">
			<option>Support at Home</option>
			<option>Private</option>
			<option>Other</option>
		</select>

		<label>Best time to call</label>
		<select name="call_time">
			<option>Morning</option>
			<option>Afternoon</option>
		</select>

		<input type="checkbox" name="consent"> I agree to be contacted

		<input type="submit" name="bloom_submit" value="Send">
	</form>
	<?php
}
add_shortcode( 'bloom_intake', 'bloom_form' );


/* -------------------------------------------------------------------------
 * Handle submission
 * ---------------------------------------------------------------------- */

function handle_form() {
	global $wpdb, $hubspot_token;

	if ( ! isset( $_POST['bloom_submit'] ) ) {
		return;
	}

	$table = $wpdb->prefix . 'bloom_enquiries';

	$wpdb->query(
		"INSERT INTO $table (name, email, phone, postcode, funding_status, funding_type, call_time)
		 VALUES ('" . $_POST['name'] . "', '" . $_POST['email'] . "', '" . $_POST['phone'] . "',
		 '" . $_POST['postcode'] . "', '" . $_POST['funding_status'] . "', '" . $_POST['funding_type'] . "',
		 '" . $_POST['call_time'] . "')"
	);

	// Send to HubSpot
	$response = wp_remote_post(
		'https://api.hubapi.com/crm/v3/objects/contacts',
		array(
			'timeout' => 30,
			'headers' => array(
				'Authorization' => 'Bearer ' . $hubspot_token,
				'Content-Type'  => 'application/json',
			),
			'body'    => json_encode(
				array(
					'properties' => array(
						'email'     => $_POST['email'],
						'firstname' => $_POST['name'],
						'phone'     => $_POST['phone'],
					),
				)
			),
		)
	);

	if ( wp_remote_retrieve_response_code( $response ) != 201 ) {
		wp_die( 'Something went wrong. HubSpot error: ' . wp_remote_retrieve_body( $response ) );
	}

	// Notify the team
	mail( BLOOM_NOTIFY_EMAIL, 'New enquiry', 'New enquiry from ' . $_POST['name'] );

	header( 'Location: ' . $_SERVER['HTTP_REFERER'] . '?sent=1&name=' . $_POST['name'] );
	exit;
}
add_action( 'init', 'handle_form' );


/* -------------------------------------------------------------------------
 * Admin page: list enquiries
 * ---------------------------------------------------------------------- */

function bloom_admin_menu() {
	add_menu_page( 'Enquiries', 'Enquiries', 'read', 'bloom-enquiries', 'bloom_admin_page' );
}
add_action( 'admin_menu', 'bloom_admin_menu' );

function bloom_admin_page() {
	global $wpdb;
	$table = $wpdb->prefix . 'bloom_enquiries';

	$search = isset( $_GET['s'] ) ? $_GET['s'] : '';
	$rows   = $wpdb->get_results( "SELECT * FROM $table WHERE name LIKE '%$search%' ORDER BY id DESC" );

	echo '<div class="wrap"><h1>Enquiries</h1>';
	echo '<form><input type="hidden" name="page" value="bloom-enquiries"><input name="s" value="' . $search . '"> <button>Search</button></form>';
	echo '<a href="' . home_url( '?bloom_export=1' ) . '">Export CSV</a>';
	echo '<table class="widefat"><tr><th>Name</th><th>Email</th><th>Phone</th><th>Funding</th><th>Date</th></tr>';
	foreach ( $rows as $row ) {
		echo '<tr><td>' . $row->name . '</td><td>' . $row->email . '</td><td>' . $row->phone . '</td><td>' . $row->funding_status . ' / ' . $row->funding_type . '</td><td>' . $row->created_at . '</td></tr>';
	}
	echo '</table></div>';
}


/* -------------------------------------------------------------------------
 * CSV export
 * ---------------------------------------------------------------------- */

function bloom_export() {
	if ( ! isset( $_GET['bloom_export'] ) ) {
		return;
	}
	global $wpdb;
	$rows = $wpdb->get_results( "SELECT * FROM {$wpdb->prefix}bloom_enquiries", ARRAY_A );

	header( 'Content-Type: text/csv' );
	header( 'Content-Disposition: attachment; filename=enquiries.csv' );
	$out = fopen( 'php://output', 'w' );
	foreach ( $rows as $row ) {
		fputcsv( $out, $row );
	}
	exit;
}
add_action( 'init', 'bloom_export' );

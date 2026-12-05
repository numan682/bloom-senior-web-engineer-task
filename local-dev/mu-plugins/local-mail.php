<?php
/**
 * Local only: send WordPress email to Mailpit, the same way an SMTP plugin would.
 * This is how we prove the plugin now uses wp_mail() and respects SMTP settings.
 */
add_action(
	'phpmailer_init',
	function ( $phpmailer ) {
		$phpmailer->isSMTP();
		$phpmailer->Host = 'mail';
		$phpmailer->Port = 1025;
	}
);

// "wordpress@localhost" is not a valid sender address, so PHPMailer refuses it.
add_filter( 'wp_mail_from', fn() => 'wordpress@bloom.test' );

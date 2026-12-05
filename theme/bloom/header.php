<?php $bloom = bloom_business(); ?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link" href="#main"><?php esc_html_e( 'Skip to content', 'bloom' ); ?></a>
<header class="site-header">
	<div class="wrap">
		<a class="site-title" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php echo esc_html( $bloom['name'] ); ?></a>
		<a class="btn btn-call" href="tel:<?php echo esc_attr( $bloom['phone_tel'] ); ?>">
			<?php
			/* translators: %s: phone number */
			echo esc_html( sprintf( __( 'Call %s', 'bloom' ), $bloom['phone'] ) );
			?>
		</a>
	</div>
</header>

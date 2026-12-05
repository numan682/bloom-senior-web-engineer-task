<?php $bloom = bloom_business(); ?>
<footer class="site-footer">
	<div class="wrap">
		<p><strong><?php echo esc_html( $bloom['name'] ); ?></strong></p>
		<address>
			<?php echo esc_html( $bloom['street'] ); ?><br>
			<?php echo esc_html( $bloom['locality'] . ' ' . $bloom['region'] . ' ' . $bloom['postcode'] ); ?><br>
			<?php esc_html_e( 'Phone:', 'bloom' ); ?> <a href="tel:<?php echo esc_attr( $bloom['phone_tel'] ); ?>"><?php echo esc_html( $bloom['phone'] ); ?></a><br>
			<?php esc_html_e( 'Monday to Friday, 8:30 am to 5:00 pm', 'bloom' ); ?>
		</address>
	</div>
</footer>
<?php wp_footer(); ?>
</body>
</html>

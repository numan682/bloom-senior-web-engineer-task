<?php
/**
 * Template Name: Get Started
 *
 * The visible FAQ and the FAQ structured data come from the same array,
 * so what search engines read always matches what visitors see.
 */

$bloom = bloom_business();
$img   = get_theme_file_uri( 'assets/' );

$faqs = array(
	array(
		'q' => __( 'How much does Bloom cost?', 'bloom' ),
		'a' => __( 'Costs depend on your care plan, so we don’t quote prices online. A Care Adviser explains the costs on your free intro call.', 'bloom' ),
	),
	array(
		'q' => __( 'Do you work with Support at Home funding?', 'bloom' ),
		'a' => __( 'Yes. We work with clients on government-funded home care (Support at Home) and with private-pay clients.', 'bloom' ),
	),
	array(
		'q' => __( 'Which areas do you cover?', 'bloom' ),
		'a' => __( 'Bloomfield North, Bloomfield South and Riverside. We don’t currently service any other areas.', 'bloom' ),
	),
	array(
		'q' => __( 'How soon can services start?', 'bloom' ),
		'a' => __( 'Services usually start within 1–2 weeks of agreeing your care plan.', 'bloom' ),
	),
	array(
		'q' => __( 'What services do you provide?', 'bloom' ),
		'a' => __( 'Domestic help, personal care, meal preparation and delivered meals, transport to appointments, and light garden and home maintenance. We don’t provide nursing procedures, medication changes or 24-hour live-in care.', 'bloom' ),
	),
);

$schema = array(
	'@context' => 'https://schema.org',
	'@graph'   => array(
		array(
			'@type'                     => 'LocalBusiness',
			'@id'                       => home_url( '/#business' ),
			'name'                      => $bloom['name'],
			'description'               => __( 'Home care that helps older people live safely and independently at home.', 'bloom' ),
			'url'                       => home_url( '/' ),
			'telephone'                 => $bloom['phone'],
			'address'                   => array(
				'@type'           => 'PostalAddress',
				'streetAddress'   => $bloom['street'],
				'addressLocality' => $bloom['locality'],
				'addressRegion'   => $bloom['region'],
				'postalCode'      => $bloom['postcode'],
				'addressCountry'  => 'AU',
			),
			'areaServed'                => array_map(
				fn( $area ) => array( '@type' => 'Place', 'name' => $area ),
				$bloom['areas']
			),
			'openingHoursSpecification' => array(
				'@type'     => 'OpeningHoursSpecification',
				'dayOfWeek' => array( 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday' ),
				'opens'     => '08:30',
				'closes'    => '17:00',
			),
		),
		array(
			'@type'      => 'WebPage',
			'@id'        => get_permalink() . '#webpage',
			'url'        => get_permalink(),
			'name'       => wp_get_document_title(),
			'about'      => array( '@id' => home_url( '/#business' ) ),
			'mainEntity' => array( '@id' => get_permalink() . '#faq' ),
		),
		array(
			'@type'      => 'FAQPage',
			'@id'        => get_permalink() . '#faq',
			'mainEntity' => array_map(
				fn( $faq ) => array(
					'@type'          => 'Question',
					'name'           => $faq['q'],
					'acceptedAnswer' => array( '@type' => 'Answer', 'text' => $faq['a'] ),
				),
				$faqs
			),
		),
	),
);

add_action(
	'wp_head',
	function () use ( $schema ) {
		echo '<script type="application/ld+json">' . wp_json_encode( $schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . '</script>' . "\n";
		// Start downloading the hero image straight away, at the size the phone needs.
		printf(
			'<link rel="preload" as="image" type="image/avif" imagesrcset="%1$s 480w, %2$s 800w, %3$s 1200w" imagesizes="(min-width: 48rem) 50vw, 100vw" fetchpriority="high">' . "\n",
			esc_url( get_theme_file_uri( 'assets/hero-480.avif' ) ),
			esc_url( get_theme_file_uri( 'assets/hero-800.avif' ) ),
			esc_url( get_theme_file_uri( 'assets/hero-1200.avif' ) )
		);
	},
	2
);

get_header();
?>
<main id="main">
	<section class="hero">
		<div class="wrap">
			<div>
				<h1><?php the_title(); ?></h1>
				<p class="lead">
					<?php esc_html_e( 'To get started with Bloom, book a free 20-minute intro call or ask us to call you back. A Care Adviser checks your needs and funding, then we agree a care plan together. Services usually start within 1–2 weeks.', 'bloom' ); ?>
				</p>
				<p class="actions">
					<a class="btn btn-primary" href="#bloom-intake"><?php esc_html_e( 'Ask us to call you', 'bloom' ); ?></a>
					<a class="btn btn-outline" href="tel:<?php echo esc_attr( $bloom['phone_tel'] ); ?>">
						<?php echo esc_html( sprintf( __( 'Call %s', 'bloom' ), $bloom['phone'] ) ); ?>
					</a>
				</p>
			</div>
			<picture>
				<source type="image/avif" srcset="<?php echo esc_url( $img . 'hero-480.avif' ); ?> 480w, <?php echo esc_url( $img . 'hero-800.avif' ); ?> 800w, <?php echo esc_url( $img . 'hero-1200.avif' ); ?> 1200w" sizes="(min-width: 48rem) 50vw, 100vw">
				<source type="image/webp" srcset="<?php echo esc_url( $img . 'hero-480.webp' ); ?> 480w, <?php echo esc_url( $img . 'hero-800.webp' ); ?> 800w, <?php echo esc_url( $img . 'hero-1200.webp' ); ?> 1200w" sizes="(min-width: 48rem) 50vw, 100vw">
				<img src="<?php echo esc_url( $img . 'hero-800.webp' ); ?>" width="800" height="600" fetchpriority="high" decoding="async"
					alt="<?php esc_attr_e( 'Illustration of a carer visiting a client at home', 'bloom' ); ?>">
			</picture>
		</div>
	</section>

	<section>
		<div class="wrap">
			<h2><?php esc_html_e( 'How it works', 'bloom' ); ?></h2>
			<ol class="steps">
				<li><?php esc_html_e( 'Book a free 20-minute intro call, or ask us to call you back.', 'bloom' ); ?></li>
				<li><?php esc_html_e( 'A Care Adviser checks your needs and funding.', 'bloom' ); ?></li>
				<li><?php esc_html_e( 'We agree a care plan together.', 'bloom' ); ?></li>
				<li><?php esc_html_e( 'Services usually start within 1–2 weeks.', 'bloom' ); ?></li>
			</ol>
		</div>
	</section>

	<section class="form-section">
		<div class="wrap">
			<h2><?php esc_html_e( 'Ask us to call you', 'bloom' ); ?></h2>
			<p><?php esc_html_e( 'Fill in your details and a Care Adviser will call you at the time you choose.', 'bloom' ); ?></p>
			<?php echo do_shortcode( '[bloom_intake]' ); ?>
		</div>
	</section>

	<section class="faq">
		<div class="wrap">
			<h2><?php esc_html_e( 'Common questions', 'bloom' ); ?></h2>
			<?php foreach ( $faqs as $faq ) : ?>
				<h3><?php echo esc_html( $faq['q'] ); ?></h3>
				<p><?php echo esc_html( $faq['a'] ); ?></p>
			<?php endforeach; ?>
		</div>
	</section>
</main>
<?php
get_footer();
